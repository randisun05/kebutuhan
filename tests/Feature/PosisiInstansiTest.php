<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\InstansiAlias;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\RefInstansiBkn;
use App\Models\RekomendasiJf;
use App\Models\SumberData;
use App\Services\KebutuhanFaktaService;
use App\Services\PosisiInstansiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\Feature\Concerns\BuildsRekomendasiExcel;
use Tests\TestCase;

/** Monev posisi instansi: penetapan sebagai patokan utama, rekomendasi BKN sebagai cadangan, melawan bezetting kini dari Dashboard. */
class PosisiInstansiTest extends TestCase
{
    use BuildsKebutuhanData, BuildsRekomendasiExcel, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['analis' => 'KEL-A', 'asesor' => 'KEL-S'] as $kode => $kel) {
            JfJabatanPokok::where('kode', $kode)->update(['kel_jabatan_siasn_id' => $kel]);
        }
        foreach (['pertama' => 'PT', 'muda' => 'MU', 'madya' => 'MA'] as $kode => $baku) {
            JfJenjang::where('kode', $kode)->update(['jenjang_kode' => $baku]);
        }
    }

    /** @param  array<string, array<string, int>>  $angka  [kode sumber => [kode jenjang => nilai]] */
    private function rekom(InstansiAlias $alias, string $jabatan, array $angka = [], array $lebih = []): RekomendasiJf
    {
        $r = RekomendasiJf::create(['alias_id' => $alias->id, 'jabatan_pokok_id' => JfJabatanPokok::where('kode', $jabatan)->value('id')] + $lebih);
        foreach ($angka as $sumber => $per) {
            foreach ($per as $jenjang => $nilai) {
                app(KebutuhanFaktaService::class)->simpan($r, SumberData::where('kode', $sumber)->value('id'), JfJenjang::where('kode', $jenjang)->value('id'), $nilai, null, '2026-01-10');
            }
        }

        return $r;
    }

    private function alias(string $nama, ?string $siasn): InstansiAlias
    {
        return InstansiAlias::create(['nama' => $nama, 'nama_normal' => InstansiAlias::normalisasi($nama), 'instansi_siasn_id' => $siasn]);
    }

    private function bezetting(string $siasn, string $jenjang, ?int $n, string $kel = 'KEL-A', string $nama = 'Dari Dashboard'): void
    {
        DB::table('bezetting_dashboard')->insert(['instansi_siasn_id' => $siasn, 'instansi_nama' => $nama, 'kel_jabatan_siasn_id' => $kel, 'jenjang_kode' => $jenjang, 'jumlah' => $n, 'disamarkan' => $n === null, 'disalin_pada' => now()]);
    }

    private function posisi(string $kunci): array
    {
        return app(PosisiInstansiService::class)->semua($this->pembinaBkn()->id)->firstWhere('kunci', $kunci);
    }

    public function test_penetapan_menjadi_patokan_dan_kelebihan_tidak_menutup_kekurangan(): void
    {
        $this->rekom($this->alias('Kab. A', 'A'), 'analis', ['rekom_bkn' => ['pertama' => 20, 'muda' => 5], 'penetapan_menpan' => ['pertama' => 10, 'muda' => 4]], ['status_menpan' => 'ditetapkan']);
        $this->bezetting('a', 'PT', 6);       // kode Dashboard huruf kecil tetap cocok
        $this->bezetting('A', 'PT', 1);       // PPPK
        $this->bezetting('A', 'MU', 6);

        $i = $this->posisi('a');
        $this->assertSame(['ditetapkan', 'kurang', 14, 13, 3, 2, 11, 78.6, false],
            [$i['tahap'], $i['keisian'], $i['patokan'], $i['bezetting'], $i['kurang'], $i['lebih'], $i['terisi'], $i['persen'], $i['cadangan']]);
    }

    public function test_rekomendasi_bkn_dipakai_bila_belum_ditetapkan_termasuk_penetapan_nol_dari_excel(): void
    {
        $a = $this->alias('Kota B', 'B');
        $this->rekom($a, 'analis', ['rekom_bkn' => ['pertama' => 12], 'penetapan_menpan' => ['pertama' => 0]]);
        $this->bezetting('B', 'PT', 12);
        $i = $this->posisi('b');
        $this->assertSame(['menunggu', 'terpenuhi', 12, true], [$i['tahap'], $i['keisian'], $i['patokan'], $i['cadangan']]);

        // jabatan lain sudah ditetapkan: sebagian; masing-masing memakai patokannya sendiri
        $this->rekom($a, 'asesor', ['rekom_bkn' => ['muda' => 9], 'penetapan_menpan' => ['muda' => 3]], ['status_menpan' => 'ditetapkan']);
        $i = $this->posisi('b');
        $this->assertSame(['sebagian', 15, 3], [$i['tahap'], $i['patokan'], $i['kurang']]); // tidak ada baris asesor di Dashboard = 0

        // ditetapkan nol memang berarti nol; ditetapkan lewat surat tanpa angka memakai rekomendasi
        $this->rekom($this->alias('Kota N', 'N'), 'analis', ['rekom_bkn' => ['pertama' => 5], 'penetapan_menpan' => ['pertama' => 0]], ['status_menpan' => 'ditetapkan']);
        $this->rekom($this->alias('Kota S', 'S'), 'analis', ['rekom_bkn' => ['pertama' => 5]], ['status_menpan' => 'ditetapkan']);
        $this->assertSame(0, $this->posisi('n')['patokan']);
        $s = $this->posisi('s');
        $this->assertSame(['ditetapkan', 5, true], [$s['tahap'], $s['patokan'], $s['cadangan']]);
    }

    public function test_tanpa_rekomendasi_tanpa_data_dashboard_dan_angka_disamarkan(): void
    {
        $this->bezetting('C', 'PT', 7, nama: 'Prov. C');                                                       // hanya ada di Dashboard
        $this->rekom($this->alias('Kab. D', 'D'), 'analis', ['rekom_bkn' => ['pertama' => 10], 'bezetting_rekom' => ['pertama' => 4]]);  // tidak ada di Dashboard
        $this->rekom($this->alias('Tidak Dikenal', null), 'analis', ['rekom_bkn' => ['pertama' => 3]]);        // belum dipetakan, tanpa bezetting
        $this->rekom($this->alias('Kab. E', 'E'), 'analis', ['rekom_bkn' => ['pertama' => 10, 'muda' => 2]]);
        $this->bezetting('E', 'PT', 8);
        $this->bezetting('E', 'MU', null);

        $c = $this->posisi('c');
        $this->assertSame(['Prov. C', 'belum', 'tanpa_patokan', null, 7, null], [$c['nama'], $c['tahap'], $c['keisian'], $c['patokan'], $c['bezetting'], $c['persen']]);
        $d = $this->posisi('d');
        $this->assertSame(['foto', 4, 6], [$d['asal'], $d['bezetting'], $d['kurang']]);
        $x = app(PosisiInstansiService::class)->semua($this->pembinaBkn()->id)->firstWhere('nama', 'Tidak Dikenal');
        $this->assertSame([false, 'tanpa_bezetting', null, 0], [$x['dipetakan'], $x['keisian'], $x['persen'], $x['kurang']]);
        $e = $this->posisi('e');
        $this->assertSame(['kurang', 2, 2, true], [$e['keisian'], $e['kurang'], $e['belum_pasti'], $e['minimal']]); // yang disamarkan tidak dihitung pasti kurang

        $r = app(PosisiInstansiService::class)->ringkasan(app(PosisiInstansiService::class)->semua($this->pembinaBkn()->id));
        $this->assertSame([4, 2, 8, 1, 3], [$r['instansi'], $r['foto'], $r['kurang'], $r['tahap']['belum'], $r['tahap']['menunggu']]);
        $this->assertSame(54.5, $r['persen']); // (4 + 8) / (10 + 12); instansi tanpa bezetting tidak menurunkan persentase
    }

    public function test_riwayat_bulanan_dari_versi_salinan(): void
    {
        $this->travelTo('2026-06-15');
        $a = $this->alias('Kab. A', 'A');
        $r = $this->rekom($a, 'analis', ['rekom_bkn' => ['pertama' => 10]]);
        $sumber = SumberData::where('kode', 'bezetting_dashboard')->value('id');
        $pt = JfJenjang::where('kode', 'pertama')->value('id');
        app(KebutuhanFaktaService::class)->simpan($r, $sumber, $pt, 4, null, '2026-03-20');
        app(KebutuhanFaktaService::class)->simpan($r, $sumber, $pt, 6, null, '2026-05-02');

        $h = app(PosisiInstansiService::class)->riwayat($this->pembinaBkn()->id, 'a');
        $this->assertCount(12, $h['label']);
        $this->assertSame([null, 4, 4, 6, 6], array_slice($h['nilai'], -5)); // Feb sampai Jun
        $this->assertNull(app(PosisiInstansiService::class)->riwayat($this->pembinaBkn()->id, 'lain'));
    }

    public function test_halaman_penyaring_unduh_dan_pembatasan_akses(): void
    {
        $instansi = $this->instansi('LOK');
        $ref = RefInstansiBkn::create(['siasn_id' => 'RL', 'nama' => 'Instansi Lokal', 'instansi_id' => $instansi->id]);
        $alias = InstansiAlias::create(['nama' => 'Instansi Lokal', 'nama_normal' => 'instansi lokal', 'ref_instansi_id' => $ref->id]);
        $this->rekom($alias, 'analis', ['rekom_bkn' => ['pertama' => 5]]);
        $this->rekom($this->alias('Kab. A', 'A'), 'analis', ['penetapan_menpan' => ['pertama' => 9]], ['status_menpan' => 'ditetapkan']);
        $this->bezetting('RL', 'PT', 1);
        $this->bezetting('A', 'PT', 9);

        $this->actingAs($this->user(Role::Admin))->get('/posisi-instansi')->assertOk()
            ->assertInertia(fn ($p) => $p->where('datas.total', 2)->where('datas.data.0.kunci', 'rl')->where('datas.data.0.kurang', 4)->missing('datas.data.0.jabatan'));
        $this->get('/posisi-instansi?tahap=ditetapkan')->assertInertia(fn ($p) => $p->where('datas.total', 1)->where('datas.data.0.kunci', 'a')->where('ringkasan.instansi', 2));
        $this->get('/posisi-instansi?keisian=kurang&q=lokal')->assertInertia(fn ($p) => $p->where('datas.total', 1));
        $this->get('/posisi-instansi?jabatan='.urlencode(JfJabatanPokok::where('kode', 'asesor')->value('nama')))->assertInertia(fn ($p) => $p->where('datas.total', 0));
        $this->get('/posisi-instansi/RL')->assertOk()->assertInertia(fn ($p) => $p->where('data.nama', 'Instansi Lokal')->has('data.jabatan', 1)->where('riwayat', null));
        $this->get('/posisi-instansi/tidak-ada')->assertNotFound();
        $this->get('/posisi-instansi/unduh?tahap=ditetapkan')->assertOk()->assertDownload();

        // operator instansi: hanya instansinya
        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))->get('/posisi-instansi')->assertInertia(fn ($p) => $p->where('datas.total', 1)->where('ringkasan.instansi', 1));
        $this->get('/posisi-instansi/rl')->assertOk();
        $this->get('/posisi-instansi/a')->assertForbidden();

        // pembina lain tidak melihat data BKN, walau meminta pembina BKN
        $this->actingAs($this->penggunaPembina($this->pembinaKedua('lan')))->get('/posisi-instansi?pembina_id='.$this->pembinaBkn()->id)->assertOk()->assertInertia(fn ($p) => $p->where('datas.total', 0));
        $this->get('/posisi-instansi/a')->assertNotFound();
    }

    public function test_urutan_patokan_dapat_diubah_dari_master_dan_kartu_monitoring_ikut_patokan_yang_sama(): void
    {
        $instansi = $this->instansi('A');
        $instansi->update(['siasn_instansi_id' => 'A']);
        $this->rekom($this->alias('Kab. A', 'A'), 'analis', ['rekom_bkn' => ['pertama' => 20], 'penetapan_menpan' => ['pertama' => 10]]);
        $this->bezetting('A', 'PT', 10);
        $this->actingAs($this->user(Role::Admin))->get("/monitoring/instansi/{$instansi->id}")->assertInertia(fn ($p) => $p->where('bandingJf.baris.0.kebutuhan', 10)->where('bandingJf.ringkas.kurang', 0));

        $s = SumberData::where('kode', 'penetapan_menpan')->firstOrFail();
        $this->put("/jf-master/sumber/{$s->id}", $s->only('pembina_id', 'kode', 'nama', 'jenis', 'tingkat', 'sifat', 'adapter') + ['is_active' => true, 'urutan_patokan' => null])->assertSessionHasNoErrors();
        $this->assertSame(20, $this->posisi('a')['patokan']);
    }
}
