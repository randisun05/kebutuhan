<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Instansi;
use App\Models\PadananUnitSiasn;
use App\Models\UnitKerja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Padanan unit SIASN -> unit kerja KEB: kunci instansi_siasn_id + unor_id, usulan nama tidak otomatis, audit, isolasi instansi. */
class PadananUnitTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private Instansi $ins;

    private Instansi $lain;

    private UnitKerja $biro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ins = Instansi::create(['kode' => 'A', 'nama' => 'Instansi A', 'jenis' => 'kementerian', 'siasn_instansi_id' => 'INS-A']);
        $this->lain = Instansi::create(['kode' => 'B', 'nama' => 'Instansi B', 'jenis' => 'kementerian', 'siasn_instansi_id' => 'INS-B']);
        $this->biro = UnitKerja::create(['instansi_id' => $this->ins->id, 'kode' => 'U1', 'nama' => 'Biro Kepegawaian', 'eselon' => 'II']);
        foreach ([['INS-A', 'U-1', 'Biro Kepegawaian', 5], ['INS-A', 'U-2', 'Biro Lain Sekali', 2], ['INS-B', 'U-9', 'Bagian X', 1]] as [$i, $u, $n, $j]) {
            DB::table('bezetting_unit_dashboard')->insert(['instansi_siasn_id' => $i, 'unor_id' => $u, 'unor_nama' => $n, 'jabatan_siasn_id' => 'J1', 'jenjang_kode' => 'AM', 'jumlah' => $j, 'disalin_pada' => now()]);
        }
    }

    public function test_daftar_menampilkan_belum_dipadankan_dan_usulan_nama_tidak_otomatis(): void
    {
        $this->actingAs($this->user(Role::Admin))->get('/padanan-unit?instansi_id='.$this->ins->id)->assertOk()->assertInertia(fn ($p) => $p
            ->where('ringkas.unit_dashboard', 2)->where('ringkas.belum_dipadankan', 2)->where('ringkas.jumlah_belum', 7)
            ->where('unorList.0.unor_id', 'U-1')->where('unorList.0.unit_kerja_id', null)->where('unorList.0.usulan', $this->biro->id)
            ->where('unorList.1.usulan', null));
        $this->assertSame(0, PadananUnitSiasn::count(), 'usulan tidak otomatis disimpan');
    }

    public function test_simpan_lepas_dan_audit(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->put('/padanan-unit', ['instansi_id' => $this->ins->id, 'unor_id' => 'U-1', 'unit_kerja_id' => $this->biro->id])->assertSessionHasNoErrors();
        $this->assertSame($this->biro->id, PadananUnitSiasn::where('unor_id', 'U-1')->value('unit_kerja_id'));
        $this->assertTrue(Activity::where('log_name', 'padanan-unit')->exists());

        $this->actingAs($admin)->put('/padanan-unit', ['instansi_id' => $this->ins->id, 'unor_id' => 'U-1', 'unit_kerja_id' => null])->assertSessionHasNoErrors();
        $this->assertSame(0, PadananUnitSiasn::count());
    }

    public function test_menolak_unit_instansi_lain_dan_unor_tak_dikenal_dan_operator_dibatasi(): void
    {
        $asing = UnitKerja::create(['instansi_id' => $this->lain->id, 'kode' => 'X', 'nama' => 'Asing', 'eselon' => 'II']);
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->put('/padanan-unit', ['instansi_id' => $this->ins->id, 'unor_id' => 'U-1', 'unit_kerja_id' => $asing->id])->assertStatus(422);
        $this->actingAs($admin)->put('/padanan-unit', ['instansi_id' => $this->ins->id, 'unor_id' => 'U-9', 'unit_kerja_id' => $this->biro->id])->assertStatus(422);

        $op = $this->user(Role::OperatorInstansi, $this->ins);
        $this->actingAs($op)->put('/padanan-unit', ['instansi_id' => $this->lain->id, 'unor_id' => 'U-9', 'unit_kerja_id' => $asing->id])->assertForbidden();
        $this->actingAs($op)->get('/padanan-unit?instansi_id='.$this->lain->id)->assertOk()->assertInertia(fn ($p) => $p->where('instansi.id', $this->ins->id));
    }
}
