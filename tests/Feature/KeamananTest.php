<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\UnitKerja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    public function test_halaman_login_lupa_password_dan_akun(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->actingAs($this->user(Role::Admin))->get('/akun')->assertOk();
    }

    public function test_login_manual_dapat_dimatikan(): void
    {
        $admin = $this->user(Role::Admin);
        config(['simonkeb.login_manual' => false]);

        $this->get('/login')->assertOk()->assertInertia(fn ($p) => $p->where('loginManual', false));
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        config(['simonkeb.login_manual' => true]);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_peran_wajib_2fa_diarahkan_ke_halaman_akun(): void
    {
        config(['simonkeb.wajib_2fa' => ['admin']]);
        $admin = $this->user(Role::Admin);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/akun');
        $this->get('/akun')->assertOk();

        $admin->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();
        $this->get('/dashboard')->assertOk();

        // peran lain tidak terdampak
        $this->actingAs($this->user(Role::Pimpinan))->get('/dashboard')->assertOk();
    }

    public function test_login_dengan_2fa_meminta_kode(): void
    {
        $admin = $this->user(Role::Admin);
        $admin->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()])->save();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_log_audit_mencatat_perubahan_dan_hanya_untuk_admin(): void
    {
        $instansi = $this->instansi();
        $unit = $this->unit($instansi, 'U');
        $operator = $this->user(Role::OperatorInstansi, $instansi);

        $this->actingAs($operator)->put("/unit-kerja/{$unit->id}", [
            'instansi_id' => $instansi->id, 'nama' => 'Nama Baru', 'kode' => 'U', 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $this->get('/audit')->assertForbidden();
        $this->actingAs($this->user(Role::Admin))->get('/audit?q=Nama%20Baru')->assertOk()
            ->assertInertia(fn ($page) => $page->where('datas.data.0.causer', $operator->name));
    }

    public function test_impor_unit_kerja_membentuk_hierarki(): void
    {
        $instansi = $this->instansi();
        $csv = "kode,nama,kode_induk,eselon,nama_jabatan_pimpinan,siasn_unor_id\n"
            ."B,Bagian Organisasi,A,III,Kabag Organisasi,\n"
            ."A,Sekretariat Daerah,,II,Sekda,U-1\n";
        $file = UploadedFile::fake()->createWithContent('unit.csv', $csv);

        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))
            ->post('/unit-kerja/import', ['instansi_id' => $instansi->id, 'file' => $file])->assertRedirect();

        $b = UnitKerja::where('kode', 'B')->firstOrFail();
        $this->assertSame(UnitKerja::where('kode', 'A')->value('id'), $b->parent_id);
        $this->assertSame('U-1', UnitKerja::where('kode', 'A')->value('siasn_unor_id'));
    }
}
