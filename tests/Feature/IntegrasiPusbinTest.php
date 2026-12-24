<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiAlias;
use App\Models\ReferensiItem;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Models\User;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\PusbinKonfigurasiException;
use App\Services\Pusbin\Referensi;
use App\Services\Pusbin\Rekonsiliasi;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tes contoh Paket Integrasi DSB v2 (penyesuaian KEB: pengguna dan gate milik aplikasi, header versi Inertia) (salin ke tests/Feature aplikasi Anda bersama tests/fixtures/pusbin).
 * Jawaban DSB ditiru dengan Http::fake() memakai fixture yang bentuknya diuji terhadap API DSB sungguhan (KlienLaravelTest di DSB).
 */
class IntegrasiPusbinTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<HttpRequest> */
    private array $permintaan = [];

    /** @var array<string, \Closure> pola path => penjawab */
    private array $jawab = [];

    protected function setUp(): void
    {
        parent::setUp();
        SumberContoh::$data = [];
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        Http::fake(function (HttpRequest $r) {
            $this->permintaan[] = $r;
            $path = parse_url($r->url(), PHP_URL_PATH);
            foreach ($this->jawab as $pola => $f) {
                if (preg_match($pola, $path)) {
                    return $f($r);
                }
            }

            return Http::response(['message' => 'tidak ditiru'], 404);
        });
    }

    private function fixture(string $nama): array
    {
        return json_decode(file_get_contents(base_path("tests/fixtures/pusbin/{$nama}.json")), true);
    }

    private function terimaSemua(): void
    {
        $this->jawab['#^/api/v1/ingest/#'] = fn (HttpRequest $r) => Http::response(['status' => 'ok', 'accepted' => count($r['items']), 'rejected' => 0, 'errors' => []]);
    }

    public function test_koneksi_dari_basis_data_token_terenkripsi_dan_tanpa_env(): void
    {
        $raw = DB::table('api_connections')->value('token');
        $this->assertNotSame('pusbin_rahasia', $raw);
        $this->assertArrayNotHasKey('token', ApiConnection::first()->toArray());

        $this->jawab['#^/api/v1/ping$#'] = fn () => Http::response($this->fixture('ping'));
        $this->assertSame('UJI', app(PusbinClient::class)->ping()['client']);
        $this->assertSame('Bearer pusbin_rahasia', $this->permintaan[0]->header('Authorization')[0]);
        $this->assertSame(['out', 200], [ApiRequestLog::first()->direction, ApiRequestLog::first()->status]);

        ApiConnection::query()->update(['is_active' => false]);
        $this->expectException(PusbinKonfigurasiException::class);
        app(PusbinClient::class)->ping();
    }

    public function test_kirim_dipecah_500_kunci_per_potongan_dan_nomor_galat_global(): void
    {
        $this->jawab['#^/api/v1/ingest/#'] = function (HttpRequest $r) {
            $n = count($r['items']);
            $err = $n === 100 ? [['item' => 50, 'field' => 'status', 'message' => 'salah']] : [];

            return Http::response(['status' => $err ? 'partial' : 'ok', 'accepted' => $n - count($err), 'rejected' => count($err), 'errors' => $err]);
        };
        $items = array_map(fn ($i) => ['nip' => sprintf('19800101200501%04d', $i), 'versi' => 1], range(1, 600));
        $h = app(PusbinClient::class)->kirim('hasil-ukom', $items, 'hasil:P1:v1');

        $this->assertSame([2, 599, 1, 550], [$h->kiriman, $h->diterima, $h->ditolak, $h->galat[0]['item']]);
        $this->assertSame(['hasil:P1:v1:0', 'hasil:P1:v1:1'], array_map(fn ($r) => $r->header('Idempotency-Key')[0], $this->permintaan));
    }

    public function test_outbox_dari_sumber_dataset_kursor_dan_idempoten(): void
    {
        $this->terimaSemua();
        SumberContoh::$data = array_map(fn ($i) => ['kode_ref' => "R{$i}", 'versi' => 1], range(1, 7));
        $ds = IntegrasiDataset::create(['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class, 'aktif' => true, 'ukuran_batch' => 3]);
        $outbox = app(Outbox::class);

        $this->assertSame(3, $outbox->antrekan($ds));
        $this->assertSame('7', $ds->fresh()->kursor);
        $this->assertSame(0, $outbox->antrekan($ds->fresh()), 'tidak ada perubahan baru');

        $outbox->jatuhTempo()->get()->each(fn ($b) => $outbox->kirim($b));
        $this->assertSame(3, IntegrasiOutbox::where('status', 'terkirim')->count());
        $this->assertNotNull($ds->fresh()->terakhir_berhasil_pada);

        // backfill: kursor diulang, isi sama → kunci sama → tidak berganda
        $ds->forceFill(['kursor' => null])->save();
        $this->assertSame(0, $outbox->antrekan($ds->fresh()));
        $this->assertSame(3, IntegrasiOutbox::count());
    }

    /** 2.2.1: isi yang kembali ke nilai lama adalah perubahan baru dan harus dikirim lagi. */
    public function test_isi_yang_kembali_ke_nilai_lama_dikirim_lagi(): void
    {
        $this->terimaSemua();
        $ds = IntegrasiDataset::create(['kode' => 'judul', 'kelas_sumber' => SumberJudul::class, 'aktif' => true, 'ukuran_batch' => 10]);
        $outbox = app(Outbox::class);
        foreach (['A', 'B', 'A'] as $n => $judul) {
            SumberJudul::$keadaan = [$judul, (string) ($n + 1)];
            $this->assertSame(1, $outbox->antrekan($ds->fresh()), "perubahan ke-{$n} ({$judul})");
        }
        $outbox->jatuhTempo()->get()->each(fn ($b) => $outbox->kirim($b));
        $this->assertSame(['A', 'B', 'A'], array_map(fn ($r) => $r['items'][0]['nama'], $this->permintaan));
    }

    /** 2.3.0: sesudah 9 kali gagal tetap dicoba sekali sehari, bukan berhenti selamanya. */
    public function test_gagal_berulang_dicoba_sekali_sehari_sampai_pulih(): void
    {
        $outbox = app(Outbox::class);
        $outbox->tambah('hasil-ukom', [['nip' => '1']], 'lama');
        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response(['message' => 'sibuk'], 503);
        Carbon::setTestNow('2026-11-29 10:00:00');
        for ($i = 1; $i <= Outbox::MAKS_PERCOBAAN + 1; $i++) {
            $baris = $outbox->kirim($outbox->jatuhTempo()->sole());
            $this->assertSame(['gagal', $i], [$baris->status, $baris->percobaan]);
            $jeda = (int) abs(now()->diffInMinutes($baris->jadwal_berikut));
            $this->assertSame(Outbox::JEDA_MENIT[$i - 1] ?? 1440, $jeda, "percobaan ke-{$i}");
            Carbon::setTestNow($baris->jadwal_berikut->copy()->addSecond());
        }
        $this->assertStringContainsString('sudah 10 kali gagal', $baris->galat_terakhir);

        $baris->forceFill(['jadwal_berikut' => null])->save();                     // baris yang berhenti di paket lama
        $this->terimaSemua();
        $this->assertSame('terkirim', $outbox->kirim($outbox->jatuhTempo()->sole())->status);
        Carbon::setTestNow();
    }

    /** 2.3.0: hanya DSB yang mencatat LEBIH SEDIKIT yang dianggap selisih; rentangnya sama di kedua sisi. */
    public function test_rekonsiliasi_membandingkan_rentang_yang_sama(): void
    {
        $buat = fn (string $k, int $n, $kapan) => IntegrasiOutbox::create(['dataset' => 'hasil-ukom', 'idempotency_key' => $k, 'payload' => ['items' => []],
            'jumlah_item' => $n, 'status' => 'terkirim', 'diterima' => $n, 'terkirim_pada' => $kapan]);
        $buat('lama', 100, now()->subDays(60));                                     // log DSB-nya mungkin sudah dipangkas
        $buat('baru', 5, now()->subDay());
        $periksa = function (int $diterima, int $retensi = 90) {
            $this->jawab['#/status$#'] = fn () => Http::response(['item_diterima_total' => $diterima, 'log_retensi_hari' => $retensi]);

            return app(Rekonsiliasi::class)->periksa('hasil-ukom');
        };

        $r = $periksa(5);
        $this->assertSame([true, 5, 5], [$r['cocok'], $r['dsb'], $r['aplikasi']]);
        $this->assertStringContainsString('sejak=', end($this->permintaan)->url());
        $this->assertTrue($periksa(8)['cocok'], 'kirim ulang tercatat dua kali di DSB');
        $this->assertFalse($periksa(4)['cocok']);
        $this->assertSame(6, $periksa(5, 7)['hari'], 'tidak melebihi retensi log DSB');

        $outbox = app(Outbox::class);
        $outbox->tambah('hasil-ukom', [['nip' => '1']], 'baru-antre');
        $this->assertTrue($periksa(5)['cocok'], 'baris yang baru diantrekan belum tertahan');
        IntegrasiOutbox::where('status', 'menunggu')->update(['status' => 'gagal']);
        $this->assertSame(1, $periksa(5)['tertahan']);
    }

    public function test_gagal_sementara_dijadwal_ulang_permanen_berhenti_dan_sebagian_dicatat(): void
    {
        $outbox = app(Outbox::class);
        $outbox->tambah('hasil-ukom', [['nip' => '1']], 'a');
        $baris = IntegrasiOutbox::sole();
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response(['message' => 'sibuk'], 503);
        $outbox->kirim($baris);
        $this->assertSame(['gagal', 1, '2026-11-29 10:01:00'], [$baris->status, $baris->percobaan, $baris->jadwal_berikut->format('Y-m-d H:i:s')]);
        $this->assertCount(0, $outbox->jatuhTempo()->get(), 'belum jatuh tempo');

        Carbon::setTestNow('2026-11-29 10:02:00');
        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response(['message' => 'pelan'], 429, ['Retry-After' => '120']);
        $outbox->kirim($outbox->jatuhTempo()->sole());
        $this->assertSame('2026-11-29 10:04:00', $baris->fresh()->jadwal_berikut->format('Y-m-d H:i:s'), 'Retry-After dihormati');

        Carbon::setTestNow('2026-11-29 10:05:00');
        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response($this->fixture('ingest-sebagian'));
        $outbox->kirim($outbox->jatuhTempo()->sole());
        $this->assertSame(['sebagian', 1, 1], [$baris->fresh()->status, $baris->fresh()->diterima, $baris->fresh()->ditolak]);

        $outbox->tambah('hasil-ukom', [['nip' => '2']], 'b');
        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response(['message' => 'Dataset di luar izin'], 403);
        $tolak = $outbox->kirim($outbox->jatuhTempo()->sole());
        $this->assertSame('gagal', $tolak->status);                                           // T-19: 401/403 sementara, dijadwal ulang
        $this->assertStringContainsString('403', $tolak->galat_terakhir);
        $this->assertNotNull($tolak->jadwal_berikut);

        $outbox->tambah('hasil-ukom', [['nip' => '3']], 'c');
        $this->jawab['#^/api/v1/ingest/#'] = fn () => Http::response(['status' => 'conflict', 'message' => "Konflik kunci idempoten 'c'"], 409);
        $konflik = $outbox->kirim($outbox->jatuhTempo()->where('idempotency_key', PusbinClient::ringkasKunci('c:0'))->sole());
        $this->assertSame('ditolak', $konflik->status);                                        // T-18: 409 permanen, tidak diulang
        $this->assertStringContainsString('konflik kunci idempoten', $konflik->galat_terakhir);
        $this->assertNull($konflik->jadwal_berikut);
        Carbon::setTestNow();
    }

    public function test_halaman_tersaring_kosong_tidak_membuat_kursor_macet(): void
    {
        SumberTersaring::$data = [['r' => 1, 'lewati' => true], ['r' => 2, 'lewati' => true], ['r' => 3], ['r' => 4]];
        $ds = IntegrasiDataset::create(['kode' => 'tersaring', 'kelas_sumber' => SumberTersaring::class, 'aktif' => true, 'ukuran_batch' => 2]);

        $this->assertSame(1, app(Outbox::class)->antrekan($ds));
        $this->assertSame('4', $ds->fresh()->kursor);
        $this->assertSame([['r' => 3], ['r' => 4]], IntegrasiOutbox::sole()->payload['items']);
    }

    public function test_koneksi_belum_diatur_baris_tetap_menunggu(): void
    {
        ApiConnection::query()->update(['is_active' => false]);
        $outbox = app(Outbox::class);
        $outbox->tambah('hasil-ukom', [['nip' => '1']], 'tunggu');
        $baris = $outbox->kirim($outbox->jatuhTempo()->sole());
        $this->assertSame(['menunggu', 0], [$baris->status, $baris->percobaan]);
        $this->assertStringContainsString('belum diatur', $baris->galat_terakhir);
        $this->assertCount(0, $this->permintaan);
        $this->artisan('integrasi:kirim', ['--tanpa-antre' => true])->expectsOutputToContain('tetap menunggu (koneksi belum diatur) 1')->assertSuccessful();

        $this->terimaSemua();
        ApiConnection::query()->update(['is_active' => true]);
        $this->assertSame('terkirim', $outbox->kirim($outbox->jatuhTempo()->sole())->status, 'terkirim sendiri setelah koneksi diatur');
    }

    public function test_perintah_kirim_mengikuti_jadwal_cron(): void
    {
        config(['app.schedule_timezone' => null]);       // jadwal dibaca pada app.timezone
        $this->terimaSemua();
        SumberContoh::$data = [['kode_ref' => 'R1', 'versi' => 1]];
        IntegrasiDataset::create(['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class, 'aktif' => true, 'jadwal_cron' => '0 2 * * *', 'ukuran_batch' => 500]);

        Carbon::setTestNow('2026-11-29 10:00:00');
        $this->artisan('integrasi:kirim')->assertSuccessful();
        $this->assertSame(0, IntegrasiOutbox::count(), 'belum jadwalnya');
        Carbon::setTestNow('2026-11-29 02:00:00');
        $this->artisan('integrasi:kirim')->assertSuccessful();
        $this->assertSame('terkirim', IntegrasiOutbox::sole()->status);
        Carbon::setTestNow();
    }

    public function test_sinkron_referensi_bertahap_alias_dan_peta_lokal(): void
    {
        $this->jawab['#^/api/v1/referensi$#'] = fn () => Http::response($this->fixture('referensi'));
        $this->jawab['#^/api/v1/referensi/jenjang$#'] = fn () => Http::response($this->fixture('referensi-jenjang'));
        $this->jawab['#^/api/v1/referensi/jenjang/alias$#'] = fn () => Http::response($this->fixture('referensi-jenjang-alias'));
        $kosong = fn () => Http::response(['data' => [], 'meta' => ['next_after_id' => null, 'has_more' => false, 'generated_at' => '2026-11-29T09:00:00+07:00']]);
        $this->jawab['#^/api/v1/referensi/instansi(/alias)?$#'] = $kosong;

        $ref = app(Referensi::class);
        ReferensiJenis::create(['kode' => 'jenjang', 'nama' => 'Jenjang', 'sumber' => 'bkn']);   // salinan jenis ada, butir belum
        $this->assertNull($ref->petakan('jenjang', 'Madya'), 'sebelum sinkron: dicatat menunggu');

        $this->artisan('integrasi:sinkron-referensi')->assertSuccessful();
        $ma = ReferensiItem::where('kode', 'MA')->sole();
        $this->assertSame(['Ahli Madya', true, 'keahlian'], [$ma->nama, $ma->aktif, $ma->atribut['kategori']]);
        $this->assertSame('2026-11-29T09:00:00+07:00', ReferensiJenis::kode('jenjang')->disinkron_pada->setTimezone('+07:00')->toIso8601String());
        $this->assertSame('MA', ReferensiAlias::sole()->kode);
        $this->assertSame('terpetakan', ReferensiPetaLokal::sole()->status, 'nilai lokal yang menunggu dipetakan ulang setelah sinkron');
        $this->assertSame('MA', $ref->petakan('jenjang', '  MADYA ')->kode);

        // sinkron berikutnya memakai updated_since; alias yang dicabut (aktif=false) dihapus
        $this->jawab['#^/api/v1/referensi/jenjang/alias$#'] = fn () => Http::response(['data' => [['id' => 1, 'teks_asli' => 'Madya', 'teks_normal' => 'madya', 'kode' => 'MA', 'aktif' => false]],
            'meta' => ['next_after_id' => null, 'has_more' => false, 'generated_at' => '2026-11-29T10:00:00+07:00']]);
        $this->permintaan = [];
        $this->artisan('integrasi:sinkron-referensi', ['jenis' => ['jenjang']])->assertSuccessful();
        $q = [];
        parse_str((string) parse_url($this->permintaan[1]->url(), PHP_URL_QUERY), $q);
        $this->assertSame('2026-11-29T09:00:00+07:00', Carbon::parse($q['updated_since'])->setTimezone('+07:00')->toIso8601String());
        $this->assertSame(0, ReferensiAlias::count());
    }

    public function test_sinkron_mengikuti_kursor_halaman(): void
    {
        $this->jawab['#^/api/v1/referensi$#'] = fn () => Http::response(['data' => [['kode' => 'jenjang', 'nama' => 'Jenjang', 'sumber' => 'bkn', 'versi_data' => 1]], 'meta' => ['generated_at' => '2026-11-29T09:00:00+07:00']]);
        $this->jawab['#^/api/v1/referensi/jenjang$#'] = function (HttpRequest $r) {
            $after = (int) ($r['after_id'] ?? 0);
            $butir = ['data' => [['id' => $after + 1, 'kode' => 'K'.($after + 1), 'nama' => 'Butir '.($after + 1), 'aktif' => true, 'atribut' => []]],
                'meta' => ['next_after_id' => $after < 2 ? $after + 1 : null, 'has_more' => $after < 2, 'generated_at' => '2026-11-29T09:00:00+07:00']];

            return Http::response($butir);
        };
        $this->jawab['#^/api/v1/referensi/jenjang/alias$#'] = fn () => Http::response(['data' => [], 'meta' => ['has_more' => false, 'next_after_id' => null]]);
        $this->artisan('integrasi:sinkron-referensi')->assertSuccessful();
        $this->assertSame(['K1', 'K2', 'K3'], ReferensiItem::orderBy('kode')->pluck('kode')->all());
    }

    public function test_usulan_nilai_lokal_lewat_outbox(): void
    {
        $this->terimaSemua();
        $j = ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn']);
        $ref = app(Referensi::class);
        $ref->petakan('instansi', 'Pemkab Contoh');
        $ref->petakan('instansi', 'pemkab  contoh');
        $this->assertSame(2, ReferensiPetaLokal::sole()->jumlah_kemunculan);

        $this->assertSame(1, $ref->usulkan('KEB', 'form rekomendasi'));
        $baris = IntegrasiOutbox::sole();
        $this->assertEquals(['referensi-usulan', [['jenis' => 'instansi', 'teks' => 'Pemkab Contoh', 'aplikasi' => 'KEB', 'contoh_konteks' => 'form rekomendasi']]],
            [$baris->dataset, $baris->payload['items']]);
        $this->assertSame('diusulkan', ReferensiPetaLokal::sole()->status);
        $this->artisan('integrasi:kirim', ['--tanpa-antre' => true])->assertSuccessful();
        $this->assertSame('terkirim', $baris->fresh()->status);
    }

    public function test_usulan_tetap_diantrekan_walau_sinkron_gagal_dan_bisa_dikirim_per_dataset(): void
    {
        $this->jawab['#^/api/v1/referensi$#'] = fn () => Http::response(['message' => 'Terlalu banyak permintaan'], 429, ['Retry-After' => '60']);
        $this->terimaSemua();
        ReferensiJenis::create(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn']);
        app(Referensi::class)->petakan('instansi', 'Pemkab Contoh');

        $this->artisan('integrasi:sinkron-referensi', ['--usulkan' => 'KEB'])->assertFailed();     // sinkron gagal, tetapi usulan tetap diantrekan
        $this->assertSame(['referensi-usulan', 'menunggu'], [IntegrasiOutbox::sole()->dataset, IntegrasiOutbox::sole()->status]);
        $this->assertSame('diusulkan', ReferensiPetaLokal::sole()->status);

        $this->artisan('integrasi:kirim', ['dataset' => 'referensi-usulan'])->assertSuccessful();  // tidak terdaftar di integrasi_dataset: kirim outbox-nya saja
        $this->assertSame('terkirim', IntegrasiOutbox::sole()->status);
        $this->artisan('integrasi:kirim', ['dataset' => 'tidak-ada'])->assertFailed();
    }

    public function test_pangkas_log_sesuai_pengaturan(): void
    {
        Pengaturan::simpan('integrasi.log_retensi_hari', 30, 'angka');
        $this->assertSame(30, Pengaturan::nilai('integrasi.log_retensi_hari', 90));
        ApiRequestLog::create(['direction' => 'out', 'method' => 'GET', 'path' => '/a', 'status' => 200, 'created_at' => now()->subDays(31)]);
        ApiRequestLog::create(['direction' => 'out', 'method' => 'GET', 'path' => '/b', 'status' => 200, 'created_at' => now()->subDays(29)]);
        $this->artisan('integrasi:pangkas-log')->assertSuccessful();
        $this->assertSame(['/b'], ApiRequestLog::pluck('path')->all());
    }

    public function test_konsol_dilindungi_gate_dan_tidak_membocorkan_token(): void
    {
        // KEB: rute paket sudah dimuat routes/web.php dan gate kelola-integrasi didefinisikan di AppServiceProvider (administrator)
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'password', 'role' => Role::Admin]);
        $biasa = User::create(['name' => 'Pimpinan', 'email' => 'pimpinan@test.local', 'password' => 'password', 'role' => Role::Pimpinan]);
        // KEB memakai versi aset Inertia: tanpa header versi, permintaan Inertia dijawab 409
        $inertia = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];

        $this->getJson('/integrasi')->assertUnauthorized();
        $this->actingAs($biasa)->get('/integrasi', $inertia)->assertForbidden();

        $res = $this->actingAs($admin)->get('/integrasi/lanjutan', $inertia)->assertOk();
        $this->assertSame('Integrasi/Index', $res->json('component'));
        $this->assertTrue($res->json('props.koneksi.token_terisi'));
        $this->assertStringNotContainsString('pusbin_rahasia', $res->getContent());

        $this->put('/integrasi/koneksi', ['base_url' => 'https://dsb.baru.test/api/v1', 'token' => '', 'timeout' => 10])->assertSessionHasErrors('base_url');
        $this->put('/integrasi/koneksi', ['base_url' => 'https://dsb.baru.test', 'token' => '', 'timeout' => 10, 'is_active' => true])->assertSessionHasNoErrors();
        $this->assertSame(['https://dsb.baru.test', 'pusbin_rahasia'], [ApiConnection::first()->base_url, ApiConnection::first()->token], 'token kosong = tidak diubah');

        $this->post('/integrasi/dataset', ['kode' => 'contoh', 'kelas_sumber' => 'Tidak\\Ada', 'ukuran_batch' => 500])->assertSessionHasErrors('kelas_sumber');
        $this->post('/integrasi/dataset', ['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class, 'ukuran_batch' => 500, 'jadwal_cron' => 'tiap menit'])->assertSessionHasErrors('jadwal_cron');
        $this->post('/integrasi/dataset', ['kode' => 'contoh', 'kelas_sumber' => SumberContoh::class, 'ukuran_batch' => 500, 'jadwal_cron' => '*/15 * * * *', 'aktif' => true])->assertSessionHasNoErrors()->assertRedirect();
        $ds = IntegrasiDataset::where('kode', 'contoh')->sole();
        $this->put("/integrasi/dataset/{$ds->id}", ['kelas_sumber' => SumberContoh::class, 'ukuran_batch' => 100, 'aktif' => false])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([100, false], [$ds->fresh()->ukuran_batch, $ds->fresh()->aktif]);

        $this->jawab['#^/api/v1/ping$#'] = fn () => Http::response($this->fixture('ping'));
        $this->post('/integrasi/koneksi/uji')->assertSessionHas('success');
    }
}

/** Sumber contoh: data berkursor numerik. Di aplikasi nyata, ambil dari model Anda dengan kolom updated_at/id sebagai kursor. */
/** Sumber yang menyaring baris setelah membaca satu halaman: halaman bisa kosong walau kursor maju. */
class SumberTersaring implements SumberDataset
{
    /** @var list<array<string, mixed>> */
    public static array $data = [];

    public function kode(): string
    {
        return 'tersaring';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $mulai = (int) $kursor;
        $halaman = array_slice(self::$data, $mulai, $batas);
        $items = array_values(array_filter($halaman, fn ($x) => empty($x['lewati'])));

        return new HasilSumber($items, $halaman ? (string) ($mulai + count($halaman)) : $kursor);
    }
}

class SumberContoh implements SumberDataset
{
    /** @var list<array<string, mixed>> */
    public static array $data = [];

    public function kode(): string
    {
        return 'contoh';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $mulai = (int) $kursor;
        $items = array_slice(self::$data, $mulai, $batas);

        return new HasilSumber($items, (string) ($mulai + count($items)));
    }
}

/** Sumber tiruan satu butir tanpa `versi` (seperti jadwal-ukom): kursor = waktu ubah. */
class SumberJudul implements SumberDataset
{
    /** @var array{0:string,1:string} [judul, waktu ubah] */
    public static array $keadaan = ['', '0'];

    public function kode(): string
    {
        return 'judul';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        [$judul, $waktu] = self::$keadaan;

        return $kursor === $waktu ? new HasilSumber([], $kursor) : new HasilSumber([['periode_ref' => 'P1', 'nama' => $judul]], $waktu);
    }
}
