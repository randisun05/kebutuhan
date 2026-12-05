<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ApiConnection;
use App\Models\Instansi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/** Salinan agregat bezetting JF dari Dashboard: sel disamarkan (null) tidak dihitung sebagai nol, total ditandai minimal. */
class BezettingDashboardTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private function baris(int $id, ?int $jumlah, string $jenis = 'PNS', string $jenjang = 'MU'): array
    {
        return ['id' => $id, 'instansi_siasn_id' => 'INS-1', 'instansi_nama' => 'Instansi Contoh', 'kel_jabatan_siasn_id' => 'KEL-1', 'kel_jabatan_nama' => 'Analis Contoh',
            'jabatan_siasn_id' => 'J-1', 'jenjang_kode' => $jenjang, 'jenjang_nama' => 'Ahli '.$jenjang, 'jenis_asn' => $jenis, 'jumlah' => $jumlah, 'disamarkan' => $jumlah === null, 'terpetakan' => true];
    }

    public function test_tarik_menyimpan_null_apa_adanya_dan_kartu_menandai_minimal(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        Http::fake(['dsb.test/*' => Http::response(['data' => [
            $this->baris(1, 7), $this->baris(2, null, 'PPPK'), $this->baris(3, null, 'PNS', 'MA'),
        ], 'meta' => ['has_more' => false, 'next_after_id' => null]])]);
        $instansi = Instansi::create(['kode' => 'K', 'nama' => 'Instansi Contoh', 'jenis' => 'pusat', 'siasn_instansi_id' => 'ins-1']);

        $this->artisan('integrasi:tarik-rekap', ['jenis' => ['bezetting']])->assertSuccessful();
        $this->assertSame(2, DB::table('bezetting_dashboard')->whereNull('jumlah')->count());
        $this->assertSame(0, DB::table('bezetting_dashboard')->where('jumlah', 0)->count(), 'disamarkan bukan nol');

        $this->actingAs($this->user(Role::Admin))->get("/monitoring/instansi/{$instansi->id}")->assertOk()->assertInertia(fn ($p) => $p
            ->where('bezettingDashboard.total', 7)->where('bezettingDashboard.minimal', true)
            ->where('bezettingDashboard.jabatan.0.sel.MU.jumlah', 7)->where('bezettingDashboard.jabatan.0.sel.MU.minimal', true)
            ->where('bezettingDashboard.jabatan.0.sel.MA.jumlah', 0)->where('bezettingDashboard.jabatan.0.sel.MA.minimal', true));
    }

    public function test_tanpa_salinan_atau_tanpa_id_siasn(): void
    {
        $instansi = Instansi::create(['kode' => 'K', 'nama' => 'Instansi', 'jenis' => 'pusat']);
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->get("/monitoring/instansi/{$instansi->id}")->assertInertia(fn ($p) => $p->where('bezettingDashboard', null));

        DB::table('bezetting_dashboard')->insert(['instansi_siasn_id' => 'X', 'jumlah' => 3, 'disalin_pada' => now()]);
        $this->actingAs($admin)->get("/monitoring/instansi/{$instansi->id}")->assertInertia(fn ($p) => $p->where('bezettingDashboard.ber_id', false));
    }

    public function test_pensiun_agregat_disamarkan_bukan_nol(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        $r = fn (int $id, int $tahun, ?int $jumlah) => ['id' => $id, 'instansi_siasn_id' => 'INS-1', 'kel_jabatan_siasn_id' => 'KEL-1', 'jenjang_kode' => 'MU', 'tahun_pensiun' => $tahun, 'jumlah' => $jumlah, 'disamarkan' => $jumlah === null];
        Http::fake(['dsb.test/*' => Http::response(['data' => [$r(1, 2027, 6), $r(2, 2028, null)], 'meta' => ['has_more' => false]])]);
        $instansi = Instansi::create(['kode' => 'K', 'nama' => 'Instansi', 'jenis' => 'pusat', 'siasn_instansi_id' => 'INS-1']);

        $this->artisan('integrasi:tarik-rekap', ['jenis' => ['pensiun']])->assertSuccessful();

        $this->actingAs($this->user(Role::Admin))->get("/monitoring/instansi/{$instansi->id}")->assertInertia(fn ($p) => $p
            ->where('pensiunDashboard.jabatan.0.total', 6)->where('pensiunDashboard.jabatan.0.minimal', true)
            ->where('pensiunDashboard.jabatan.0.sel.2028.jumlah', 0)->where('pensiunDashboard.jabatan.0.sel.2028.minimal', true));
    }
}
