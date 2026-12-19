<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Services\Dashboard\StatusIntegrasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** KEB-M2: rekap Dashboard yang terlalu lama tidak diperbarui memunculkan peringatan di Status Integrasi (lampu kuning). */
class StatusIntegrasiRekapTest extends TestCase
{
    use RefreshDatabase;

    private function rekap(int $hariLalu, ?int $pembinaanHariLalu = null): void
    {
        DB::table('rekap_ukom')->insert(['instansi_siasn_id' => 'X', 'instansi_nama' => 'Instansi Uji', 'periode_ref' => 'P1', 'disalin_pada' => now()->subDays($hariLalu)]);
        DB::table('rekap_pembinaan')->insert(['instansi_siasn_id' => 'X', 'instansi_nama' => 'Instansi Uji', 'disalin_pada' => now()->subDays($pembinaanHariLalu ?? $hariLalu)]);
    }

    private function teks(): array
    {
        return array_column(app(StatusIntegrasiService::class)->ringkas()['tindakan'], 'teks');
    }

    public function test_rekap_lebih_tua_dari_batas_memberi_peringatan_dan_lampu_kuning(): void
    {
        $this->rekap(14);

        $hasil = app(StatusIntegrasiService::class)->ringkas();
        $teks = implode(' | ', array_column($hasil['tindakan'], 'teks'));

        $this->assertStringContainsString('Rekap ujikom dari Dashboard terakhir diperbarui 14 hari lalu', $teks);
        $this->assertStringContainsString('Rekap pembinaan dari Dashboard terakhir diperbarui 14 hari lalu', $teks);
        $this->assertNotSame('hijau', $hasil['lampu']);
    }

    public function test_rekap_baru_tidak_diperingatkan(): void
    {
        $this->rekap(1);

        $this->assertSame([], array_values(array_filter($this->teks(), fn ($t) => str_contains($t, 'Rekap '))));
    }

    public function test_batas_hari_dapat_diatur_di_pengaturan(): void
    {
        $this->rekap(5);
        $this->assertNotEmpty(array_filter($this->teks(), fn ($t) => str_contains($t, '5 hari lalu')));

        Pengaturan::simpan('integrasi.rekap_batas_hari', 7);
        $this->assertEmpty(array_filter($this->teks(), fn ($t) => str_contains($t, 'hari lalu')));
    }

    public function test_hanya_rekap_yang_usang_diperingatkan(): void
    {
        $this->rekap(1, 10);

        $teks = implode(' | ', $this->teks());
        $this->assertStringContainsString('Rekap pembinaan dari Dashboard terakhir diperbarui 10 hari lalu', $teks);
        $this->assertStringNotContainsString('Rekap ujikom', $teks);
    }
}
