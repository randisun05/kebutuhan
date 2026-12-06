<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instansi;
use App\Models\InstansiAlias;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\Peringatan;
use App\Models\RekomendasiJf;
use App\Services\PeringatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Perbandingan tingkat instansi: kebutuhan rekomendasi vs bezetting agregat Dashboard (sel kecil, instansi tanpa data). */
class BandingInstansiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private JfJabatanPokok $pokok;

    private JfJenjang $mu;

    private JfJenjang $ma;

    private function siapkan(string $siasn = 'INS-1'): Instansi
    {
        $this->pokok = JfJabatanPokok::where('kode', 'analis')->firstOrFail();
        $this->pokok->update(['kel_jabatan_siasn_id' => 'KEL-A']);
        [$this->mu, $this->ma] = [JfJenjang::whereNotNull('jenjang_kode')->orderBy('urutan')->get()[0], JfJenjang::whereNotNull('jenjang_kode')->orderBy('urutan')->get()[1]];
        $instansi = Instansi::create(['kode' => 'K', 'nama' => 'Instansi Contoh', 'jenis' => 'pusat', 'siasn_instansi_id' => $siasn]);
        $alias = InstansiAlias::create(['nama' => 'Instansi Contoh', 'nama_normal' => 'instansi contoh', 'instansi_siasn_id' => strtolower($siasn)]);
        $this->rekom = RekomendasiJf::create(['alias_id' => $alias->id, 'jabatan_pokok_id' => $this->pokok->id]);

        return $instansi;
    }

    private RekomendasiJf $rekom;

    private $admin = null;

    private function kebutuhan(JfJenjang $j, int $nilai): void
    {
        $sumber = DB::table('sumber_data')->where('jenis', 'kebutuhan')->where('adapter', 'fakta')->orderBy('urutan')->value('id');
        DB::table('kebutuhan_fakta')->insert(['rekomendasi_jf_id' => $this->rekom->id, 'jenjang_id' => $j->id, 'sumber_id' => $sumber, 'nilai' => $nilai, 'is_terbaru' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function bezetting(string $siasn, JfJenjang $j, ?int $jumlah): void
    {
        DB::table('bezetting_dashboard')->insert(['instansi_siasn_id' => $siasn, 'kel_jabatan_siasn_id' => 'KEL-A', 'jenjang_kode' => $j->jenjang_kode, 'jumlah' => $jumlah, 'disamarkan' => $jumlah === null, 'disalin_pada' => now()]);
    }

    private function banding(Instansi $i)
    {
        return $this->actingAs($this->admin ??= $this->user(Role::Admin))->get("/monitoring/instansi/{$i->id}");
    }

    public function test_status_kurang_pasti_cukup_dan_sel_kecil_belum_pasti(): void
    {
        $i = $this->siapkan();
        $this->kebutuhan($this->mu, 10);
        $this->kebutuhan($this->ma, 4);
        $this->bezetting('INS-1', $this->mu, 6);      // pasti kurang 4
        $this->bezetting('INS-1', $this->ma, null);   // disamarkan: bukan nol, belum pasti

        $this->banding($i)->assertOk()->assertInertia(fn ($p) => $p
            ->where('bandingJf.status', 'ok')->where('bandingJf.ringkas.kurang', 1)->where('bandingJf.ringkas.belum_pasti', 1)->where('bandingJf.ringkas.kekurangan', 4)
            ->where('bandingJf.baris.0.status', 'kurang')->where('bandingJf.baris.0.selisih', -4)
            ->where('bandingJf.baris.1.status', 'belum_pasti')->where('bandingJf.baris.1.bezetting', 0)->where('bandingJf.baris.1.minimal', true)->where('bandingJf.baris.1.selisih', null));
    }

    public function test_sel_disamarkan_dengan_angka_diketahui_memenuhi_kebutuhan_menjadi_cukup(): void
    {
        $i = $this->siapkan();
        $this->kebutuhan($this->mu, 5);
        $this->bezetting('INS-1', $this->mu, 5);
        $this->bezetting('INS-1', $this->mu, null);

        $this->banding($i)->assertInertia(fn ($p) => $p->where('bandingJf.baris.0.status', 'cukup')->where('bandingJf.baris.0.minimal', true)->where('bandingJf.baris.0.selisih', null));
    }

    public function test_instansi_tanpa_data_dashboard_belum_ada_data_bukan_nol(): void
    {
        $i = $this->siapkan();
        $this->kebutuhan($this->mu, 10);
        $this->bezetting('INS-LAIN', $this->mu, 3);   // salinan ada, tetapi bukan untuk instansi ini

        $this->banding($i)->assertInertia(fn ($p) => $p->where('bandingJf.status', 'belum_ada_data')->where('bandingJf.baris', [])->where('bandingJf.ringkas.kurang', 0));
        $tanpaId = Instansi::create(['kode' => 'T', 'nama' => 'Tanpa ID', 'jenis' => 'pusat']);
        $this->banding($tanpaId)->assertInertia(fn ($p) => $p->where('bandingJf.status', 'tanpa_id'));
    }

    public function test_tanpa_salinan_kartu_tidak_tampil_dan_peringatan_hanya_untuk_kekurangan_pasti(): void
    {
        $i = $this->siapkan();
        $this->kebutuhan($this->ma, 4);
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get("/monitoring/instansi/{$i->id}")->assertInertia(fn ($p) => $p->where('bandingJf', null));

        $this->bezetting('INS-1', $this->ma, null);   // hanya belum pasti
        app(PeringatanService::class)->deteksi(false);
        $this->assertSame(0, Peringatan::where('kode', 'jf_kurang_dashboard')->count());

        $this->kebutuhan($this->mu, 10);
        $this->bezetting('INS-1', $this->mu, 6);      // kurang pasti
        app(PeringatanService::class)->deteksi(false);
        $p = Peringatan::where('kode', 'jf_kurang_dashboard')->firstOrFail();
        $this->assertSame($i->id, (int) $p->instansi_id);
        $this->actingAs($admin)->get('/dashboard')->assertInertia(fn ($pg) => $pg->where('bandingJf.kurang', 1)->where('bandingJf.instansi', 1));
    }
}
