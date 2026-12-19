<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Jabatan;
use App\Services\Dashboard\StatusIntegrasiService;
use App\Services\MonitoringService;
use App\Services\Referensi\TautanJabatanSiasnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-M3: satu jabatan KEB per jenjang SIASN; tautan hanya bila pasti, posisi tanpa tautan = belum ada data (bukan 0). */
class TautanJabatanSiasnTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private function referensi(array $butir): void
    {
        $jenis = DB::table('referensi_jenis')->insertGetId(['kode' => 'jabatan-fungsional', 'nama' => 'Jabatan fungsional', 'sumber' => 'bkn', 'created_at' => now(), 'updated_at' => now()]);
        foreach ($butir as [$kode, $nama, $aktif]) {
            DB::table('referensi_item')->insert(['jenis_id' => $jenis, 'kode' => $kode, 'nama' => $nama, 'aktif' => $aktif, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function jab(string $kode, string $nama): Jabatan
    {
        return Jabatan::create(['kode' => $kode, 'nama' => $nama, 'jenis' => 'fungsional', 'bup' => 58]);
    }

    public function test_hanya_nama_yang_pasti_ditautkan_dan_dapat_diulang(): void
    {
        $this->referensi([
            ['ID-MUDA', 'Analis SDM Aparatur Ahli Muda', true],
            ['ID-GANDA-1', 'Arsiparis Terampil', true],
            ['ID-GANDA-2', 'Arsiparis  Terampil', true],
            ['ID-LAMA', 'Perencana Ahli Pertama', false],
        ]);
        $pasti = $this->jab('A', 'Analis SDM Aparatur - Ahli Muda');
        $ganda = $this->jab('B', 'Arsiparis Terampil');
        $nonaktif = $this->jab('C', 'Perencana Ahli Pertama');
        $tak = $this->jab('D', 'Jabatan Tak Dikenal');

        $svc = app(TautanJabatanSiasnService::class);
        $u = $svc->usulan();
        $this->assertCount(1, $u['pasti']);
        $this->assertCount(1, $u['ganda']);
        $this->assertCount(2, $u['tidak_ada']);

        $this->assertSame(1, $svc->tautkan());
        $this->assertSame('ID-MUDA', $pasti->fresh()->siasn_jabatan_id);
        $this->assertNull($ganda->fresh()->siasn_jabatan_id, 'ganda tidak ditebak');
        $this->assertNull($nonaktif->fresh()->siasn_jabatan_id, 'butir referensi nonaktif tidak dipakai');
        $this->assertNull($tak->fresh()->siasn_jabatan_id);

        $this->assertSame(0, $svc->tautkan(), 'dapat diulang tanpa mengubah yang sudah bertaut');
        $this->assertSame(3, $svc->belumBertaut());
    }

    public function test_satu_id_siasn_tidak_dipakai_dua_jabatan(): void
    {
        $this->referensi([['ID-X', 'Analis Ahli Muda', true]]);
        $this->jab('A', 'Analis Ahli Muda')->update(['siasn_jabatan_id' => 'ID-X']);
        $kembar = $this->jab('B', 'Analis Ahli Muda');

        $this->assertSame(0, app(TautanJabatanSiasnService::class)->tautkan());
        $this->assertNull($kembar->fresh()->siasn_jabatan_id);
    }

    public function test_unit_dipadankan_tetapi_jabatan_belum_bertaut_belum_ada_data_bukan_nol(): void
    {
        $ins = $this->instansi();
        $unit = $this->unit($ins, 'U');
        $bertaut = $this->jabatan('J1');
        $lepas = $this->jabatan('J2');
        $this->abk($unit, $bertaut, 3);
        $this->abk($unit, $lepas, 4);
        $this->eksisting($unit, $bertaut, 1);
        $lepas->update(['siasn_jabatan_id' => null]);

        $monitoring = app(MonitoringService::class);
        $s = $monitoring->summary(['instansi_id' => $ins->id]);
        $this->assertSame(1, $s['belum_ada_data_posisi']);
        $this->assertSame(3, $s['kebutuhan'], 'posisi tanpa tautan tidak ikut kebutuhan yang dibandingkan');
        $this->assertSame(2, $s['kurang']);
        $this->assertSame(0, $s['jabatan_kosong'], 'tanpa tautan bukan "kosong"');

        $pos = $monitoring->positions(['instansi_id' => $ins->id])->keyBy('jabatan_id');
        $this->assertSame('belum_ada_data', $pos[$lepas->id]['status']);
        $this->assertSame('kurang', $pos[$bertaut->id]['status']);
    }

    public function test_status_integrasi_menyebut_jabatan_yang_belum_bertaut(): void
    {
        $this->referensi([['ID-1', 'Jabatan Satu', true]]);
        $this->jab('A', 'Jabatan Dua');

        $teks = implode(' | ', array_column(app(StatusIntegrasiService::class)->ringkas()['tindakan'], 'teks'));
        $this->assertStringContainsString('1 jabatan fungsional belum bertaut ke jabatan SIASN', $teks);
    }

    public function test_perintah_uji_tidak_mengubah_data_dan_perintah_tautkan_mengubah(): void
    {
        $this->referensi([['ID-1', 'Jabatan Satu', true]]);
        $j = $this->jab('A', 'Jabatan Satu');

        $this->artisan('referensi:tautkan-jabatan --uji')->assertSuccessful();
        $this->assertNull($j->fresh()->siasn_jabatan_id);

        $this->artisan('referensi:tautkan-jabatan')->expectsOutputToContain('1 jabatan ditautkan')->assertSuccessful();
        $this->assertSame('ID-1', $j->fresh()->siasn_jabatan_id);
    }

    public function test_form_jabatan_menolak_id_siasn_yang_dipakai_jabatan_lain(): void
    {
        $this->referensi([['ID-X', 'Analis Ahli Muda', true], ['ID-Y', 'Analis Ahli Madya', true]]);
        $admin = $this->user(Role::Admin);
        $a = $this->jab('A', 'Analis Ahli Muda');
        $a->update(['siasn_jabatan_id' => 'ID-X']);
        $b = $this->jab('B', 'Analis Ahli Madya');
        $badan = ['kode' => 'B', 'nama' => 'Analis Ahli Madya', 'jenis' => 'fungsional', 'bup' => 58, 'is_active' => true];

        // ubah: ID milik jabatan lain ditolak, pesan menyebut pemakainya (huruf besar/kecil tidak membedakan)
        $this->actingAs($admin)->put("/jabatan/{$b->id}", $badan + ['siasn_jabatan_id' => 'id-x'])->assertSessionHasErrors('siasn_jabatan_id');
        $this->assertStringContainsString('Analis Ahli Muda (A)', session('errors')->first('siasn_jabatan_id'));
        $this->assertNull($b->fresh()->siasn_jabatan_id);

        // tambah baru dengan ID yang sama juga ditolak
        $this->post('/jabatan', ['kode' => 'C', 'nama' => 'Lain', 'jenis' => 'fungsional', 'bup' => 58, 'siasn_jabatan_id' => 'ID-X'])->assertSessionHasErrors('siasn_jabatan_id');

        // ID lain boleh; menyimpan ulang dengan ID miliknya sendiri tidak bentrok; kosong boleh banyak
        $this->put("/jabatan/{$b->id}", $badan + ['siasn_jabatan_id' => 'ID-Y'])->assertSessionHasNoErrors();
        $this->put("/jabatan/{$b->id}", $badan + ['siasn_jabatan_id' => 'ID-Y'])->assertSessionHasNoErrors();
        $this->put("/jabatan/{$a->id}", ['kode' => 'A', 'nama' => 'Analis Ahli Muda', 'jenis' => 'fungsional', 'bup' => 58, 'is_active' => true, 'siasn_jabatan_id' => null])->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->siasn_jabatan_id);
        $this->post('/jabatan', ['kode' => 'D', 'nama' => 'D', 'jenis' => 'pelaksana', 'bup' => 58])->assertSessionHasNoErrors();
        $this->post('/jabatan', ['kode' => 'E', 'nama' => 'E', 'jenis' => 'pelaksana', 'bup' => 58])->assertSessionHasNoErrors();
    }
}
