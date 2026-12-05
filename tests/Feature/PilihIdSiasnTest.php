<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** G3: ID SIASN instansi dan jabatan dipilih dari referensi Dashboard, bukan diketik bebas. */
class PilihIdSiasnTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private function referensi(): void
    {
        foreach (['instansi' => [['I-1', 'Badan Contoh']], 'jabatan-fungsional' => [['J-1', 'Analis Contoh Ahli Muda']]] as $kode => $butir) {
            $id = DB::table('referensi_jenis')->insertGetId(['kode' => $kode, 'nama' => $kode, 'sumber' => 'dsb', 'created_at' => now(), 'updated_at' => now()]);
            foreach ($butir as [$k, $n]) {
                DB::table('referensi_item')->insert(['jenis_id' => $id, 'kode' => $k, 'nama' => $n, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    private function isiInstansi(string $siasn): array
    {
        return ['kode' => 'X1', 'nama' => 'Instansi X', 'jenis' => 'pusat', 'jalur_kebutuhan' => 'abk', 'siasn_instansi_id' => $siasn];
    }

    public function test_pencarian_hanya_untuk_admin_dan_mengembalikan_nama_dan_kode(): void
    {
        $this->referensi();
        $this->actingAs($this->user(Role::OperatorInstansi, $this->instansi()))->getJson('/referensi/cari?jenis=instansi&q=badan')->assertForbidden();
        $this->actingAs($this->user(Role::Admin))->getJson('/referensi/cari?jenis=instansi&q=badan')
            ->assertOk()->assertJsonPath('data.0.kode', 'I-1')->assertJsonPath('disinkron', true);
        $this->getJson('/referensi/cari?jenis=lain')->assertStatus(422);
    }

    public function test_id_bebas_ditolak_bila_referensi_sudah_disalin(): void
    {
        $this->actingAs($this->user(Role::Admin));
        // referensi belum disalin: tidak bisa diperiksa, jadi tidak diblokir
        $this->post('/instansi', $this->isiInstansi('APA-SAJA'))->assertSessionHasNoErrors();

        $this->referensi();
        $this->post('/instansi', ['kode' => 'X2'] + $this->isiInstansi('NGAWUR'))->assertSessionHasErrors('siasn_instansi_id');
        $this->post('/instansi', ['kode' => 'X3'] + $this->isiInstansi('I-1'))->assertSessionHasNoErrors();

        $jab = ['kode' => 'JB', 'nama' => 'Jab', 'jenis' => 'fungsional', 'bup' => 58];
        $this->post('/jabatan', $jab + ['siasn_jabatan_id' => 'NGAWUR'])->assertSessionHasErrors('siasn_jabatan_id');
        $this->post('/jabatan', $jab + ['siasn_jabatan_id' => 'J-1'])->assertSessionHasNoErrors();
        // jabatan non-fungsional tetap bebas
        $this->post('/jabatan', ['kode' => 'JC', 'jenis' => 'pelaksana', 'siasn_jabatan_id' => 'APA-SAJA'] + $jab)->assertSessionHasNoErrors();
    }
}
