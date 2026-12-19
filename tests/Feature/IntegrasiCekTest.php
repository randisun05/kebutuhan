<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\IntegrasiOutbox;
use App\Http\Controllers\IntegrasiController;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\Paket;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    private function tandai(IntegrasiOutbox $b, string $catatan = 'Data uji lama, sudah diperbaiki di sumber'): IntegrasiOutbox
    {
        return app(Outbox::class)->tandaiSelesai($b, $catatan, 'Admin Uji');
    }

    public function test_tanda_selesai_menutup_peringatan_tanpa_mengubah_status_atau_menghapus(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $s = $this->outbox('sebagian', ['ditolak' => 3]);
        IntegrasiOutbox::whereKey($s->id)->update(['updated_at' => now()->subDays(30)]);
        $this->artisan('integrasi:cek')->expectsOutputToContain('lebih lama dari 7 hari')->assertExitCode(0);

        $this->tandai($s->fresh());

        $this->artisan('integrasi:cek')
            ->expectsOutputToContain('0 sebagian (0 item ditolak), 1 ditandai selesai')
            ->expectsOutputToContain('Semua baik')
            ->assertExitCode(0);
        $b = IntegrasiOutbox::find($s->id);
        $this->assertSame(['sebagian', 3, 'Admin Uji'], [$b->status, (int) $b->ditolak, $b->diselesaikan_oleh], 'status dan data riwayat utuh');
        $this->assertNotNull($b->diselesaikan_pada);
        $this->assertSame('Data uji lama, sudah diperbaiki di sumber', $b->catatan_selesai);
    }

    public function test_sebagian_baru_yang_ditandai_tidak_jadi_masalah_tetapi_yang_baru_lain_tetap(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $a = $this->outbox('sebagian', ['ditolak' => 1]);
        $this->tandai($a);
        $this->artisan('integrasi:cek')->assertExitCode(0);

        $this->outbox('sebagian', ['ditolak' => 2]);                                  // kejadian baru lain: tetap memicu
        $this->artisan('integrasi:cek')->expectsOutputToContain('1 kiriman ditolak sebagian')->assertExitCode(1);
    }

    public function test_gagal_ditandai_tidak_memicu_dan_tidak_dicoba_lagi_tetapi_gagal_baru_memicu(): void
    {
        $this->referensiSegar();
        Paket::catatRekonsiliasi(true, 'ok');
        $g = $this->outbox('gagal', ['percobaan' => 1, 'jadwal_berikut' => now()->subMinute()]);
        $outbox = app(Outbox::class);
        $this->assertSame([$g->id], $outbox->jatuhTempo()->pluck('id')->all(), 'sebelum ditandai: dicoba lagi otomatis');

        $this->tandai($g);
        $this->assertSame([], $outbox->jatuhTempo()->pluck('id')->all(), 'ditandai selesai = ditutup sengaja');
        $this->artisan('integrasi:cek')->assertExitCode(0);

        $this->outbox('gagal');
        $this->artisan('integrasi:cek')->expectsOutputToContain('1 kiriman gagal')->assertExitCode(1);
    }

    public function test_hanya_sebagian_atau_gagal_catatan_wajib_dan_tidak_dua_kali(): void
    {
        $outbox = app(Outbox::class);
        foreach (['terkirim', 'ditolak', 'menunggu'] as $status) {
            try {
                $this->tandai($this->outbox($status));
                $this->fail("status {$status} seharusnya tidak boleh ditandai");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('sebagian atau gagal', $e->getMessage());
            }
        }
        $s = $this->outbox('sebagian');
        foreach (['', '   ', 'sudah', '1234567890 !!!!'] as $pendek) {              // kurang dari 10 huruf
            try {
                $outbox->tandaiSelesai($s, $pendek, 'Admin Uji');
                $this->fail('catatan pendek seharusnya ditolak');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('minimal 10 huruf', $e->getMessage());
            }
        }
        $this->assertNull($s->fresh()->diselesaikan_pada);

        $this->tandai($s);
        $this->expectException(\InvalidArgumentException::class);
        $this->tandai($s->fresh());
    }

    public function test_kirim_ulang_membuka_kembali_baris_yang_ditandai(): void
    {
        $s = $this->tandai($this->outbox('sebagian', ['ditolak' => 2]));
        app(Outbox::class)->siapkanUlang($s->fresh());
        $b = $s->fresh();
        $this->assertSame(['menunggu', null, null, null], [$b->status, $b->diselesaikan_pada, $b->diselesaikan_oleh, $b->catatan_selesai]);
    }

    public function test_aksi_konsol_memvalidasi_catatan_dan_mencatat_pengguna(): void
    {
        $s = $this->outbox('sebagian');
        $minta = fn (string $catatan) => tap(Request::create("/integrasi/outbox/{$s->id}/selesai", 'POST', ['catatan' => $catatan]),
            fn ($r) => $r->setUserResolver(fn () => new GenericUser(['id' => 7, 'name' => 'Admin Konsol'])));
        $ctl = app(IntegrasiController::class);

        try {
            $ctl->tandaiSelesai($minta('pendek'), $s, app(Outbox::class));
            $this->fail('catatan pendek seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('catatan', $e->errors());
        }
        $ctl->tandaiSelesai($minta('Sudah dikonfirmasi dengan tim sumber'), $s, app(Outbox::class));
        $b = $s->fresh();
        $this->assertSame(['sebagian', 'Admin Konsol'], [$b->status, $b->diselesaikan_oleh]);

        $this->expectException(ValidationException::class);                          // sudah ditandai
        $ctl->tandaiSelesai($minta('Sudah dikonfirmasi dengan tim sumber'), $s->fresh(), app(Outbox::class));
    }

    public function test_pangkas_log_tidak_menyentuh_baris_outbox_yang_ditandai(): void
    {
        $s = $this->tandai($this->outbox('sebagian'));
        IntegrasiOutbox::whereKey($s->id)->update(['created_at' => now()->subDays(400), 'updated_at' => now()->subDays(400)]);
        $this->artisan('integrasi:pangkas-log')->assertSuccessful();
        $this->assertNotNull(IntegrasiOutbox::find($s->id), 'integrasi:pangkas-log hanya memangkas api_request_logs, bukan outbox');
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
