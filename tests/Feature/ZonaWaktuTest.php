<?php

namespace Tests\Feature;

use App\Models\ApiConnection;
use App\Models\IntegrasiDataset;
use App\Support\Waktu;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Penyimpanan UTC; jadwal, laporan, dan tahun/bulan berjalan memakai WIB. */
class ZonaWaktuTest extends TestCase
{
    use RefreshDatabase;

    public function test_jadwal_berjalan_menurut_wib(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $jadwal = collect(app(Schedule::class)->events());
        $this->assertNotEmpty($jadwal);
        $this->assertSame(['Asia/Jakarta'], $jadwal->map(fn ($e) => (string) $e->timezone)->unique()->values()->all());
    }

    public function test_tahun_dan_tanggal_mengikuti_wib_bukan_utc(): void
    {
        $this->travelTo('2026-12-31 18:30:00');     // 1 Januari 2027 pukul 01.30 WIB
        $this->assertSame('2027-01-01 01:30', Waktu::kini()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-31 18:30:00', now()->toDateTimeString(), 'penyimpanan tetap UTC');
        $this->assertNull(Waktu::iso(null));
        $this->assertSame('2026-12-31T18:30:00+00:00', Waktu::iso('2026-12-31 18:30:00'));
    }

    /** Jadwal per dataset di menu Integrasi dibaca sebagai WIB. */
    public function test_jadwal_dataset_dibaca_sebagai_wib(): void
    {
        ApiConnection::create(['key' => 'pusbin', 'base_url' => 'https://dsb.test', 'token' => 't', 'timeout' => 5, 'is_active' => true]);
        Http::fake();
        IntegrasiDataset::query()->update(['aktif' => false]);
        IntegrasiDataset::where('kode', 'kebutuhan-jf')->sole()->update(['aktif' => true, 'jadwal_cron' => '0 6 * * *']);

        $this->travelTo('2026-12-24 06:00:10');     // 13.00 WIB
        $this->artisan('integrasi:kirim')->doesntExpectOutputToContain('kebutuhan-jf:')->assertSuccessful();

        $this->travelTo('2026-12-24 23:00:10');     // 06.00 WIB
        $this->artisan('integrasi:kirim')->expectsOutputToContain('kebutuhan-jf:')->assertSuccessful();
    }
}
