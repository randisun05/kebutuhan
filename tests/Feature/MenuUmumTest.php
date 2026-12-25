<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Peringatan;
use App\Services\PanduanService;
use App\Services\PeringatanService;
use App\Support\MenuUmum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Menu semua pegawai disembunyikan secara bawaan tanpa menghapus data, menutup rute, atau mengubah hak akses. */
class MenuUmumTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['simonkeb.menu_umum' => false]); // bawaan produksi; phpunit.xml menyalakannya untuk tes modul lama
    }

    public function test_bawaan_tersembunyi_dan_administrator_dapat_menampilkannya(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/posisi-instansi');
        $this->get('/posisi-instansi')->assertInertia(fn ($p) => $p->where('menuUmum', false));
        $this->get('/usulan')->assertOk(); // hanya disembunyikan, tautan lama tetap berfungsi

        $this->post('/pengaturan/menu-umum', ['tampil' => true])->assertRedirect('/posisi-instansi')->assertSessionHas('success');
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->where('menuUmum', true));
        $this->post('/pengaturan/menu-umum', ['tampil' => false]);
        $this->get('/dashboard')->assertRedirect('/posisi-instansi');

        $this->actingAs($this->user(Role::Pimpinan))->post('/pengaturan/menu-umum', ['tampil' => true])->assertForbidden();
        $this->assertFalse(MenuUmum::tampil());
    }

    public function test_menu_jf_tidak_ikut_tersembunyi_dan_panduan_menyesuaikan(): void
    {
        $svc = app(PanduanService::class);
        $umum = collect($svc->menuSidebar())->where('umum', true)->pluck('href');
        $this->assertTrue($umum->contains('/usulan') && $umum->contains('/anjab'));
        $this->assertSame([], $umum->intersect(['/posisi-instansi', '/rekomendasi-jf', '/perbandingan-jf', '/pegawai-jf', '/peringatan', '/jf-master', '/instansi', '/integrasi', '/users'])->all());

        $slug = $svc->daftarTampil()->pluck('slug');
        $this->assertSame([], $slug->intersect(['00-tutorial', '06-abk', '08-usulan', '09-penetapan'])->all());
        $this->assertTrue($slug->contains('12-posisi-instansi') && $slug->contains('01-mulai'));

        $this->actingAs($this->user(Role::Admin))->get('/panduan/06-abk')->assertOk()->assertInertia(fn ($p) => $p->where('sesudah', null));
        MenuUmum::atur(true);
        $this->assertTrue($svc->daftarTampil()->pluck('slug')->contains('00-tutorial'));
    }

    public function test_peringatan_semua_pegawai_tidak_dibuat_ditampilkan_atau_ditutup_selama_tersembunyi(): void
    {
        $instansi = $this->instansi();
        $unit = $this->unit($instansi, 'Bagian A');
        $this->abk($unit, $jabatan = $this->jabatan('J-1'), 10);
        $this->eksisting($unit, $jabatan, 1);
        MenuUmum::atur(true);
        app(PeringatanService::class)->deteksi(false);
        $this->assertGreaterThan(0, $jumlah = Peringatan::where('status', 'aktif')->count());

        MenuUmum::atur(false);
        $this->assertSame(0, app(PeringatanService::class)->deteksi(false)['aktif']);
        $this->assertSame($jumlah, Peringatan::where('status', 'aktif')->count()); // tindak lanjutnya tidak hilang
        $this->actingAs($this->user(Role::Admin))->get('/peringatan')->assertInertia(fn ($p) => $p->has('datas.data', 0)->has('aturan', 1)->where('peringatan', 0));
    }
}
