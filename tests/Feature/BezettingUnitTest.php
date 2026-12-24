<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\Instansi;
use App\Services\Dashboard\BezettingUnitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Agregat bezetting JF per unit dari Dashboard (/jf/bezetting-unit): halaman after_id, gagal sebagian, tanpa data per orang. */
class BezettingUnitTest extends TestCase
{
    use RefreshDatabase;

    private array $data = [];

    private ?int $status = null;

    protected function setUp(): void
    {
        parent::setUp();
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        Instansi::create(['kode' => 'A', 'nama' => 'Instansi A', 'jenis' => 'kementerian', 'siasn_instansi_id' => 'INS-A']);
        Instansi::create(['kode' => 'B', 'nama' => 'Instansi B', 'jenis' => 'kementerian', 'siasn_instansi_id' => 'INS-B']);
        Instansi::create(['kode' => 'C', 'nama' => 'Tanpa ID', 'jenis' => 'kementerian']);
        $this->data = [
            'INS-A' => [
                ['id' => 1, 'unor_id' => 'U1', 'unor_nama' => 'Biro Satu', 'tanpa_unit_kerja' => false, 'kel_jabatan_siasn_id' => 'K1', 'jabatan_siasn_id' => 'J1', 'jenjang_kode' => 'AM', 'jumlah' => 2, 'disamarkan' => false],
                ['id' => 2, 'unor_id' => 'U2', 'unor_nama' => 'Biro Dua', 'tanpa_unit_kerja' => false, 'kel_jabatan_siasn_id' => 'K1', 'jabatan_siasn_id' => 'J1', 'jenjang_kode' => 'AP', 'jumlah' => 3, 'disamarkan' => false],
                ['id' => 3, 'unor_id' => null, 'unor_nama' => null, 'tanpa_unit_kerja' => true, 'kel_jabatan_siasn_id' => 'K1', 'jabatan_siasn_id' => 'J1', 'jenjang_kode' => 'AP', 'jumlah' => 1, 'disamarkan' => false],
            ],
            'INS-B' => [
                ['id' => 1, 'unor_id' => 'U9', 'unor_nama' => 'Bagian Sembilan', 'tanpa_unit_kerja' => false, 'kel_jabatan_siasn_id' => 'K2', 'jabatan_siasn_id' => 'J2', 'jenjang_kode' => 'AM', 'jumlah' => 4, 'disamarkan' => false],
            ],
        ];
        Http::fake(function (HttpRequest $r) {
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);
            $ins = $q['instansi_siasn_id'] ?? '';
            if ($this->status && $ins === 'INS-B') {
                return Http::response(['message' => 'galat'], $this->status);
            }
            $after = (int) ($q['after_id'] ?? 0);
            $sisa = array_values(array_filter($this->data[$ins] ?? [], fn ($b) => $b['id'] > $after));
            $isi = array_slice($sisa, 0, 2);
            $lagi = count($sisa) > 2;

            return Http::response(['data' => $isi, 'meta' => ['count' => count($isi), 'next_after_id' => $lagi ? end($isi)['id'] : null, 'has_more' => $lagi, 'tanpa_penyamaran' => true]]);
        });
    }

    public function test_tarik_mengikuti_halaman_dan_hanya_instansi_ber_id(): void
    {
        $this->artisan('integrasi:tarik-unit')->expectsOutputToContain('2 instansi, 4 baris')->assertSuccessful();
        $this->assertSame(3, DB::table('bezetting_unit_dashboard')->where('instansi_siasn_id', 'INS-A')->count());
        $this->assertSame(1, DB::table('bezetting_unit_dashboard')->where('tanpa_unit_kerja', true)->count());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'instansi_siasn_id=INS-A') && str_contains($r->url(), 'after_id=2'));
        $kolom = DB::getSchemaBuilder()->getColumnListing('bezetting_unit_dashboard');
        $this->assertSame([], array_values(array_filter($kolom, fn ($c) => preg_match('/nip|nama_pegawai/', $c))));
    }

    public function test_tarik_ulang_mengganti_salinan_instansi_bukan_menambah(): void
    {
        $this->artisan('integrasi:tarik-unit')->assertSuccessful();
        array_pop($this->data['INS-A']);
        $this->artisan('integrasi:tarik-unit --instansi='.Instansi::where('kode', 'A')->value('id'))->assertSuccessful();
        $this->assertSame(2, DB::table('bezetting_unit_dashboard')->where('instansi_siasn_id', 'INS-A')->count());
        $this->assertSame(1, DB::table('bezetting_unit_dashboard')->where('instansi_siasn_id', 'INS-B')->count());
    }

    /** KEB-M7: tanpa izin jf-agregat-unit Dashboard menyamarkan sel kecil; jangan disimpan sebagai 0. */
    public function test_angka_unit_disamarkan_menggagalkan_tarikan_dan_salinan_lama_tetap(): void
    {
        $this->artisan('integrasi:tarik-unit')->assertSuccessful();
        $sebelum = DB::table('bezetting_unit_dashboard')->sum('jumlah');
        $this->data = array_map(fn ($b) => array_map(fn ($r) => ['jumlah' => null, 'disamarkan' => true] + $r, $b), $this->data);
        $hasil = app(BezettingUnitService::class)->tarik();

        $this->assertStringContainsString('jf-agregat-unit', implode(' ', $hasil['gagal']));
        $this->assertEquals($sebelum, DB::table('bezetting_unit_dashboard')->sum('jumlah'));
    }

    public function test_gagal_satu_instansi_mempertahankan_salinan_lama_dan_laju_menghentikan_putaran(): void
    {
        $this->artisan('integrasi:tarik-unit')->assertSuccessful();
        $this->status = 500;
        $this->artisan('integrasi:tarik-unit')->expectsOutputToContain('salinan lama dipertahankan')->assertFailed();
        $this->assertSame(1, DB::table('bezetting_unit_dashboard')->where('instansi_siasn_id', 'INS-B')->count());

        $this->status = 429;
        $this->artisan('integrasi:tarik-unit')->expectsOutputToContain('Putaran dihentikan')->assertFailed();
        $this->assertSame(1, DB::table('bezetting_unit_dashboard')->where('instansi_siasn_id', 'INS-B')->count());
    }
}
