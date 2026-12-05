<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\InstansiAlias;
use App\Models\InstansiPembina;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\RefInstansiBkn;
use App\Models\User;
use App\Services\Referensi\TautanReferensiService;
use Database\Seeders\BknStarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-02: master lokal ditautkan ke kode referensi baku Dashboard (salinan referensi_*). */
class TautanReferensiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= $this->user(Role::Admin);
    }

    /** Salinan referensi seperti hasil sinkron dari Dashboard. */
    private function salinan(string $jenis, array $items, array $alias = []): int
    {
        $id = DB::table('referensi_jenis')->insertGetId(['kode' => $jenis, 'nama' => $jenis, 'sumber' => 'bkn', 'versi_data' => 1, 'created_at' => now(), 'updated_at' => now()]);
        foreach ($items as $kode => $i) {
            DB::table('referensi_item')->insert(['jenis_id' => $id, 'kode' => $kode, 'nama' => $i[0], 'aktif' => $i[1] ?? true, 'diganti_oleh_kode' => $i[2] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($alias as $teks => $kode) {
            DB::table('referensi_alias')->insert(['jenis_id' => $id, 'teks_normal' => TautanReferensiService::normal($teks), 'kode' => $kode, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $id;
    }

    public function test_master_bawaan_bkn_tertaut_ke_kode_baku(): void
    {
        $this->seed(BknStarterSeeder::class);

        $this->assertSame('142ed0958cfd4a5780f5fd3c8ed26698', JfJabatanPokok::where('kode', 'analis')->value('kel_jabatan_siasn_id'));
        $this->assertSame('F90AEE80541D671BE050640AF208265E', JfJabatanPokok::where('kode', 'asesor')->value('kel_jabatan_siasn_id'));
        $this->assertSame(4, JfJabatanPokok::whereNotNull('kel_jabatan_siasn_id')->count());
        $this->assertSame(7, JfJenjang::whereNotNull('jenjang_kode')->count());
        $this->assertSame('MA', JfJenjang::where('kode', 'madya')->value('jenjang_kode'));
        $this->assertSame('bkn', InstansiPembina::where('kode', 'bkn')->value('kode_baku'));
        $this->assertSame('rekom_bkn', DB::table('sumber_data')->where('kode', 'rekom_bkn')->value('sumber_kebutuhan_kode'));
        $this->assertNull(DB::table('sumber_data')->where('kode', 'pegawai_simonkeb')->value('sumber_kebutuhan_kode'));
    }

    public function test_alias_instansi_mewarisi_instansi_siasn_id_dari_referensi_bkn(): void
    {
        $ref = RefInstansiBkn::create(['siasn_id' => 'A5EB03E23B00F6A0E040640A040252AD', 'nama' => 'Kementerian Contoh']);
        $lain = RefInstansiBkn::create(['siasn_id' => 'B5EB03E23B00F6A0E040640A040252AD', 'nama' => 'Kementerian Lain']);
        $a = InstansiAlias::create(['nama' => 'Kemen Contoh', 'nama_normal' => 'kemen contoh', 'ref_instansi_id' => $ref->id]);
        $this->assertSame($ref->siasn_id, $a->instansi_siasn_id);

        $a->update(['ref_instansi_id' => $lain->id]);
        $this->assertSame($lain->siasn_id, $a->fresh()->instansi_siasn_id);
        $a->update(['ref_instansi_id' => null]);
        $this->assertNull($a->fresh()->instansi_siasn_id);
    }

    public function test_alias_berkode_baku_dipetakan_ke_referensi_bkn_dengan_siasn_id_sama(): void
    {
        $this->salinan('instansi', ['A5EB03E23CB0F6A0E040640A040252AD' => ['Pemerintah Kab. Kep. Mentawai'], 'kode-sementara-dsb' => ['Badan Intelijen Negara']]);
        $ref = RefInstansiBkn::create(['siasn_id' => 'A5EB03E23CB0F6A0E040640A040252AD', 'nama' => 'Pemerintah Kab. Kep. Mentawai']);
        // nama di Excel berbeda dengan tabref; kode baku sudah terisi dari Dashboard, tetapi belum dipetakan ke ref_instansi_bkn
        $mentawai = DB::table('instansi_alias')->insertGetId(['nama' => 'Pemerintah Kab. Kepulauan Mentawai', 'nama_normal' => 'pemerintah kabupaten kepulauan mentawai',
            'instansi_siasn_id' => 'A5EB03E23CB0F6A0E040640A040252AD', 'created_at' => now(), 'updated_at' => now()]);
        $bin = DB::table('instansi_alias')->insertGetId(['nama' => 'Badan Intelijen Negara', 'nama_normal' => 'badan intelijen negara',
            'instansi_siasn_id' => 'kode-sementara-dsb', 'created_at' => now(), 'updated_at' => now()]);

        $hasil = app(TautanReferensiService::class)->tautkan();

        $this->assertSame(1, $hasil['alias_ref_bkn']);
        $this->assertSame($ref->id, InstansiAlias::find($mentawai)->ref_instansi_id);
        $this->assertSame('A5EB03E23CB0F6A0E040640A040252AD', InstansiAlias::find($mentawai)->instansi_siasn_id);
        // kode sementara Dashboard tidak ada di referensi BKN: tetap belum dipetakan
        $this->assertNull(InstansiAlias::find($bin)->ref_instansi_id);
        $this->assertSame('kode-sementara-dsb', InstansiAlias::find($bin)->instansi_siasn_id);
    }

    public function test_tautkan_mencocokkan_nama_dan_alias_lalu_mengantrekan_yang_tak_cocok(): void
    {
        $jenisInstansi = $this->salinan('instansi', [
            'A5EB03E23B00F6A0E040640A040252AD' => ['Kementerian Contoh'],
            'C5EB03E23B00F6A0E040640A040252AD' => ['Pemerintah Kab. Gunung Kidul'],
        ], ['Pemkab  Gunungkidul' => 'C5EB03E23B00F6A0E040640A040252AD']);
        foreach (['KEMENTERIAN CONTOH', 'Pemkab Gunungkidul', 'Instansi Antah'] as $nama) {
            InstansiAlias::create(['nama' => $nama, 'nama_normal' => InstansiAlias::normalisasi($nama)]);
        }

        $hasil = app(TautanReferensiService::class)->tautkan();

        $this->assertSame(2, $hasil['instansi_alias']);
        $this->assertSame('A5EB03E23B00F6A0E040640A040252AD', InstansiAlias::where('nama', 'KEMENTERIAN CONTOH')->value('instansi_siasn_id'));
        $this->assertSame('C5EB03E23B00F6A0E040640A040252AD', InstansiAlias::where('nama', 'Pemkab Gunungkidul')->value('instansi_siasn_id'));
        $antre = DB::table('referensi_peta_lokal')->where('jenis_id', $jenisInstansi)->get();
        $this->assertSame(['instansi antah'], $antre->pluck('nilai_normal')->all());
        $this->assertSame('menunggu', $antre->first()->status);

        // setelah alias disetujui Dashboard dan disinkron, antrean menjadi terpetakan
        $kode = 'A5EB03E23B00F6A0E040640A040252AD';
        DB::table('referensi_alias')->insert(['jenis_id' => $jenisInstansi, 'teks_normal' => 'instansi antah', 'kode' => $kode, 'created_at' => now(), 'updated_at' => now()]);
        app(TautanReferensiService::class)->tautkan();
        $this->assertSame('terpetakan', DB::table('referensi_peta_lokal')->value('status'));
        $this->assertSame($kode, InstansiAlias::where('nama', 'Instansi Antah')->value('instansi_siasn_id'));
    }

    public function test_status_tautan_dan_validasi_kode_terhadap_salinan_referensi(): void
    {
        $svc = app(TautanReferensiService::class);
        $this->assertSame('belum_diverifikasi', $svc->status('PT', 'jenjang')['status']);
        $this->assertSame('belum', $svc->status(null, 'jenjang')['status']);

        $this->salinan('jenjang', ['PT' => ['Ahli Pertama'], 'MU' => ['Ahli Muda'], 'XX' => ['Lama', false, 'MU']]);
        $this->assertSame('tertaut', $svc->status('pt', 'jenjang')['status']);
        $this->assertSame('tidak_dikenal', $svc->status('ZZ', 'jenjang')['status']);
        $this->assertSame(['nonaktif', 'MU'], [$svc->status('XX', 'jenjang')['status'], $svc->status('XX', 'jenjang')['diganti_oleh']]);

        $j = JfJenjang::create(['kode' => 'uji', 'nama' => 'Uji', 'rumpun' => 'keahlian', 'urutan' => 9, 'is_active' => true]);
        $form = ['kode' => 'uji', 'nama' => 'Uji', 'rumpun' => 'keahlian', 'is_active' => true];
        $this->actingAs($this->admin())->put("/jf-master/jenjang/{$j->id}", $form + ['jenjang_kode' => 'ZZ'])->assertSessionHasErrors('jenjang_kode');
        $this->actingAs($this->admin())->put("/jf-master/jenjang/{$j->id}", $form + ['jenjang_kode' => 'pt'])->assertSessionHasErrors('jenjang_kode');

        $this->actingAs($this->admin())->get('/jf-master')->assertOk()
            ->assertInertia(fn ($p) => $p->has('referensi.jenjang', 3 - 1)->where('jenjang', fn ($rows) => collect($rows)->every(fn ($r) => isset($r['tautan']['status']))));
    }

    public function test_ringkasan_tampil_di_menu_integrasi_dan_perintah_tautkan(): void
    {
        $this->seed(BknStarterSeeder::class);
        $this->salinan('kel-jabatan', [
            '142ed0958cfd4a5780f5fd3c8ed26698' => ['Analis SDM Aparatur'], '1a79c527359a4bf3b894db627e10ee8c' => ['Pranata SDM Aparatur'],
            'F90AEE80541D671BE050640AF208265E' => ['Asesor SDM Aparatur'], '3319b2843be543bd85628f440a4a48de' => ['Auditor Manajemen ASN'],
        ]);

        $r = app(TautanReferensiService::class)->ringkasan();
        $this->assertSame([4, 4, 4, true], [$r['jabatan_pokok']['total'], $r['jabatan_pokok']['terisi'], $r['jabatan_pokok']['terverifikasi'], $r['jabatan_pokok']['disinkron']]);
        $this->assertFalse($r['jenjang']['disinkron']);

        $this->artisan('referensi:tautkan --uji')->expectsOutputToContain('kel-jabatan')->assertSuccessful();
        $this->actingAs($this->admin())->get('/integrasi/lanjutan')->assertOk()
            ->assertInertia(fn ($p) => $p->where('tautan.jabatan_pokok.terverifikasi', 4));
        $this->actingAs($this->admin())->post('/integrasi/referensi/tautkan')->assertSessionHas('success');
    }
}
