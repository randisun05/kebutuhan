<?php

use App\Models\SumberData;
use App\Services\Pusbin\ApiConnections;
use App\Support\JadwalIntegrasi;
use App\Support\SinkronJfLama;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi pegawai dari SIASN setiap malam (aktifkan dengan SIASN_SYNC_TERJADWAL=true)
Schedule::command('siasn:sync pegawai')->dailyAt('01:00')->withoutOverlapping()
    ->when(fn () => config('siasn.enabled') && config('siasn.scheduled'));

// Rekam jejak bulanan kebutuhan vs existing (baris bulan berjalan diperbarui setiap hari)
Schedule::command('kebutuhan:snapshot')->dailyAt('23:30')->withoutOverlapping();

// Sistem peringatan dini, dijalankan setiap pagi
Schedule::command('peringatan:deteksi')->dailyAt('06:00')->withoutOverlapping();

// Detak scheduler untuk /health: bila berhenti berarti cron `schedule:run` tidak berjalan
Schedule::call(fn () => Cache::put('scheduler:detak', now(), now()->addHour()))->everyMinute()->name('detak-scheduler');

// Sinkronisasi data JF dari API instansi pembina BKN, mingguan (aktifkan dengan JFPEMBINA_SYNC_TERJADWAL=true).
// Putaran yang macet dilanjutkan otomatis oleh command-nya.
Schedule::command('jf:sync')->weeklyOn(0, '01:30')->withoutOverlapping()
    ->when(fn () => config('jfpembina.enabled') && config('jfpembina.scheduled') && SinkronJfLama::aktif());

// Tarik bezetting dari API Dashboard menurut jadwal di menu Integrasi (bawaan setiap hari 02.30). Berjalan bila koneksi Dashboard
// aktif dan ada sumber ber-adapter dashboard yang aktif (menu Master JF & Sumber); tanpa saklar .env.
Schedule::command('jf:tarik-dashboard')->cron(JadwalIntegrasi::cron('integrasi.tarik_bezetting_cron', '30 2 * * *'))->withoutOverlapping()
    ->when(fn () => ApiConnections::aktif('pusbin')
        && SumberData::where('adapter', 'dashboard')->where('is_active', true)->exists());

// Paket Integrasi DSB v2: kirim outbox (jadwal per dataset di menu Integrasi), salin referensi baku + usulkan alias, pangkas log
Schedule::command('integrasi:kirim')->everyMinute()->withoutOverlapping();
Schedule::command('integrasi:sinkron-referensi --usulkan=KEB')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('integrasi:pangkas-log')->dailyAt('03:15')->withoutOverlapping();

// KEB-06: salin rekap ukom dan pembinaan per instansi dari Dashboard (konteks halaman Perbandingan)
Schedule::command('integrasi:tarik-rekap')->dailyAt('03:45')->withoutOverlapping()->when(fn () => ApiConnections::aktif('pusbin'));

// Salinan agregat bezetting JF dari Dashboard (angka agregat saja, tanpa data per orang)
Schedule::command('integrasi:tarik-rekap bezetting')->dailyAt('03:50')->withoutOverlapping()->when(fn () => ApiConnections::aktif('pusbin'));

Schedule::command('integrasi:tarik-rekap pensiun')->dailyAt('03:55')->withoutOverlapping()->when(fn () => ApiConnections::aktif('pusbin'));

// KEB-04: rekonsiliasi harian kiriman rekomendasi-jf dan kebutuhan-jf dengan catatan Dashboard
Schedule::command('integrasi:rekonsiliasi')->dailyAt('05:00')->withoutOverlapping();

// Lengkapi tautan master lokal ke kode referensi baku Dashboard (setelah salinan referensi disinkron)
Schedule::command('referensi:tautkan')->dailyAt('04:00')->withoutOverlapping();
