<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\IntegrasiOutbox;
use App\Models\User;
use App\Services\Dashboard\StatusIntegrasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** KEB-M6 (paket 2.2.0): tombol "Tandai selesai" di Lanjutan → Outbox, izin, dan penggabungan dengan Status Integrasi KEB. */
class TandaiSelesaiOutboxTest extends TestCase
{
    use RefreshDatabase;

    private function outbox(string $status): IntegrasiOutbox
    {
        return IntegrasiOutbox::create(['dataset' => 'kebutuhan-jf', 'idempotency_key' => 'k-'.uniqid(), 'payload' => ['items' => []], 'jumlah_item' => 0, 'status' => $status]);
    }

    private function inertia(): array
    {
        return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];
    }

    public function test_hanya_admin_boleh_menandai_selesai_dan_catatan_wajib(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'password', 'role' => Role::Admin]);
        $biasa = User::create(['name' => 'Pimpinan', 'email' => 'pimpinan@test.local', 'password' => 'password', 'role' => Role::Pimpinan]);
        $b = $this->outbox('sebagian');

        $this->post("/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah ditangani oleh tim data'])->assertRedirect('/login');
        $this->actingAs($biasa)->post("/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah ditangani oleh tim data'])->assertForbidden();
        $this->assertNull($b->fresh()->diselesaikan_pada);

        $this->actingAs($admin)->post("/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'pendek'])->assertSessionHasErrors('catatan');
        $this->assertNull($b->fresh()->diselesaikan_pada);

        $this->actingAs($admin)->post("/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah ditangani oleh tim data'])->assertSessionHasNoErrors();
        $b = $b->fresh();
        $this->assertSame(['sebagian', 'Admin'], [$b->status, $b->diselesaikan_oleh], 'status tidak diubah, pelaku tercatat');
        $this->assertNotNull($b->diselesaikan_pada);

        $this->actingAs($admin)->post("/integrasi/outbox/{$b->id}/selesai", ['catatan' => 'Sudah ditangani oleh tim data'])->assertSessionHasErrors('catatan');
    }

    public function test_status_integrasi_dan_lanjutan_tidak_menghitung_baris_yang_ditandai(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'password', 'role' => Role::Admin]);
        $gagal = $this->outbox('gagal');
        $this->outbox('ditolak');

        $teks = fn () => implode(' | ', array_column(app(StatusIntegrasiService::class)->ringkas()['tindakan'], 'teks'));
        $this->assertStringContainsString('1 kiriman tertunda', $teks());

        $this->actingAs($admin)->post("/integrasi/outbox/{$gagal->id}/selesai", ['catatan' => 'Koneksi sudah pulih, tidak perlu kirim ulang'])->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('kiriman tertunda', $teks());
        $this->assertStringContainsString('1 kiriman ditolak', $teks(), 'baris ditolak yang belum ditandai tetap diperingatkan');

        $res = $this->actingAs($admin)->get('/integrasi/lanjutan', $this->inertia())->assertOk();
        $this->assertSame(['perlu_perhatian' => 1, 'ditandai_selesai' => 1], $res->json('props.ringkasanOutbox'));

        $sel = $this->actingAs($admin)->get('/integrasi/lanjutan?status=selesai', $this->inertia())->assertOk();
        $this->assertSame([$gagal->id], array_column($sel->json('props.outbox'), 'id'));
    }
}
