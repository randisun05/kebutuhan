<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\JadwalIntegrasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

/**
 * Menu Integrasi di SIMONKEB (KEB-01): bagian khusus KEB di atas Paket Integrasi DSB v2 (perilaku paket diuji IntegrasiPusbinTest).
 * Hak akses per peran KEB, migrasi .env lama, retensi log, dan jam tarik bezetting.
 */
class IntegrasiTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= $this->user(Role::Admin);
    }

    public function test_status_integrasi_menampilkan_keadaan_dan_tindakan_berbahasa_biasa(): void
    {
        $this->instansi(); // tanpa ID SIASN
        $admin = $this->admin();

        // belum tersambung
        $this->actingAs($admin)->get('/integrasi')->assertOk()->assertInertia(fn ($p) => $p->component('Integrasi/Status')->where('keadaan.kode', 'terputus')
            ->where('sambungkan.formulir', ['base_url' => '', 'token_terisi' => false]));

        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dash.test', 'token' => 'pusbin_rahasia', 'timeout' => 5, 'is_active' => true]);
        IntegrasiOutbox::create(['dataset' => 'x', 'idempotency_key' => 'k:0', 'payload' => [], 'jumlah_item' => 1, 'status' => 'ditolak']);
        $res = $this->actingAs($admin)->get('/integrasi')->assertOk();
        $teks = collect($res->viewData('page')['props']['tindakan'])->pluck('teks')->implode(' | ');
        $this->assertStringContainsString('1 kiriman ditolak', $teks);
        $this->assertStringContainsString('1 instansi belum punya ID SIASN', $teks);
        $this->assertStringNotContainsString('pusbin_rahasia', $res->getContent());
        $this->assertSame('tindakan', $res->viewData('page')['props']['keadaan']['kode']);
    }

    public function test_hanya_administrator_yang_dapat_membuka_menu_integrasi(): void
    {
        $this->actingAs($this->admin())->get('/integrasi/lanjutan')->assertOk()->assertInertia(fn ($p) => $p->component('Integrasi/Index')->has('tautan')->has('jamTarik'));
        foreach ([Role::OperatorInstansi, Role::Pimpinan, Role::VerifikatorBkn] as $peran) {
            $u = $this->user($peran, $peran === Role::OperatorInstansi ? $this->instansi() : null);
            $this->actingAs($u)->get('/integrasi')->assertForbidden();
            $this->actingAs($u)->postJson('/integrasi/sambungkan', ['langkah' => 'koneksi'])->assertForbidden();
            $this->actingAs($u)->put('/integrasi/jadwal', ['jam' => '01:00'])->assertForbidden();
        }
    }

    public function test_tombol_sambungkan_hanya_menyimpan_koneksi_yang_terbukti_jalan(): void
    {
        $jawab = ['ok' => true, 'client' => 'Kebutuhan (SIMONKEB)', 'datasets' => array_keys(config('sambungan.kirim')), 'read_scopes' => config('sambungan.baca')];
        Http::fake(['dash.test/*' => Http::response($jawab), '*' => Http::response(['message' => 'Token tidak valid'], 401)]);
        $kirim = fn (string $url) => $this->actingAs($this->admin())->postJson('/integrasi/sambungkan', ['langkah' => 'koneksi', 'base_url' => $url, 'token' => 'pusbin_rahasia'])->assertOk();

        $kirim('https://salah.test')->assertJson(['status' => 'gagal']);
        $this->assertNull(ApiConnection::kunci('pusbin'));
        $kirim('https://dash.test')->assertJson(['status' => 'selesai']);
        $this->assertSame('pusbin_rahasia', ApiConnection::kunci('pusbin')->token);
        $this->assertStringNotContainsString('pusbin_rahasia', (string) DB::table('activity_log')->pluck('properties')->implode(''));
    }

    public function test_token_disimpan_terenkripsi_dan_perubahan_koneksi_tercatat_di_audit(): void
    {
        $this->actingAs($this->admin())->put('/integrasi/koneksi', ['base_url' => 'https://dash.test/', 'token' => 'pusbin_rahasia', 'timeout' => 20, 'is_active' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame('pusbin_rahasia', ApiConnection::kunci('pusbin')->token);
        $this->assertStringNotContainsString('pusbin_rahasia', (string) DB::table('api_connections')->value('token'));
        $log = DB::table('activity_log')->where('log_name', 'integrasi')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('pusbin_rahasia', (string) $log->properties);
    }

    public function test_migrasi_menyalin_pengaturan_env_lama_ke_koneksi_pusbin(): void
    {
        foreach (['DASHBOARD_JF_BASE_URL' => 'https://lama.test/api/v1/', 'DASHBOARD_JF_TOKEN' => 'tok_lama', 'DASHBOARD_JF_ENABLED' => 'true', 'DASHBOARD_JF_TIMEOUT' => '40'] as $k => $v) {
            putenv("{$k}={$v}");
        }
        try {
            (require database_path('migrations/2026_11_30_000100_pindahkan_dashboard_jf_ke_api_connections.php'))->up();
        } finally {
            foreach (['DASHBOARD_JF_BASE_URL', 'DASHBOARD_JF_TOKEN', 'DASHBOARD_JF_ENABLED', 'DASHBOARD_JF_TIMEOUT'] as $k) {
                putenv($k);
            }
        }

        $row = ApiConnection::where('key', 'pusbin')->firstOrFail();
        $this->assertSame(['https://lama.test', 'tok_lama', 40, true], [$row->base_url, $row->token, $row->timeout, $row->is_active]);
    }

    public function test_retensi_log_diatur_dari_konsol_dan_log_lama_dipangkas(): void
    {
        $this->assertSame(90, Pengaturan::nilai('integrasi.log_retensi_hari'));
        $this->actingAs($this->admin())->put('/integrasi/pengaturan', ['retensi_hari' => 0])->assertSessionHasErrors('retensi_hari');
        $this->actingAs($this->admin())->put('/integrasi/pengaturan', ['retensi_hari' => 30])->assertSessionHasNoErrors();
        $this->assertSame(30, Pengaturan::nilai('integrasi.log_retensi_hari'));

        foreach ([40, 31, 29, 1] as $hari) {
            ApiRequestLog::create(['direction' => 'out', 'method' => 'GET', 'path' => 'x', 'status' => 200, 'created_at' => now()->subDays($hari)]);
        }
        $this->artisan('integrasi:pangkas-log')->assertSuccessful();
        $this->assertSame(2, ApiRequestLog::count());
    }

    public function test_jam_tarik_bezetting_diatur_dari_konsol(): void
    {
        $this->assertSame('30 2 * * *', JadwalIntegrasi::cron('integrasi.tarik_bezetting_cron', '30 2 * * *'));
        $this->actingAs($this->admin())->put('/integrasi/jadwal', ['jam' => '25:00'])->assertSessionHasErrors('jam');
        $this->actingAs($this->admin())->put('/integrasi/jadwal', ['jam' => '05:45'])->assertSessionHasNoErrors();
        $this->assertSame('45 5 * * *', JadwalIntegrasi::cron('integrasi.tarik_bezetting_cron', '30 2 * * *'));
        $this->actingAs($this->admin())->get('/integrasi/lanjutan')->assertInertia(fn ($p) => $p->where('jamTarik', '05:45'));

        // isi rusak jatuh ke bawaan
        Pengaturan::simpan('integrasi.tarik_bezetting_cron', 'bukan cron');
        $this->assertSame('30 2 * * *', JadwalIntegrasi::cron('integrasi.tarik_bezetting_cron', '30 2 * * *'));
    }
}
