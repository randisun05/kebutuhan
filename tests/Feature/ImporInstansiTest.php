<?php

namespace Tests\Feature;

use App\Models\Instansi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

class ImporInstansiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    public function test_memuat_instansi_dari_referensi_idempoten_dan_mengarsipkan_contoh(): void
    {
        $jenis = DB::table('referensi_jenis')->insertGetId(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'dsb', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['AAA111', 'Badan Contoh'], ['BBB222', 'Pemerintah Kab. Contoh'], ['CCC333', 'Pemerintah Provinsi Contoh']] as [$k, $n]) {
            DB::table('referensi_item')->insert(['jenis_id' => $jenis, 'kode' => $k, 'nama' => $n, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $contoh = $this->instansi('CONTOH');
        $sudah = $this->instansi('ADA');
        $sudah->update(['siasn_instansi_id' => 'aaa111']);

        $this->artisan('referensi:impor-instansi', ['--dry-run' => true])->expectsOutput('Akan dimuat: 2 instansi baru (sudah ada: 1)')->assertSuccessful();
        $this->assertSame(2, Instansi::count());

        $this->artisan('referensi:impor-instansi', ['--arsip' => ['CONTOH']])->expectsOutput('Diarsipkan: 1 instansi contoh')->assertSuccessful();
        $this->assertSame(['kabupaten', 'provinsi'], Instansi::whereIn('siasn_instansi_id', ['BBB222', 'CCC333'])->orderBy('siasn_instansi_id')->pluck('jenis')->all());
        $this->assertFalse($contoh->fresh()->is_active);
        $this->artisan('referensi:impor-instansi')->expectsOutput('Dimuat: 0 instansi baru (sudah ada: 3)')->assertSuccessful();
        $this->assertSame(4, Instansi::count());
    }
}
