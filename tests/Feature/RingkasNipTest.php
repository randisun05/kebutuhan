<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Imports\PegawaiImport;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\Pegawai;
use App\Services\Dashboard\RingkasNipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** KEB-V2-G3: isian otomatis formulir pegawai dari NIP lewat Dashboard (data tiruan). */
class RingkasNipTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const NIP = '199001012020011001';

    protected function setUp(): void
    {
        parent::setUp();
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
    }

    private function jawab(string $instansiSiasn = 'ID-A', string $jabatanSiasn = 'JAB-1', int $status = 200): void
    {
        Http::fake(['dsb.test/*' => Http::response($status === 200 ? ['data' => [
            'nama' => 'Pegawai Tiruan', 'instansi' => 'Instansi Tiruan', 'instansi_siasn_id' => $instansiSiasn,
            'jabatan' => ['nama' => 'Analis Tiruan', 'jenjang' => 'Ahli Muda'], 'jabatan_siasn_id' => $jabatanSiasn,
        ]] : ['message' => 'x'], $status)]);
    }

    public function test_ditemukan_dicocokkan_lewat_kode_tanpa_menyimpan_apa_pun(): void
    {
        $instansi = $this->instansi();
        $instansi->update(['siasn_instansi_id' => 'ID-A']);
        $jabatan = $this->jabatan('J1');
        $jabatan->update(['siasn_jabatan_id' => 'JAB-1']);
        $this->jawab();

        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])
            ->assertOk()->assertJsonPath('status', 'ditemukan')->assertJsonPath('data.nama', 'Pegawai Tiruan')
            ->assertJsonPath('data.instansi_id', $instansi->id)->assertJsonPath('data.jabatan_id', $jabatan->id)
            ->assertDontSee('pusbin_rahasia');

        $this->assertSame(0, Pegawai::count());
        $this->assertStringNotContainsString(self::NIP, ApiRequestLog::all()->toJson());
    }

    public function test_tanpa_padanan_kode_tidak_membuat_master(): void
    {
        $this->jabatan('J1'); // nama sama pun tidak dicocokkan tanpa kode
        $this->jawab('ID-LAIN', 'JAB-LAIN');

        $this->actingAs($this->user(Role::Admin))->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])
            ->assertOk()->assertJsonPath('data.instansi_id', null)->assertJsonPath('data.jabatan_id', null);
        $this->assertDatabaseCount('jabatans', 1);
        $this->assertDatabaseCount('instansis', 0);
    }

    public function test_operator_tidak_melihat_data_instansi_lain_dan_peran_lain_ditolak(): void
    {
        $a = $this->instansi('A');
        $a->update(['siasn_instansi_id' => 'ID-A']);
        $this->jawab('ID-B');

        $this->actingAs($this->user(Role::OperatorInstansi, $a))->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])
            ->assertOk()->assertJsonPath('status', 'di_luar_instansi')->assertJsonMissingPath('data')->assertDontSee('Pegawai Tiruan');
        $this->actingAs($this->user(Role::VerifikatorBkn))->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])->assertForbidden();
    }

    public function test_nip_tidak_ditemukan_disimpan_manual_dengan_tanda_verifikasi(): void
    {
        $instansi = $this->instansi();
        $unit = $this->unit($instansi, 'Unit');
        $jabatan = $this->jabatan('J1');
        $this->jawab(status: 404);
        $this->actingAs($this->user(Role::Admin));

        $this->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])->assertJsonPath('status', 'tidak_ditemukan');
        $this->post('/pegawai', ['instansi_id' => $instansi->id, 'unit_kerja_id' => $unit->id, 'jabatan_id' => $jabatan->id,
            'nip' => self::NIP, 'nama' => 'Diketik Manual', 'status_kepegawaian' => 'pns'])->assertSessionHasNoErrors();

        $this->assertTrue(Pegawai::firstWhere('nip', self::NIP)->perlu_verifikasi);
    }

    public function test_gangguan_dan_izin_belum_ada_tidak_menandai(): void
    {
        $this->actingAs($this->user(Role::Admin));
        foreach ([403 => 'belum_aktif', 503 => 'gangguan', 429 => 'batas'] as $kode => $status) {
            Http::swap(new Factory);
            $this->jawab(status: $kode);
            $this->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])->assertJsonPath('status', $status);
        }
        $this->assertNull(RingkasNipService::tanda(self::NIP));
    }

    public function test_data_pegawai_jf_dikunci_mengikuti_dashboard(): void
    {
        $instansi = $this->instansi();
        $instansi->update(['siasn_instansi_id' => 'ID-A']);
        $unit = $this->unit($instansi, 'Unit');
        $jabatan = $this->jabatan('J1');
        $jabatan->update(['siasn_jabatan_id' => 'JAB-1']);
        $lain = $this->jabatan('J2');
        $this->jawab();
        $this->actingAs($this->user(Role::Admin));
        $isi = ['instansi_id' => $instansi->id, 'unit_kerja_id' => $unit->id, 'jabatan_id' => $jabatan->id,
            'nip' => self::NIP, 'nama' => 'Pegawai Tiruan', 'status_kepegawaian' => 'pns'];

        $this->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP]);
        $this->post('/pegawai', ['nama' => 'Diubah'] + $isi)->assertSessionHasErrors('nama');
        $this->post('/pegawai', $isi)->assertSessionHasNoErrors();
        $p = Pegawai::firstWhere('nip', self::NIP);
        $this->assertSame('nama,instansi_id,jabatan_id', $p->kunci_dashboard);

        // tetap terkunci tanpa pencarian baru; kolom lain bebas diubah
        session()->flush();
        $this->put('/pegawai/'.$p->id, ['jabatan_id' => $lain->id] + $isi)->assertSessionHasErrors('jabatan_id');
        $this->put('/pegawai/'.$p->id, ['golongan' => 'III/b'] + $isi)->assertSessionHasNoErrors();
        $this->put('/pegawai/'.$p->id, ['nip' => '199001012020011002'] + $isi)->assertSessionHasErrors('nip');
    }

    public function test_impor_melewati_kolom_terkunci(): void
    {
        $instansi = $this->instansi();
        $unit = $this->unit($instansi, 'Unit');
        $unit->update(['kode' => 'U1']);
        $jabatan = $this->jabatan('J1');
        $this->jabatan('J2');
        Pegawai::create(['instansi_id' => $instansi->id, 'unit_kerja_id' => $unit->id, 'jabatan_id' => $jabatan->id,
            'nip' => self::NIP, 'nama' => 'Nama Dashboard', 'kunci_dashboard' => 'nama,jabatan_id']);

        $impor = new PegawaiImport($instansi->id);
        $impor->collection(collect([['nip' => self::NIP, 'nama' => 'Nama Excel', 'kode_unit' => 'U1', 'kode_jabatan' => 'J2', 'golongan' => 'III/c']]));

        $p = Pegawai::firstWhere('nip', self::NIP);
        $this->assertSame(['Nama Dashboard', $jabatan->id, 'III/c'], [$p->nama, $p->jabatan_id, $p->golongan]);
        $this->assertCount(1, $impor->dilewati);
    }

    public function test_batas_laju_per_pengguna(): void
    {
        $this->jawab();
        $this->actingAs($this->user(Role::Admin));
        for ($i = 0; $i < RingkasNipService::PER_MENIT_PENGGUNA; $i++) {
            $this->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP]);
        }

        $this->postJson('/pegawai/ringkas-nip', ['nip' => self::NIP])->assertJsonPath('status', 'batas');
        Http::assertSentCount(RingkasNipService::PER_MENIT_PENGGUNA);
    }
}
