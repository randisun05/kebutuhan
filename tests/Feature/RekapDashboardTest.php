<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ApiConnection;
use App\Models\Instansi;
use App\Models\InstansiAlias;
use App\Models\JfJabatanPokok;
use App\Models\RekomendasiJf;
use App\Services\Dashboard\RekapDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-06: salinan rekap ukom dan pembinaan dari Dashboard (kontrak DSB-07) dan konteksnya di halaman Perbandingan. */
class RekapDashboardTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const INSTANSI = 'A5EB03E23B00F6A0E040640A040252AD';

    private array $ukom = [];

    private array $pembinaan = [];

    private bool $putus = false;

    protected function setUp(): void
    {
        parent::setUp();
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        $this->ukom = [
            ['id' => 1, 'instansi_siasn_id' => self::INSTANSI, 'instansi_nama' => 'Kementerian Contoh', 'periode_ref' => 'P-2026-09', 'jenis_ujian_kode' => 'KJ', 'daftar' => 6, 'batal' => 1, 'hadir' => 5, 'lulus' => 3, 'tidak_lulus' => 2, 'tingkat_lulus' => 0.6, 'terpetakan' => true],
            ['id' => 2, 'instansi_siasn_id' => self::INSTANSI, 'instansi_nama' => 'Kementerian Contoh', 'periode_ref' => 'P-2026-10', 'jenis_ujian_kode' => 'KJ', 'daftar' => 6, 'batal' => 0, 'hadir' => 5, 'lulus' => 4, 'tidak_lulus' => 1, 'tingkat_lulus' => 0.8, 'terpetakan' => true],
            ['id' => 3, 'instansi_siasn_id' => null, 'instansi_nama' => 'Instansi Antah', 'periode_ref' => 'P-2026-10', 'jenis_ujian_kode' => 'PJ', 'daftar' => 2, 'batal' => 0, 'hadir' => 0, 'lulus' => 0, 'tidak_lulus' => 0, 'tingkat_lulus' => null, 'terpetakan' => false],
        ];
        $this->pembinaan = [
            ['id' => 1, 'instansi_siasn_id' => self::INSTANSI, 'instansi_nama' => 'Kementerian Contoh', 'kegiatan_diikuti' => 3, 'peserta_hadir' => 15, 'peserta_terdaftar' => 18, 'konsultasi' => 4, 'terakhir_dibina' => '2026-11-02', 'terpetakan' => true],
        ];
        Http::fake(function (HttpRequest $r) {
            if ($this->putus && str_contains($r->url(), 'after_id=2')) {
                return Http::response(['message' => 'galat'], 500);
            }
            $path = parse_url($r->url(), PHP_URL_PATH);
            $data = $path === '/api/v1/ukom/rekap' ? $this->ukom : $this->pembinaan;
            $after = (int) ($r['after_id'] ?? 0);
            $limit = 2;   // halaman kecil agar kursor teruji
            $halaman = array_values(array_filter($data, fn ($b) => $b['id'] > $after));
            $isi = array_slice($halaman, 0, $limit);
            $lagi = count($halaman) > $limit;

            return Http::response(['data' => $isi, 'meta' => ['count' => count($isi), 'next_after_id' => $lagi ? end($isi)['id'] : null, 'has_more' => $lagi, 'generated_at' => now()->toIso8601String()]]);
        });
    }

    public function test_tarik_rekap_mengikuti_kursor_dan_mengganti_salinan(): void
    {
        $this->artisan('integrasi:tarik-rekap')->expectsOutputToContain('rekap ukom: 3 baris')->expectsOutputToContain('rekap pembinaan: 1 baris')->assertSuccessful();
        $this->assertSame(3, DB::table('rekap_ukom')->count());
        $this->assertSame('2026-11-02', (string) DB::table('rekap_pembinaan')->value('terakhir_dibina'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/v1/ukom/rekap') && str_contains($r->url(), 'after_id=2'));

        // tarik ulang: salinan diganti, bukan ditambah
        array_pop($this->ukom);
        $this->artisan('integrasi:tarik-rekap ukom')->assertSuccessful();
        $this->assertSame(2, DB::table('rekap_ukom')->count());
    }

    public function test_penarikan_gagal_di_tengah_mempertahankan_salinan_lama(): void
    {
        $this->artisan('integrasi:tarik-rekap ukom')->assertSuccessful();
        $this->putus = true;
        $this->artisan('integrasi:tarik-rekap ukom')->expectsOutputToContain('salinan lama dipertahankan')->assertFailed();
        $this->assertSame(3, DB::table('rekap_ukom')->count());
    }

    public function test_konteks_tampil_di_halaman_perbandingan(): void
    {
        $alias = InstansiAlias::create(['nama' => 'Kementerian Contoh', 'nama_normal' => 'kementerian contoh', 'instansi_siasn_id' => strtolower(self::INSTANSI)]);
        RekomendasiJf::create(['alias_id' => $alias->id, 'jabatan_pokok_id' => JfJabatanPokok::where('kode', 'analis')->value('id'), 'status_rekom' => 'Sudah']);
        $admin = $this->user(Role::Admin);

        $this->actingAs($admin)->get('/perbandingan-jf')->assertOk()->assertInertia(fn ($p) => $p->where('rekapDisalin.ukom', null)->where('datas.data.0.konteks', null));

        $this->artisan('integrasi:tarik-rekap')->assertSuccessful();
        $this->actingAs($admin)->get('/perbandingan-jf')->assertOk()->assertInertia(fn ($p) => $p
            ->where('datas.data.0.konteks.ukom', ['hadir' => 10, 'lulus' => 7, 'periode' => 2, 'tingkat' => 70, 'minimal' => false])
            ->where('datas.data.0.konteks.pembinaan.kegiatan', 3)
            ->where('datas.data.0.konteks.pembinaan.terakhir', '2026-11-02'));
    }

    /** KEB-M7: angka yang disamarkan Dashboard (null) tidak boleh menjadi 0. */
    public function test_angka_disamarkan_disimpan_null_dan_ditandai_minimal(): void
    {
        $samar = ['daftar' => null, 'batal' => null, 'hadir' => null, 'lulus' => null, 'tidak_lulus' => null, 'tingkat_lulus' => null, 'disamarkan' => true];
        $this->ukom[1] = $samar + $this->ukom[1];
        $this->pembinaan[0] = ['kegiatan_diikuti' => null, 'peserta_hadir' => null, 'peserta_terdaftar' => null, 'konsultasi' => null, 'disamarkan' => true] + $this->pembinaan[0];
        $this->artisan('integrasi:tarik-rekap')->assertSuccessful();

        $baris = DB::table('rekap_ukom')->where('periode_ref', 'P-2026-10')->whereNotNull('instansi_siasn_id')->sole();
        $this->assertNull($baris->hadir);
        $this->assertNull($baris->lulus);
        $this->assertSame(1, (int) $baris->disamarkan);
        $k = app(RekapDashboardService::class)->konteks()[mb_strtolower(self::INSTANSI)];
        $this->assertSame(['hadir' => 5, 'lulus' => 3, 'periode' => 2, 'tingkat' => null, 'minimal' => true], $k['ukom']);
        $this->assertTrue($k['pembinaan']['minimal']);
        $agregat = app(RekapDashboardService::class)->agregat();
        $this->assertSame([true, null, true], [$agregat['ukom']['minimal'], $agregat['ukom']['tingkat'], $agregat['pembinaan']['minimal']]);
    }

    public function test_rekap_instansi_tampil_di_monitoring_dan_operator_dibatasi(): void
    {
        $instansi = Instansi::create(['kode' => 'K-1', 'nama' => 'Kementerian Contoh', 'jenis' => 'kementerian', 'siasn_instansi_id' => strtolower(self::INSTANSI)]);
        $lain = Instansi::create(['kode' => 'K-2', 'nama' => 'Instansi Lain', 'jenis' => 'kementerian']);
        $operator = $this->user(Role::OperatorInstansi, $instansi);
        $url = "/monitoring/instansi/{$instansi->id}";

        $this->actingAs($operator)->get($url)->assertOk()->assertInertia(fn ($p) => $p->where('rekapDashboard', null));

        $this->artisan('integrasi:tarik-rekap')->assertSuccessful();
        $this->actingAs($operator)->get($url)->assertOk()->assertInertia(fn ($p) => $p
            ->where('rekapDashboard.data.ukom.lulus', 7)
            ->where('rekapDashboard.data.pembinaan.kegiatan', 3));
        $this->actingAs($operator)->get("/monitoring/instansi/{$lain->id}")->assertForbidden();
        $this->actingAs($this->user(Role::Admin))->get("/monitoring/instansi/{$lain->id}")->assertOk()->assertInertia(fn ($p) => $p
            ->where('rekapDashboard.ber_id', false)->where('rekapDashboard.data', null));
    }

    public function test_kartu_ekosistem_di_dashboard_agregat_dan_per_instansi(): void
    {
        $instansi = Instansi::create(['kode' => 'K-1', 'nama' => 'Kementerian Contoh', 'jenis' => 'kementerian', 'siasn_instansi_id' => strtolower(self::INSTANSI)]);
        $admin = $this->user(Role::Admin);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->where('ekosistem.lingkup', 'semua')->where('ekosistem.rekap', null));

        $this->artisan('integrasi:tarik-rekap')->assertSuccessful();
        $this->actingAs($admin)->get('/dashboard')->assertInertia(fn ($p) => $p
            ->where('ekosistem.rekap.ukom.lulus', 7)->where('ekosistem.rekap.pembinaan.kegiatan', 3));
        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))->get('/dashboard')->assertInertia(fn ($p) => $p
            ->where('ekosistem.lingkup', 'instansi')->where('ekosistem.rekap.data.ukom.lulus', 7));
    }
}
