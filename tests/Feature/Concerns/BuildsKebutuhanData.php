<?php

namespace Tests\Feature\Concerns;

use App\Enums\Role;
use App\Models\AnjabAbk;
use App\Models\Instansi;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait BuildsKebutuhanData
{
    protected function instansi(string $kode = 'INS'): Instansi
    {
        return Instansi::create(['kode' => $kode, 'nama' => 'Instansi '.$kode, 'jenis' => 'kabupaten']);
    }

    protected function unit(Instansi $instansi, string $nama, ?UnitKerja $parent = null): UnitKerja
    {
        return UnitKerja::create(['instansi_id' => $instansi->id, 'parent_id' => $parent?->id, 'nama' => $nama, 'kode' => $nama]);
    }

    protected function jabatan(string $kode, string $jenis = 'fungsional', int $bup = 58): Jabatan
    {
        return Jabatan::create(['kode' => $kode, 'nama' => 'Jabatan '.$kode, 'jenis' => $jenis, 'bup' => $bup]);
    }

    protected function abk(UnitKerja $unit, Jabatan $jabatan, int $kebutuhan, string $status = 'final'): AnjabAbk
    {
        $anjab = AnjabAbk::create([
            'instansi_id' => $unit->instansi_id, 'unit_kerja_id' => $unit->id, 'jabatan_id' => $jabatan->id,
            'tahun' => 2026, 'status' => $status,
        ]);
        // satu uraian tugas yang menghasilkan tepat $kebutuhan pegawai
        $anjab->uraianTugas()->create(['uraian_tugas' => 'Tugas', 'volume' => 75000 * $kebutuhan / 60, 'norma_waktu' => 60]);
        $anjab->recalculate();

        return $anjab;
    }

    /**
     * Existing per unit x jabatan dari agregat Dashboard (KEB tidak menyimpan pegawai): mengisi bezetting_unit_dashboard dan
     * memadankan unit KEB ke unit SIASN. Pemanggilan berulang untuk posisi yang sama menambah jumlah.
     */
    protected function eksisting(UnitKerja $unit, Jabatan $jabatan, int $jumlah = 1): void
    {
        $instansi = Instansi::findOrFail($unit->instansi_id);
        $siasnInstansi = $instansi->siasn_instansi_id ?: 'SI-'.$instansi->id;
        $instansi->update(['siasn_instansi_id' => $siasnInstansi]);
        $siasnJabatan = $jabatan->siasn_jabatan_id ?: 'SJ-'.$jabatan->id;
        $jabatan->update(['siasn_jabatan_id' => $siasnJabatan]);
        $unor = 'U-'.$unit->id;

        DB::table('padanan_unit_siasn')->updateOrInsert(
            ['instansi_siasn_id' => $siasnInstansi, 'unor_id' => $unor],
            ['unit_kerja_id' => $unit->id, 'created_at' => now(), 'updated_at' => now()],
        );
        $ada = DB::table('bezetting_unit_dashboard')->where(['instansi_siasn_id' => $siasnInstansi, 'unor_id' => $unor, 'jabatan_siasn_id' => $siasnJabatan, 'jenjang_kode' => 'X']);
        if ($ada->exists()) {
            $ada->increment('jumlah', $jumlah);

            return;
        }
        DB::table('bezetting_unit_dashboard')->insert([
            'instansi_siasn_id' => $siasnInstansi, 'unor_id' => $unor, 'unor_nama' => $unit->nama, 'jabatan_siasn_id' => $siasnJabatan,
            'jenjang_kode' => 'X', 'jumlah' => $jumlah, 'disalin_pada' => now(),
        ]);
    }

    protected function user(Role $role, ?Instansi $instansi = null): User
    {
        return User::create([
            'name' => $role->label(), 'email' => $role->value.($instansi?->id ?? '').'@test.local',
            'password' => 'password', 'role' => $role, 'instansi_id' => $instansi?->id,
        ]);
    }
}
