<?php

namespace Tests\Feature;

use App\Enums\Role;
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
use App\Support\SalinanBezetting;
use App\Support\Waktu;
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
        $this->assertSame(Waktu::kini()->toDateString(), $f->first()->tanggal_data?->toDateString() ?? (string) $f->first()->tanggal_data);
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

    public function test_instansi_berkode_sementara_dashboard_masuk_ke_alias_yang_sudah_ada(): void
    {
        // kode internal sementara Dashboard (bukan ID SIASN, mis. BIN) dicocokkan apa adanya, tanpa membuat alias baru
        $this->konfigurasi();
        $sementara = '67e0d85a-173a-4300-b82f-0c5f4ff51c3e';
        $bin = InstansiAlias::create(['nama' => 'Badan Intelijen Negara', 'nama_normal' => InstansiAlias::normalisasi('Badan Intelijen Negara'), 'instansi_siasn_id' => $sementara]);
        Http::fake(['dash.test/*' => Http::response($this->halaman([$this->baris(['instansi_siasn_id' => strtoupper($sementara), 'instansi_nama' => 'Badan Intelijen Negara'])]))]);

        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('0 alias baru')->assertSuccessful();

        $this->assertSame(1, InstansiAlias::count());
        $this->assertSame(4, (int) KebutuhanFakta::where('is_terbaru', true)->whereHas('rekomendasi', fn ($q) => $q->where('alias_id', $bin->id))->sum('nilai'));
    }

    public function test_angka_yang_hilang_di_dashboard_dinolkan_dan_selisih_serta_umur_salinan_dicatat(): void
    {
        $this->konfigurasi();
        $lain = 'B1111111111111111111111111111111';
        $data = [
            $this->baris(['jumlah' => 4]),
            $this->baris(['id' => 2, 'instansi_siasn_id' => $lain, 'instansi_nama' => 'Pemda Lain', 'jumlah' => 3]),
            $this->baris(['id' => 3, 'instansi_siasn_id' => null, 'instansi_nama' => 'Belum Terpetakan', 'terpetakan' => false, 'jumlah' => 2]),
        ];
        $putus = false;
        Http::fake(['dash.test/*' => function () use (&$data, &$putus) {
            return $putus ? Http::response(['message' => 'galat'], 500) : Http::response($this->halaman($data));
        }]);
        $pembina = InstansiPembina::where('kode', 'bkn')->firstOrFail();

        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('0 dinolkan')->assertSuccessful();
        $s = SalinanBezetting::status($pembina->id);
        $this->assertFalse($s['usang']);
        $this->assertSame(0, $s['dinolkan']);
        // baris yang instansinya belum terpetakan ada di total Dashboard tetapi tidak di salinan
        $this->assertSame([['jabatan' => 'Analis SDM Aparatur', 'dashboard' => 9, 'salinan' => 7, 'selisih' => -2]],
            array_map(fn ($x) => array_diff_key($x, ['jenjang' => 1]), $s['selisih']));

        // Pemda Lain hilang dari Dashboard: dinolkan sebagai versi baru, riwayat 3 tetap ada
        unset($data[1]);
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('1 dinolkan')->assertSuccessful();
        $f = KebutuhanFakta::whereHas('rekomendasi.alias', fn ($q) => $q->where('instansi_siasn_id', $lain))->orderBy('id')->pluck('nilai', 'is_terbaru');
        $this->assertSame([0 => 3, 1 => 0], $f->all());

        // jumlah kosong tidak dinolkan; tarikan kosong tidak menolkan apa pun
        $data[0]['jumlah'] = null;
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('0 dinolkan')->assertSuccessful();
        $data = [];
        $this->artisan('jf:tarik-dashboard')->expectsOutputToContain('0 dinolkan')->assertSuccessful();
        $this->assertSame(4, KebutuhanFakta::whereHas('rekomendasi.alias', fn ($q) => $q->where('instansi_siasn_id', self::INSTANSI))->where('is_terbaru', true)->value('nilai'));

        // gagal dan usang tampil di halaman Perbandingan
        $putus = true;
        $this->travel(3)->days();
        $this->artisan('jf:tarik-dashboard')->assertFailed();
        $this->actingAs($this->user(Role::Admin))->get('/perbandingan-jf')->assertOk()->assertInertia(fn ($p) => $p
            ->where('salinanBezetting.usang', true)->where('salinanBezetting.umur_hari', 3)->has('salinanBezetting.gagal.pesan'));
    }

    public function test_penanda_salinan_tidak_tampil_bila_sumber_dashboard_nonaktif(): void
    {
        $this->assertNull(SalinanBezetting::status(InstansiPembina::where('kode', 'bkn')->value('id')));
        $this->actingAs($this->user(Role::Admin))->get('/rekomendasi-jf')->assertOk()->assertInertia(fn ($p) => $p->where('salinanBezetting', null));
    }
}
