<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\Instansi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Daftar pegawai JF MASN per instansi: baca-tembus ke Dashboard (data palsu), tanpa simpan, dengan audit tanpa isi. */
class DaftarPegawaiJfTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const NIP = '199901012025011001';

    protected function setUp(): void
    {
        parent::setUp();
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
    }

    private function instansi2(string $kode, ?string $siasn): Instansi
    {
        return Instansi::create(['kode' => $kode, 'nama' => 'Instansi '.$kode, 'jenis' => 'pusat', 'siasn_instansi_id' => $siasn]);
    }

    public function test_admin_membuka_daftar_tanpa_menyimpan_dan_tercatat_di_audit_tanpa_isi(): void
    {
        $a = $this->instansi2('A', 'INS-A');
        Http::fake(['dsb.test/*' => Http::response(['data' => [['nip' => self::NIP, 'nama' => 'Nama Palsu', 'jabatan' => 'Analis Palsu', 'jenjang' => 'Ahli Muda', 'status' => 'aktif']],
            'meta' => ['has_more' => true, 'next_after_id' => 77]])]);

        $this->actingAs($this->user(Role::Admin))->get("/pegawai-jf?instansi_id={$a->id}&jenjang=MU")->assertOk()->assertInertia(fn ($p) => $p
            ->where('hasil.status', 'ok')->where('hasil.data.0.nama', 'Nama Palsu')->where('hasil.berikut', 77));

        Http::assertSent(fn (HttpRequest $r) => $r['instansi_siasn_id'] === 'INS-A' && $r['jenjang_kode'] === 'MU' && (int) $r['limit'] <= 50);
        $this->assertFalse(Schema::hasTable('pegawais'), 'KEB tidak menyimpan pegawai');
        $this->assertStringNotContainsString(self::NIP, ApiRequestLog::all()->toJson());
        $audit = Activity::where('log_name', 'akses-data')->get();
        $this->assertCount(1, $audit);
        $this->assertStringNotContainsString(self::NIP, $audit->toJson());
        $this->assertStringNotContainsString('Nama Palsu', $audit->toJson());
        $this->assertSame($a->id, $audit[0]->properties['instansi_id']);
    }

    public function test_operator_hanya_instansinya_sendiri(): void
    {
        $a = $this->instansi2('A', 'INS-A');
        $b = $this->instansi2('B', 'INS-B');
        Http::fake(['dsb.test/*' => Http::response(['data' => [], 'meta' => ['has_more' => false]])]);

        $this->actingAs($this->user(Role::OperatorInstansi, $a))->get("/pegawai-jf?instansi_id={$b->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->where('filters.instansi_id', $a->id));
        Http::assertSent(fn (HttpRequest $r) => $r['instansi_siasn_id'] === 'INS-A');
        Http::assertNotSent(fn (HttpRequest $r) => $r['instansi_siasn_id'] === 'INS-B');
        $this->actingAs($this->user(Role::Pimpinan))->get('/pegawai-jf')->assertForbidden();
    }

    public function test_pesan_bila_izin_belum_ada_atau_id_siasn_kosong(): void
    {
        $a = $this->instansi2('A', 'INS-A');
        $kosong = $this->instansi2('K', null);
        $admin = $this->user(Role::Admin);
        Http::fake(['dsb.test/*' => Http::response(['message' => 'x'], 403)]);

        $this->actingAs($admin)->get("/pegawai-jf?instansi_id={$a->id}")->assertInertia(fn ($p) => $p->where('hasil.status', 'belum_aktif'));
        $this->get("/pegawai-jf?instansi_id={$kosong->id}")->assertInertia(fn ($p) => $p->where('hasil.status', 'tanpa_id'));
    }
}
