<?php

namespace Tests\Feature;

use App\Models\Instansi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

class IsiIdInstansiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    public function test_hanya_mengisi_yang_cocok_pasti_dan_idempoten(): void
    {
        $jenis = DB::table('referensi_jenis')->insertGetId(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'dsb', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['ID-1', 'Pemerintah Kab. Contoh'], ['ID-2', 'Badan Ganda'], ['ID-3', 'Badan Ganda'], ['ID-LAMA', 'Badan Pengaturan Badan Usaha Milik Negara']] as [$kode, $nama]) {
            DB::table('referensi_item')->insert(['jenis_id' => $jenis, 'kode' => $kode, 'nama' => $nama, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $buat = fn (string $kode, string $nama) => tap($this->instansi($kode))->update(['nama' => $nama]);
        $pasti = $buat('A', 'Pemerintah  Kabupaten Contoh');
        $ganda = $buat('B', 'Badan Ganda');
        $bumn = $buat('C', 'Badan Pengaturan Badan Usaha Milik Negara');
        $asing = $buat('D', 'Instansi Antah');

        $this->artisan('referensi:isi-id-instansi', ['--dry-run' => true])->expectsOutput('Akan diisi: 1')->assertSuccessful();
        $this->assertNull($pasti->fresh()->siasn_instansi_id);

        $this->artisan('referensi:isi-id-instansi')->expectsOutput('Terisi: 1')->expectsOutput('Ragu (periksa manual): 2')->expectsOutput('Tidak ketemu: 1')->assertSuccessful();
        $this->assertSame('ID-1', $pasti->fresh()->siasn_instansi_id);
        foreach ([$ganda, $bumn, $asing] as $i) {
            $this->assertNull(Instansi::find($i->id)->siasn_instansi_id);
        }
        $this->artisan('referensi:isi-id-instansi')->expectsOutput('Terisi: 0')->assertSuccessful();
    }
}
