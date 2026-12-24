<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Integrasi\Sumber\KebutuhanJf;
use App\Integrasi\Sumber\RekomendasiJf as SumberRekomendasi;
use App\Models\ApiConnection;
use App\Models\InstansiAlias;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\KebutuhanFakta;
use App\Models\RekomendasiJf;
use App\Models\RekomendasiJfSurat;
use App\Models\SumberData;
use App\Services\KebutuhanFaktaService;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\Paket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-04: kiriman rekomendasi-jf dan kebutuhan-jf ke Dashboard (payload kontrak A6.1, outbox, rekonsiliasi). */
class KirimKeDashboardTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const INSTANSI = 'A5EB03E23B00F6A0E040640A040252AD';

    private const ANALIS = '142ed0958cfd4a5780f5fd3c8ed26698';

    private function rekom(string $namaAlias, ?string $siasn = self::INSTANSI, array $ubah = []): RekomendasiJf
    {
        $alias = InstansiAlias::create(['nama' => $namaAlias, 'nama_normal' => InstansiAlias::normalisasi($namaAlias), 'instansi_siasn_id' => $siasn]);

        return RekomendasiJf::create($ubah + ['alias_id' => $alias->id, 'jabatan_pokok_id' => JfJabatanPokok::where('kode', 'analis')->value('id'), 'status_rekom' => 'Sudah direkomendasikan']);
    }

    private function fakta(RekomendasiJf $r, string $sumber, string $jenjang, ?int $nilai, ?string $tanggal = '2026-10-01'): void
    {
        $s = SumberData::where('kode', $sumber)->firstOrFail();
        $j = JfJenjang::where('kode', $jenjang)->firstOrFail();
        if ($nilai === null) {
            KebutuhanFakta::where(['rekomendasi_jf_id' => $r->id, 'sumber_id' => $s->id, 'jenjang_id' => $j->id])->update(['is_terbaru' => false]);
            KebutuhanFakta::create(['rekomendasi_jf_id' => $r->id, 'sumber_id' => $s->id, 'jenjang_id' => $j->id, 'nilai' => null, 'tanggal_data' => $tanggal, 'is_terbaru' => true]);

            return;
        }
        app(KebutuhanFaktaService::class)->simpan($r, $s->id, $j->id, $nilai, null, $tanggal);
    }

    public function test_master_dan_dataset_siap_kirim_setelah_migrasi(): void
    {
        $this->assertTrue(SumberData::where('kode', 'rekom_bkn')->value('kirim_ke_dashboard'));
        $this->assertFalse(SumberData::where('kode', 'bezetting_dashboard')->value('kirim_ke_dashboard'));
        $ds = IntegrasiDataset::whereIn('kode', ['kebutuhan-jf', 'rekomendasi-jf'])->get();
        $this->assertCount(2, $ds);
        $this->assertFalse($ds->contains('aktif', true), 'dataset baru nonaktif sampai diaktifkan administrator');
        $this->assertSame(KebutuhanJf::class, $ds->firstWhere('kode', 'kebutuhan-jf')->kelas_sumber);
    }

    public function test_kebutuhan_jf_menggabungkan_alias_berkode_sama_dan_melewati_yang_tak_boleh_dikirim(): void
    {
        $a = $this->rekom('Kementerian Contoh');
        $b = $this->rekom('Kemen Contoh', strtolower(self::INSTANSI));   // alias lain, instansi sama
        $tanpaKode = $this->rekom('Instansi Belum Ditautkan', null);
        $this->fakta($a, 'rekom_bkn', 'muda', 4);
        $this->fakta($b, 'rekom_bkn', 'muda', 3, null);
        $this->fakta($a, 'penetapan_menpan', 'madya', 2);
        $this->fakta($tanpaKode, 'rekom_bkn', 'muda', 9);
        $this->fakta($a, 'bezetting_dashboard', 'muda', 50);                        // berasal dari Dashboard: tidak dikirim balik

        $h = app(KebutuhanJf::class)->ambilPerubahan(null, 500);

        $this->assertCount(2, $h->items);
        $muda = collect($h->items)->firstWhere('jenjang_kode', 'MU');
        $this->assertSame([self::ANALIS, 'rekom_bkn', 7], [$muda['kel_jabatan_siasn_id'], $muda['sumber_kebutuhan_kode'], $muda['nilai']]);
        $this->assertSame(max('2026-10-01', now()->toDateString()), $muda['tanggal_data'], 'tanggal kosong memakai tanggal pembuatan; diambil yang terbaru');
        $this->assertSame(['penetapan_menpan', 2, '2026-10-01'], [collect($h->items)->firstWhere('jenjang_kode', 'MA')['sumber_kebutuhan_kode'], collect($h->items)->firstWhere('jenjang_kode', 'MA')['nilai'], collect($h->items)->firstWhere('jenjang_kode', 'MA')['tanggal_data']]);

        // tidak ada perubahan: kosong; nilai berubah: terkirim lagi dengan versi lebih besar; dicabut semua: null
        $this->assertSame([], app(KebutuhanJf::class)->ambilPerubahan($h->kursor, 500)->items);
        $this->travel(1)->minutes();   // versi berdetik; pengiriman berjalan tiap menit
        $this->fakta($a, 'rekom_bkn', 'muda', 10);
        $h2 = app(KebutuhanJf::class)->ambilPerubahan($h->kursor, 500);
        $this->assertSame(13, $h2->items[0]['nilai']);
        $this->assertGreaterThan($muda['versi'], $h2->items[0]['versi']);
        $this->fakta($a, 'rekom_bkn', 'muda', null);
        $this->fakta($b, 'rekom_bkn', 'muda', null);
        $h3 = app(KebutuhanJf::class)->ambilPerubahan($h2->kursor, 500);
        $this->assertNull($h3->items[0]['nilai']);
    }

    /** KEB-M7: alias dilepas → nilai gabungan turun, versi HARUS naik (bila tidak, DSB mengabaikannya) dan kursor diulang. */
    public function test_alias_dilepas_menaikkan_versi_dan_mengulang_kursor(): void
    {
        Carbon::setTestNow('2026-11-01 08:00:00');
        $a = $this->rekom('Kementerian Contoh');
        $b = $this->rekom('Kemen Contoh');
        $this->fakta($a, 'rekom_bkn', 'muda', 7);
        $this->fakta($b, 'rekom_bkn', 'muda', 5);
        $h = app(KebutuhanJf::class)->ambilPerubahan(null, 500);
        $this->assertSame(12, $h->items[0]['nilai']);
        IntegrasiDataset::where('kode', 'kebutuhan-jf')->update(['kursor' => $h->kursor]);

        Carbon::setTestNow('2026-11-02 08:00:00');
        $b->alias->update(['instansi_siasn_id' => null]);

        $this->assertNull(IntegrasiDataset::where('kode', 'kebutuhan-jf')->value('kursor'));
        $h2 = app(KebutuhanJf::class)->ambilPerubahan(null, 500);
        $this->assertSame(7, $h2->items[0]['nilai']);
        $this->assertGreaterThan($h->items[0]['versi'], $h2->items[0]['versi']);
        $this->assertLessThanOrEqual(4294967295, $h2->items[0]['versi'], 'kolom versi DSB unsignedInteger');
        Carbon::setTestNow();
    }

    /** KEB-M9: kode instansi yang tidak dipakai alias mana pun lagi: angkanya dicabut dan rekomendasinya dihapus di DSB. */
    public function test_instansi_tanpa_alias_ditarik_dari_dashboard(): void
    {
        Carbon::setTestNow('2026-11-01 08:00:00');
        $a = $this->rekom('Kementerian Contoh');
        $b = $this->rekom('Kemen Contoh', strtolower(self::INSTANSI));
        $this->fakta($a, 'rekom_bkn', 'muda', 7);
        $this->fakta($b, 'rekom_bkn', 'madya', 5);
        $antre = function () {
            foreach (IntegrasiDataset::whereIn('kode', ['kebutuhan-jf', 'rekomendasi-jf'])->get() as $ds) {
                app(Outbox::class)->antrekan($ds);
            }
        };
        $tarikan = fn () => IntegrasiOutbox::orderBy('id')->get()->flatMap(fn ($o) => collect($o->payload['items'])->map(fn ($i) => $i + ['_ds' => $o->dataset]))
            ->filter(fn ($i) => ! empty($i['dihapus']) || (array_key_exists('nilai', $i) && $i['nilai'] === null))->values();

        $a->alias->update(['instansi_siasn_id' => null]);
        $this->assertSame(0, IntegrasiOutbox::count(), 'belum pernah dikirim: tidak ada yang ditarik');
        $a->alias->update(['instansi_siasn_id' => self::INSTANSI]);
        $antre();

        // satu alias pergi: hanya angka yang tidak disediakan alias lain yang dicabut
        Carbon::setTestNow('2026-11-02 08:00:00');
        $a->alias->update(['instansi_siasn_id' => null]);
        $this->assertSame([['kebutuhan-jf', 'MU', now()->getTimestamp()]], $tarikan()->map(fn ($i) => [$i['_ds'], $i['jenjang_kode'], $i['versi']])->all());
        $antre();

        // alias terakhir pergi: sisanya dicabut, rekomendasinya dihapus
        Carbon::setTestNow('2026-11-03 08:00:00');
        $b->alias->update(['instansi_siasn_id' => null]);
        $this->assertSame([['kebutuhan-jf', 'MA'], ['rekomendasi-jf', null]], $tarikan()->slice(1)->map(fn ($i) => [$i['_ds'], $i['jenjang_kode'] ?? null])->values()->all());
        $this->assertSame(['bkn', true], [$tarikan()->last()['instansi_pembina_kode'], $tarikan()->last()['dihapus']]);

        // ditautkan lagi: versi lebih baru daripada penarikannya
        Carbon::setTestNow('2026-11-04 08:00:00');
        $b->alias->update(['instansi_siasn_id' => self::INSTANSI]);
        $this->assertCount(3, $tarikan());
        $h = app(KebutuhanJf::class)->ambilPerubahan(null, 500);
        $this->assertSame([5, now()->getTimestamp()], [$h->items[0]['nilai'], $h->items[0]['versi']]);
        Carbon::setTestNow();
    }

    /** KEB-M7: dua alias satu instansi = satu item (yang terakhir diubah), bukan dua item berversi sama yang salah satunya ditolak DSB. */
    public function test_rekomendasi_dua_alias_satu_instansi_dikirim_sekali(): void
    {
        Carbon::setTestNow('2026-11-01 08:00:00');
        $this->rekom('Kementerian Contoh', self::INSTANSI, ['status_rekom' => 'Lama']);
        $this->rekom('Kemen Contoh', strtolower(self::INSTANSI), ['status_rekom' => 'Baru']);

        $h = app(SumberRekomendasi::class)->ambilPerubahan(null, 500);

        $this->assertSame(['Baru'], array_column($h->items, 'status_rekom'));
        $this->assertSame([], app(SumberRekomendasi::class)->ambilPerubahan($h->kursor, 500)->items);
        Carbon::setTestNow();
    }

    public function test_kebutuhan_jf_kursor_maju_walau_satu_halaman_berisi_kunci_berulang(): void
    {
        $a = $this->rekom('Kementerian Contoh');
        foreach (['pertama', 'muda', 'madya', 'utama'] as $i => $j) {
            $this->fakta($a, 'rekom_bkn', $j, $i + 1);
        }
        $sumber = app(KebutuhanJf::class);
        $kursor = null;
        $semua = [];
        do {
            $h = $sumber->ambilPerubahan($kursor, 3);
            $semua = array_merge($semua, $h->items);
            $maju = $h->kursor !== $kursor;
            $kursor = $h->kursor;
        } while ($h->items !== [] && $maju);
        $this->assertSame(['PT', 'MU', 'MA', 'UT'], array_column($semua, 'jenjang_kode'));
    }

    public function test_rekomendasi_jf_membawa_surat_dan_perubahan_surat_ikut_terkirim(): void
    {
        Carbon::setTestNow('2026-11-01 08:00:00');
        $r = $this->rekom('Kementerian Contoh', self::INSTANSI, ['jenis_rekom' => 'Baru', 'status_menpan' => 'Ditetapkan']);
        $this->rekom('Instansi Belum Ditautkan', null);
        $this->rekom('Tanpa Status', 'B0000000000000000000000000000000', ['status_rekom' => null]);
        $r->surats()->create(['jenis' => 'rekomendasi', 'urutan' => 1, 'nomor' => 'B-1/2026', 'tanggal' => '2026-09-01']);

        $h = app(SumberRekomendasi::class)->ambilPerubahan(null, 500);

        $this->assertCount(1, $h->items);
        $this->assertSame([
            'instansi_siasn_id' => self::INSTANSI, 'kel_jabatan_siasn_id' => self::ANALIS, 'instansi_pembina_kode' => 'bkn',
            'status_rekom' => 'Sudah direkomendasikan', 'jenis_rekom' => 'Baru', 'status_menpan' => 'Ditetapkan',
            'surat' => [['jenis' => 'rekomendasi', 'nomor' => 'B-1/2026', 'tanggal' => '2026-09-01']], 'versi' => Carbon::parse('2026-11-01 08:00:00')->getTimestamp(),
        ], $h->items[0]);
        $this->assertSame([], app(SumberRekomendasi::class)->ambilPerubahan($h->kursor, 500)->items);

        Carbon::setTestNow('2026-11-02 09:00:00');
        RekomendasiJfSurat::create(['rekomendasi_jf_id' => $r->id, 'jenis' => 'penetapan_menpan', 'urutan' => 1, 'nomor' => 'M-9/2026', 'tanggal' => null]);
        $h2 = app(SumberRekomendasi::class)->ambilPerubahan($h->kursor, 500);
        $this->assertCount(1, $h2->items);
        $this->assertCount(2, $h2->items[0]['surat']);
        $this->assertGreaterThan($h->items[0]['versi'], $h2->items[0]['versi']);
        Carbon::setTestNow();
    }

    public function test_outbox_mengirim_ke_dashboard_dan_rekonsiliasi(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        IntegrasiDataset::where('kode', 'kebutuhan-jf')->update(['aktif' => true]);
        $this->fakta($this->rekom('Kementerian Contoh'), 'rekom_bkn', 'muda', 4);
        $terkirim = [];
        Http::fake(function (HttpRequest $r) use (&$terkirim) {
            if (str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/status')) {
                return Http::response(['dataset' => 'kebutuhan-jf', 'kiriman_total' => 1, 'item_diterima_total' => 1, 'item_ditolak_total' => 0]);
            }
            $terkirim[] = [parse_url($r->url(), PHP_URL_PATH), $r['items'], $r->header('Idempotency-Key')[0] ?? null];

            return Http::response(['status' => 'ok', 'received' => count($r['items']), 'accepted' => count($r['items']), 'rejected' => 0, 'errors' => []]);
        });

        $this->artisan('integrasi:kirim kebutuhan-jf')->assertSuccessful();

        $this->assertCount(1, $terkirim);
        $this->assertSame('/api/v1/ingest/kebutuhan-jf', $terkirim[0][0]);
        $this->assertSame(4, $terkirim[0][1][0]['nilai']);
        $this->assertNotEmpty($terkirim[0][2]);
        $this->assertSame('terkirim', IntegrasiOutbox::sole()->status);

        $this->artisan('integrasi:rekonsiliasi kebutuhan-jf')->expectsOutputToContain('cocok')->assertSuccessful();
        $this->assertTrue(Paket::rekonsiliasiTerakhir()['cocok']);
        IntegrasiOutbox::query()->update(['diterima' => 3]);
        $this->artisan('integrasi:rekonsiliasi kebutuhan-jf')->assertFailed();
        $this->assertStringContainsString('menurut Dashboard 1', IntegrasiDataset::where('kode', 'kebutuhan-jf')->value('terakhir_galat'));
    }

    public function test_tanda_kirim_hanya_untuk_sumber_impor_berkode(): void
    {
        $admin = $this->user(Role::Admin);
        $dash = SumberData::where('kode', 'bezetting_dashboard')->firstOrFail();
        $form = fn ($s, $ubah) => $ubah + $s->only(['kode', 'nama', 'jenis', 'tingkat', 'sifat', 'adapter', 'urutan', 'keterangan', 'sumber_kebutuhan_kode']) + ['is_active' => true];

        $this->actingAs($admin)->put("/jf-master/sumber/{$dash->id}", $form($dash, ['kirim_ke_dashboard' => true]))->assertSessionHasErrors('kirim_ke_dashboard');
        $baru = SumberData::create(['pembina_id' => $dash->pembina_id, 'kode' => 'abk_lain', 'nama' => 'ABK lain', 'jenis' => 'kebutuhan', 'tingkat' => 'instansi', 'sifat' => 'foto', 'adapter' => 'fakta']);
        $this->actingAs($admin)->put("/jf-master/sumber/{$baru->id}", $form($baru, ['kirim_ke_dashboard' => true]))->assertSessionHasErrors('sumber_kebutuhan_kode');
        $this->actingAs($admin)->put("/jf-master/sumber/{$baru->id}", $form($baru, ['kirim_ke_dashboard' => true, 'sumber_kebutuhan_kode' => 'abk']))->assertSessionHasNoErrors();
        $this->assertTrue($baru->fresh()->kirim_ke_dashboard);
    }
}
