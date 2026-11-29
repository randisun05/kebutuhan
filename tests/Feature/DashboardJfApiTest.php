<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\InstansiAlias;
use App\Models\InstansiPembina;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\KebutuhanFakta;
use App\Models\RefInstansiBkn;
use App\Models\RekomendasiJf;
use App\Models\SumberData;
use App\Services\Dashboard\DashboardJfClient;
use App\Services\Dashboard\DashboardJfException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-03: klien GET /api/v1/jf/bezetting (kontrak A6: kursor after_id, kode baku) dan perintah jf:tarik-dashboard. */
class DashboardJfApiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const ANALIS = '142ed0958cfd4a5780f5fd3c8ed26698';

    private const INSTANSI = 'A5EB03E23B00F6A0E040640A040252AD';

    private function konfigurasi(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dash.test', 'token' => 'rahasia', 'timeout' => 15, 'is_active' => true]);
        SumberData::where('kode', 'bezetting_dashboard')->update(['is_active' => true]);
        $analis = JfJabatanPokok::where('kode', 'analis')->firstOrFail();
        if (! $analis->jenjangs()->exists()) {
            $analis->jenjangs()->attach(JfJenjang::where('kode', 'muda')->value('id'), ['urutan_kolom' => 2]);
        }
    }

    private function baris(array $ubah = []): array
    {
        return $ubah + [
            'id' => 1, 'instansi_siasn_id' => self::INSTANSI, 'instansi_nama' => 'Kementerian Contoh', 'kel_jabatan_siasn_id' => self::ANALIS,
            'kel_jabatan_nama' => 'Analis SDM Aparatur', 'jabatan_siasn_id' => null, 'jenjang_kode' => 'MU', 'jenjang_nama' => 'Ahli Muda',
            'jenis_asn' => 'PNS', 'jumlah' => 4, 'terpetakan' => true,
        ];
    }

    private function halaman(array $data, ?int $next = null, ?string $per = null): array
    {
        return ['per' => $per, 'data' => $data, 'meta' => [
            'sumber' => $per ? 'snapshot' : 'terkini', 'instansi_pembina_kode' => 'bkn', 'count' => count($data),
            'belum_terpetakan' => collect($data)->where('terpetakan', false)->count(), 'next_after_id' => $next, 'has_more' => $next !== null,
            'generated_at' => '2026-11-29T02:30:00+07:00',
        ]];
    }

    public function test_klien_menolak_bila_belum_aktif(): void
    {
        $this->expectException(DashboardJfException::class);
        app(DashboardJfClient::class)->ambil('bkn');
    }

    public function test_klien_menolak_bila_koneksi_dinonaktifkan(): void
    {
        $this->konfigurasi();
        ApiConnection::where('key', 'pusbin')->update(['is_active' => false]);
        Http::fake();
        $this->expectExceptionMessage('menu Integrasi');
        try {
            app(DashboardJfClient::class)->ambil('bkn');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_klien_mengikuti_kursor_after_id_dengan_token_dan_mencatat_log(): void
    {
        $this->konfigurasi();
        Http::fake([
            'dash.test/api/v1/jf/bezetting*' => Http::sequence()
                ->push($this->halaman([$this->baris(['id' => 7, 'jumlah' => '7'])], 7, '2026-11-01'))
                ->push($this->halaman([$this->baris(['id' => 9, 'jumlah' => 3, 'jenis_asn' => 'PPPK'])], null, '2026-11-01')),
        ]);

        $hasil = app(DashboardJfClient::class)->ambil('bkn', '2026-11-15');

        $this->assertSame('2026-11-01', $hasil['per']);
        $this->assertSame([7, 3], array_column($hasil['baris'], 'jumlah'));
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer rahasia') && $r['instansi_pembina_kode'] === 'bkn' && $r['per'] === '2026-11-15' && ! isset($r['after_id']));
        Http::assertSent(fn ($r) => (string) ($r['after_id'] ?? '') === '7' && (int) $r['limit'] === 500);

        // log panggilan keluar: host + path saja, tanpa token dan query
        $this->assertSame(2, ApiRequestLog::where('direction', 'out')->count());
        $this->assertSame('/api/v1/jf/bezetting', ApiRequestLog::first()->path);
        $this->assertSame(200, ApiConnection::where('key', 'pusbin')->value('last_status'));
    }

    public function test_klien_melaporkan_akses_ditolak_snapshot_tidak_ada_dan_kursor_macet(): void
    {
        $this->konfigurasi();
        Http::fake(['dash.test/*' => Http::sequence()
            ->push([], 401)
            ->push(['message' => 'Belum ada snapshot'], 404)
            ->push($this->halaman([$this->baris()], 5))
            ->push($this->halaman([$this->baris()], 5)),
        ]);
        $klien = app(DashboardJfClient::class);

        foreach ([[null, 'menolak akses'], ['2020-01-01', 'belum memiliki snapshot'], [null, 'tidak bergerak']] as [$per, $pesan]) {
            try {
                $klien->ambil('bkn', $per);
                $this->fail("Diharapkan galat: {$pesan}");
            } catch (DashboardJfException $e) {
                $this->assertStringContainsString($pesan, $e->getMessage());
            }
        }
    }

    public function test_pembina_tanpa_kode_baku_ditolak(): void
    {
        $this->konfigurasi();
        InstansiPembina::where('kode', 'bkn')->update(['kode_baku' => null]);
        Http::fake();
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('belum punya kode baku')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_perintah_mencocokkan_lewat_kode_baku_menulis_fakta_berversi_dan_melaporkan_yang_tak_cocok(): void
    {
        $this->konfigurasi();
        RefInstansiBkn::create(['siasn_id' => self::INSTANSI, 'nama' => 'Kementerian Contoh']);
        $data = [
            $this->baris(['jumlah' => 4]),
            $this->baris(['id' => 2, 'jenis_asn' => 'PPPK', 'jumlah' => 2, 'instansi_siasn_id' => strtolower(self::INSTANSI)]), // PPPK dijumlahkan; kode tanpa beda huruf
            $this->baris(['id' => 3, 'kel_jabatan_siasn_id' => null, 'kel_jabatan_nama' => 'Jabatan Ghaib', 'terpetakan' => false, 'jumlah' => 9]),
            $this->baris(['id' => 4, 'kel_jabatan_siasn_id' => 'ffffffffffffffffffffffffffffffff', 'kel_jabatan_nama' => 'JF Lain', 'jumlah' => 5]),
            $this->baris(['id' => 5, 'jenjang_kode' => 'TR', 'jenjang_nama' => 'Terampil', 'jumlah' => 1]), // tidak berlaku untuk Analis
        ];
        Http::fake(['dash.test/*' => function () use (&$data) {
            return Http::response($this->halaman($data));
        }]);

        $this->artisan('jf:tarik-dashboard --uji')->expectsOutputToContain('1 belum terpetakan di Dashboard, 1 siap ditulis')->assertSuccessful();
        $this->assertSame(0, KebutuhanFakta::count());

        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('1 fakta baru')->expectsOutputToContain('Jabatan Ghaib')
            ->expectsOutputToContain('ffffffffffffffffffffffffffffffff')->expectsOutputToContain('tidak berlaku')->assertSuccessful();
        $f = KebutuhanFakta::where('is_terbaru', true)->get();
        $this->assertCount(1, $f);
        $this->assertSame(6, $f->first()->nilai);
        $this->assertSame(now()->toDateString(), $f->first()->tanggal_data?->toDateString() ?? (string) $f->first()->tanggal_data);
        $this->assertSame(1, RekomendasiJf::count());
        $alias = InstansiAlias::firstOrFail();
        $this->assertSame([self::INSTANSI, 'dashboard'], [$alias->instansi_siasn_id, $alias->asal]);

        // data sama: tidak ada versi baru; data berubah: versi lama menjadi riwayat; alias tidak digandakan
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('0 fakta baru')->assertSuccessful();
        $data[0]['jumlah'] = 10;
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('1 fakta baru')->assertSuccessful();
        $this->assertSame(2, KebutuhanFakta::count());
        $this->assertSame(12, KebutuhanFakta::where('is_terbaru', true)->value('nilai'));
        $this->assertSame(1, InstansiAlias::count());
    }

    public function test_instansi_tanpa_referensi_bkn_dibuatkan_alias_berkode_dan_nama_bentrok_dibedakan(): void
    {
        $this->konfigurasi();
        InstansiAlias::create(['nama' => 'Kementerian Contoh', 'nama_normal' => InstansiAlias::normalisasi('Kementerian Contoh'), 'instansi_siasn_id' => 'B0000000000000000000000000000000']);
        Http::fake(['dash.test/*' => Http::response($this->halaman([$this->baris()]))]);

        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('1 alias baru')->assertSuccessful();

        $baru = InstansiAlias::where('instansi_siasn_id', self::INSTANSI)->firstOrFail();
        $this->assertStringContainsString(self::INSTANSI, $baru->nama);
        $this->assertNull($baru->ref_instansi_id);
    }
}
