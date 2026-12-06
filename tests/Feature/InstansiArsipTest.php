<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Services\MonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Instansi yang dinonaktifkan (arsip, mis. data contoh) tidak ikut agregat dan daftar, tetapi datanya tetap ada. */
class InstansiArsipTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    public function test_instansi_nonaktif_tidak_ikut_agregat_namun_data_tetap_ada(): void
    {
        $aktif = $this->instansi('AKTIF');
        $arsip = $this->instansi('ARSIP');
        $jabatan = $this->jabatan('J1');
        foreach ([[$aktif, 2, 1], [$arsip, 5, 4]] as [$i, $kebutuhan, $pegawai]) {
            $unit = $this->unit($i, 'Unit '.$i->kode);
            $this->abk($unit, $jabatan, $kebutuhan);
            $this->eksisting($unit, $jabatan, $pegawai);
        }
        $monitoring = app(MonitoringService::class);
        $this->assertSame([7, 5], [$monitoring->summary([])['kebutuhan'], $monitoring->summary([])['existing']]);

        $arsip->update(['is_active' => false]);

        $s = $monitoring->summary([]);
        $this->assertSame([2, 1], [$s['kebutuhan'], $s['existing']]);
        $this->assertSame(['AKTIF'], $monitoring->byInstansi([])->pluck('kode')->all());
        $this->assertTrue(DB::table('bezetting_unit_dashboard')->exists(), 'data arsip tidak dihapus');

        $this->actingAs($this->user(Role::Admin))->get('/dashboard')->assertOk()
            ->assertInertia(fn ($p) => $p->where('summary.kebutuhan', 2)->where('summary.existing', 1));
    }
}
