<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Paket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Tes integrasi:cek (DSB-M2). Salin ke tests/Feature aplikasi Anda bersama tests/fixtures/pusbin. Memakai Http::fake(); tanpa jaringan.
 */
class IntegrasiCekTest extends TestCase
{
    use RefreshDatabase;

    /** Kaitan untuk lingkungan yang tabelnya perlu disiapkan lain (mis. DSB sendiri); aplikasi biasa tidak perlu mengubahnya. */
    protected function siapkanSkema(): void {}

    private int $pingStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSkema();
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 'pusbin_rahasia_uji', 'timeout' => 5, 'is_active' => true]);
        Http::fake(fn () => $this->pingStatus === 200
            ? Http::response(['ok' => true, 'client' => 'UJI', 'datasets' => ['hasil-ukom', 'referensi-usulan'], 'read_scopes' => ['referensi'], 'time' => now()->toIso8601String()])   // bentuk sama dengan fixture ping.json
            : Http::response(['message' => 'Token kedaluwarsa. Minta token baru ke admin PUSBIN.'], $this->pingStatus));
    }

    private function referensiSegar(): void
    {
        $id = DB::table('referensi_jenis')->insertGetId(['kode' => 'instansi', 'nama' => 'Instansi', 'sumber' => 'bkn', 'disinkron_pada' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('referensi_item')->insert(['jenis_id' => $id, 'kode' => 'A1', 'nama' => 'Instansi A', 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function outbox(string $status, array $o = []): IntegrasiOutbox
    {
        return IntegrasiOutbox::create($o + ['dataset' => 'hasil-ukom', 'idempotency_key' => 'k-'.uniqid(), 'payload' => ['items' => []], 'jumlah_item' => 0, 'status' => $status]);
    }

    public function test_semua_baik_kode_keluar_nol_dan_memuat_versi(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'hasil-ukom 36 = 36');

        $this->artisan('integrasi:cek')
            ->expectsOutputToContain('versi '.Paket::VERSI.' (kontrak API DSB '.Paket::KONTRAK.')')
            ->expectsOutputToContain('tersambung')
            ->expectsOutputToContain('1 jenis, 1 butir')
            ->expectsOutputToContain('cocok (hasil-ukom 36 = 36)')
            ->expectsOutputToContain('Semua baik')
            ->assertExitCode(0);
    }

    public function test_token_tidak_pernah_ditampilkan(): void
    {
        $this->referensiSegar();
        Artisan::call('integrasi:cek');
        $this->assertStringNotContainsString('pusbin_rahasia_uji', Artisan::output());
        $this->assertStringNotContainsString('Bearer', Artisan::output());
        $this->pingStatus = 401;
        Artisan::call('integrasi:cek');
        $this->assertStringNotContainsString('pusbin_rahasia_uji', Artisan::output(), 'juga saat ditolak');
    }

    public function test_referensi_kosong_dan_outbox_gagal_menjadi_masalah(): void
    {
        $this->outbox('gagal');
        $this->outbox('terkirim');

        $this->artisan('integrasi:cek')
            ->expectsOutputToContain('Referensi baku belum tersalin')
            ->expectsOutputToContain('1 kiriman gagal')
            ->assertExitCode(1);
    }

    public function test_ditolak_lama_diabaikan_tetapi_ditolak_baru_menjadi_masalah(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $lama = $this->outbox('ditolak');
        IntegrasiOutbox::whereKey($lama->id)->update(['updated_at' => now()->subDays(30)]);
        $this->artisan('integrasi:cek')->assertExitCode(0);

        $this->outbox('sebagian');
        $this->artisan('integrasi:cek')->expectsOutputToContain('1 kiriman ditolak')->assertExitCode(1);
    }

    public function test_baris_sebagian_lama_terlihat_dan_tidak_dihitung_terkirim_bersih(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $this->outbox('terkirim');
        $s = $this->outbox('sebagian', ['ditolak' => 3]);
        IntegrasiOutbox::whereKey($s->id)->update(['updated_at' => now()->subDays(30)]);   // seperti uji E2E 30 Nov: sudah lewat 7 hari

        $this->artisan('integrasi:cek')
            ->expectsOutputToContain('1 terkirim bersih, 1 sebagian (3 item ditolak)')
            ->expectsOutputToContain('1 kiriman berstatus sebagian lebih lama dari 7 hari')
            ->expectsOutputToContain('1 peringatan')
            ->assertExitCode(0);
    }

    public function test_rekonsiliasi_tidak_cocok_masalah_dan_belum_ada_hanya_peringatan(): void
    {
        $this->referensiSegar();
        $this->artisan('integrasi:cek')->expectsOutputToContain('Belum ada hasil rekonsiliasi')->assertExitCode(0);

        Paket::catatRekonsiliasi(false, 'hasil-ukom 36 vs 35');
        $this->artisan('integrasi:cek')->expectsOutputToContain('tidak cocok')->assertExitCode(1);
    }

    public function test_referensi_usang_peringatan_dan_antrean_macet_peringatan(): void
    {
        $this->referensiSegar();
        DB::table('referensi_jenis')->update(['disinkron_pada' => now()->subDays(5)]);
        Paket::catatRekonsiliasi(true, 'ok');
        $m = $this->outbox('menunggu');
        IntegrasiOutbox::whereKey($m->id)->update(['created_at' => now()->subHours(3)]);

        $this->artisan('integrasi:cek')
            ->expectsOutputToContain('lebih dari 3 hari')
            ->expectsOutputToContain('menunggu lebih dari 1 jam')
            ->expectsOutputToContain('2 peringatan')
            ->assertExitCode(0);
    }

    public function test_dsb_tidak_terjangkau_menjadi_masalah_dan_tanpa_ping_dilewati(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $this->pingStatus = 401;

        $this->artisan('integrasi:cek')->expectsOutputToContain('Tidak bisa tersambung ke DSB')->assertExitCode(1);
        $this->artisan('integrasi:cek --tanpa-ping')->expectsOutputToContain('dilewati')->assertExitCode(0);
    }

    public function test_versi_paket_berbentuk_semver(): void
    {
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Paket::VERSI);
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Paket::KONTRAK);
    }
}
