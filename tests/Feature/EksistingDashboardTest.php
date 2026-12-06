<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Peringatan;
use App\Services\MonitoringService;
use App\Services\PeringatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Existing per unit dari agregat Dashboard + padanan unit; unit belum dipadankan = "belum ada data", bukan 0. */
class EksistingDashboardTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private function siapkan(): array
    {
        $ins = $this->instansi('X');
        $ins->update(['siasn_instansi_id' => 'INS-X']);
        $padan = $this->unit($ins, 'Biro Padan');
        $lepas = $this->unit($ins, 'Biro Lepas');
        $jab = $this->jabatan('ANL');
        $jab->update(['siasn_jabatan_id' => 'J-ANL']);
        $this->abk($padan, $jab, 5);
        $this->abk($lepas, $jab, 4);
        // pegawais lokal sengaja berbeda: tidak boleh terbaca pada sumber dashboard
        $this->pegawai($padan, $jab, 9);
        DB::table('bezetting_unit_dashboard')->insert([
            ['instansi_siasn_id' => 'INS-X', 'unor_id' => 'U1', 'unor_nama' => 'Biro Padan', 'jabatan_siasn_id' => 'J-ANL', 'jenjang_kode' => 'AM', 'jumlah' => 2, 'disalin_pada' => now()],
            ['instansi_siasn_id' => 'INS-X', 'unor_id' => 'U1', 'unor_nama' => 'Biro Padan', 'jabatan_siasn_id' => 'J-ANL', 'jenjang_kode' => 'AP', 'jumlah' => 1, 'disalin_pada' => now()],
            ['instansi_siasn_id' => 'INS-X', 'unor_id' => 'U2', 'unor_nama' => 'Biro Lepas', 'jabatan_siasn_id' => 'J-ANL', 'jenjang_kode' => 'AM', 'jumlah' => 7, 'disalin_pada' => now()],
        ]);
        DB::table('padanan_unit_siasn')->insert(['instansi_siasn_id' => 'INS-X', 'unor_id' => 'U1', 'unit_kerja_id' => $padan->id, 'created_at' => now(), 'updated_at' => now()]);

        return [$ins, $padan, $lepas];
    }

    public function test_bawaan_lokal_tidak_berubah(): void
    {
        [$ins] = $this->siapkan();
        $s = app(MonitoringService::class)->summary(['instansi_id' => $ins->id]);
        $this->assertSame(9, $s['existing']);
        $this->assertSame(0, $s['belum_ada_data_posisi']);
    }

    public function test_sumber_dashboard_memakai_agregat_dan_unit_belum_dipadankan_belum_ada_data(): void
    {
        [$ins, $padan, $lepas] = $this->siapkan();
        $this->artisan('eksisting:sumber dashboard')->assertSuccessful();
        $this->assertSame('dashboard', Pengaturan::nilai('eksisting.sumber'));

        $svc = app(MonitoringService::class);
        $s = $svc->summary(['instansi_id' => $ins->id]);
        $this->assertSame(3, $s['existing'], 'jumlah per unit dari Dashboard, bukan pegawais lokal');
        $this->assertSame(5, $s['kebutuhan'], 'posisi tanpa data tidak ikut kebutuhan yang dibandingkan');
        $this->assertSame(2, $s['kurang']);
        $this->assertSame(1, $s['belum_ada_data_posisi']);

        $pos = $svc->positions(['instansi_id' => $ins->id])->keyBy('unit_kerja_id');
        $this->assertSame('kurang', $pos[$padan->id]['status']);
        $this->assertSame('belum_ada_data', $pos[$lepas->id]['status']);
        $this->assertSame(1, $svc->positions(['instansi_id' => $ins->id, 'status' => 'belum_ada_data'])->count());
        $this->assertSame(0, $svc->positions(['instansi_id' => $ins->id, 'status' => 'kosong'])->count(), 'tanpa data bukan kosong');
    }

    public function test_perintah_menolak_nilai_lain(): void
    {
        $this->artisan('eksisting:sumber lainnya')->assertFailed();
    }

    public function test_peringatan_abk_kedaluwarsa_memakai_agregat_dashboard(): void
    {
        [$ins, $padan] = $this->siapkan();
        $j2 = $this->jabatan('PRA');
        $j2->update(['siasn_jabatan_id' => 'J-PRA']);
        DB::table('bezetting_unit_dashboard')->insert(['instansi_siasn_id' => 'INS-X', 'unor_id' => 'U1', 'unor_nama' => 'Biro Padan', 'jabatan_siasn_id' => 'J-PRA', 'jenjang_kode' => 'AM', 'jumlah' => 3, 'disalin_pada' => now()]);
        $this->artisan('eksisting:sumber dashboard')->assertSuccessful();

        app(PeringatanService::class)->deteksi(false);
        $p = Peringatan::where('kode', 'abk_kedaluwarsa')->where('instansi_id', $ins->id)->first();
        $this->assertNotNull($p);
        $this->assertSame(1, $p->data['tanpa_abk'], 'hanya posisi berpegawai menurut Dashboard yang belum punya ABK');
        $this->assertSame(0, Peringatan::whereIn('kode', ['data_usang', 'pensiun_mendatang', 'kualitas_data_rendah'])->count());
    }
}
