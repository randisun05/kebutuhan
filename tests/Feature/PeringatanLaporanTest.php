<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\UsulanStatus;
use App\Models\Jabatan;
use App\Models\Peringatan;
use App\Models\Usulan;
use App\Notifications\RingkasanPeringatan;
use App\Services\LaporanService;
use App\Services\PeringatanService;
use App\Services\SnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

class PeringatanLaporanTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    /** Unit A cukup, unit B sangat kurang (1 dari 5), unit C cukup; existing dari agregat Dashboard. */
    private function skenario(): array
    {
        $instansi = $this->instansi();
        $a = $this->unit($instansi, 'A');
        $b = $this->unit($instansi, 'B');
        $c = $this->unit($instansi, 'C');
        $jab = $this->jabatan('JF');
        $this->abk($a, $jab, 2);
        $this->abk($b, $jab, 5);
        $this->abk($c, $jab, 1);
        $this->eksisting($a, $jab, 3);
        $this->eksisting($b, $jab, 1);
        $this->eksisting($c, $jab, 1);

        return [$instansi, $a, $b, $c];
    }

    public function test_peringatan_terdeteksi_ditindaklanjuti_dan_selesai_otomatis(): void
    {
        [$instansi, , $b] = $this->skenario();
        $admin = $this->user(Role::Admin);

        app(PeringatanService::class)->deteksi(false);
        $kritis = Peringatan::where('kode', 'kekurangan_kritis')->where('unit_kerja_id', $b->id)->firstOrFail(); // 1/5 = 20%
        $this->assertSame('kritis', $kritis->tingkat);
        $this->assertSame(0, Peringatan::whereIn('kode', ['stagnan', 'data_usang', 'pensiun_mendatang', 'kualitas_data'])->count(), 'aturan per orang sudah dihapus');

        $operator = $this->user(Role::OperatorInstansi, $instansi);
        $this->actingAs($operator)->post("/peringatan/{$kritis->id}/tindak-lanjut", ['catatan' => 'Diusulkan formasi 2027'])->assertSessionHasNoErrors();
        $this->assertSame('ditindaklanjuti', $kritis->fresh()->status);

        // kondisi teratasi: existing unit B naik menurut Dashboard
        $this->eksisting($b, Jabatan::first(), 4);
        app(PeringatanService::class)->deteksi(false);
        $this->assertSame('selesai', $kritis->fresh()->status);
        $this->assertNotNull($kritis->fresh()->selesai_at);

        $this->actingAs($admin)->get('/peringatan')->assertOk();
        $this->actingAs($this->user(Role::Pimpinan))->post("/peringatan/{$kritis->id}/tindak-lanjut", ['catatan' => 'x'])->assertForbidden();
    }

    public function test_unit_belum_dipadankan_tidak_diperingatkan_kosong_atau_kritis(): void
    {
        $instansi = $this->instansi();
        $unit = $this->unit($instansi, 'Tanpa Padanan');
        $jab = $this->jabatan('JF');
        $this->abk($unit, $jab, 5);

        app(PeringatanService::class)->deteksi(false);

        $this->assertSame(0, Peringatan::whereIn('kode', ['jabatan_kosong', 'kekurangan_kritis'])->where('unit_kerja_id', $unit->id)->count(), 'belum ada data bukan nol');
    }

    public function test_notifikasi_ringkasan_peringatan_ke_admin_dan_operator(): void
    {
        Notification::fake();
        [$instansi] = $this->skenario();
        $admin = $this->user(Role::Admin);
        $operator = $this->user(Role::OperatorInstansi, $instansi);

        app(PeringatanService::class)->deteksi(true);

        Notification::assertSentTo([$admin, $operator], RingkasanPeringatan::class);
    }

    public function test_usulan_tertahan_terdeteksi(): void
    {
        [$instansi] = $this->skenario();
        $usulan = Usulan::create(['instansi_id' => $instansi->id, 'tahun' => 2027, 'perihal' => 'X', 'status' => UsulanStatus::Diajukan]);
        $usulan->logs()->create(['aksi' => 'ajukan', 'ke_status' => 'diajukan'])->forceFill(['created_at' => now()->subDays(20)])->save();

        app(PeringatanService::class)->deteksi(false);

        $this->assertTrue(Peringatan::where('kode', 'usulan_tertahan')->where('kunci', "usulan_tertahan:{$usulan->id}:diajukan")->exists());
    }

    public function test_semua_laporan_dapat_dibuat_dan_diunduh(): void
    {
        [$instansi] = $this->skenario();
        app(PeringatanService::class)->deteksi(false);
        $this->actingAs($this->user(Role::Admin));

        foreach (array_keys(LaporanService::JENIS) as $jenis) {
            $this->get("/laporan?jenis={$jenis}&instansi_id={$instansi->id}")->assertOk()
                ->assertInertia(fn ($p) => $p->has('hasil.kolom')->has('hasil.baris'));
            $this->get("/laporan/unduh/pdf?jenis={$jenis}&instansi_id={$instansi->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        }
        $this->assertArrayNotHasKey('tidak_bergerak', LaporanService::JENIS);

        Excel::fake();
        $this->get("/laporan/unduh/xlsx?jenis=rekap_unit&instansi_id={$instansi->id}")->assertOk();
        Excel::matchByRegex();
        Excel::assertDownloaded('/^laporan-rekap-unit-.*\.xlsx$/');
    }

    public function test_laporan_pensiun_memakai_agregat_dashboard_dan_menandai_belum_ada_data(): void
    {
        [$instansi] = $this->skenario();
        $tahun = (int) now()->format('Y') + 1;
        DB::table('pensiun_dashboard')->insert([
            ['instansi_siasn_id' => $instansi->fresh()->siasn_instansi_id, 'kel_jabatan_siasn_id' => 'KEL-1', 'jenjang_kode' => 'AM', 'tahun_pensiun' => $tahun, 'jumlah' => 4, 'disamarkan' => false, 'disalin_pada' => now()],
            ['instansi_siasn_id' => $instansi->fresh()->siasn_instansi_id, 'kel_jabatan_siasn_id' => 'KEL-1', 'jenjang_kode' => 'AP', 'tahun_pensiun' => $tahun, 'jumlah' => null, 'disamarkan' => true, 'disalin_pada' => now()],
        ]);

        $hasil = app(LaporanService::class)->buat('pensiun', ['instansi_id' => $instansi->id, 'tahun' => 5]);

        $this->assertSame(4, $hasil['angka'][$tahun]);
        $this->assertSame('Ya (sebagian disamarkan)', $hasil['baris'][0][4]);
        $this->assertNotContains('NIP', $hasil['kolom'], 'tanpa data per orang');
    }

    public function test_operator_hanya_melihat_data_instansinya(): void
    {
        [$instansi] = $this->skenario();
        $lain = $this->instansi('LAIN');
        $operator = $this->user(Role::OperatorInstansi, $instansi);

        $this->actingAs($operator)
            ->get("/laporan?jenis=rekap_instansi&instansi_id={$lain->id}")
            ->assertInertia(fn ($p) => $p->where('filters.instansi_id', $instansi->id));
        $this->get('/analitik')->assertOk();
    }

    /** Operator tidak boleh memakai filter unit_kerja_id milik instansi lain untuk menembus isolasi data. */
    public function test_filter_unit_instansi_lain_ditolak(): void
    {
        [$instansiA] = $this->skenario();
        $lain = $this->instansi('LAIN');
        $unitLain = $this->unit($lain, 'Unit Lain');
        $this->eksisting($unitLain, Jabatan::first(), 2);
        $operator = $this->user(Role::OperatorInstansi, $instansiA);
        $this->actingAs($operator);

        foreach ([
            "/laporan?jenis=pensiun&unit_kerja_id={$unitLain->id}",
            "/proyeksi?unit_kerja_id={$unitLain->id}",
            "/anjab?unit_kerja_id={$unitLain->id}",
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_tren_dan_analitik_dapat_dibuka_semua_peran(): void
    {
        [$instansi] = $this->skenario();
        app(SnapshotService::class)->ambil();
        $tren = app(SnapshotService::class)->tren(['instansi_id' => $instansi->id], 4);
        $this->assertCount(4, $tren);
        $this->assertSame(5, end($tren)['existing']);

        foreach ([Role::Admin, Role::VerifikatorBkn, Role::ValidatorKemenpan, Role::Pimpinan] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/analitik')->assertOk();
            $this->get("/analitik?instansi_id={$instansi->id}")->assertOk();
            $this->get('/peringatan')->assertOk();
        }
    }
}
