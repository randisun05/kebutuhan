<?php

namespace App\Console\Commands;

use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Outbox;
use Cron\CronExpression;
use Illuminate\Console\Command;

/**
 * Antrekan perubahan dataset yang jadwalnya tiba (atau dataset yang disebut), lalu kirim outbox yang jatuh tempo.
 * Jadwalkan tiap menit: Schedule::command('integrasi:kirim')->everyMinute()->withoutOverlapping();
 */
class IntegrasiKirim extends Command
{
    protected $signature = 'integrasi:kirim {dataset? : kode dataset; tanpa ini = dataset aktif yang jadwalnya tiba} {--tanpa-antre : hanya kirim outbox yang jatuh tempo}';

    protected $description = 'Kirim data ke DSB (PUSBIN) lewat outbox';

    public function handle(Outbox $outbox): int
    {
        $kode = $this->argument('dataset');
        // Dataset yang hanya diisi lewat Outbox::tambah() (mis. referensi-usulan) tidak terdaftar di integrasi_dataset: cukup kirim outbox-nya.
        $hanyaOutbox = $kode && ! IntegrasiDataset::where('kode', $kode)->exists() && IntegrasiOutbox::where('dataset', $kode)->exists();
        if (! $this->option('tanpa-antre') && ! $hanyaOutbox) {
            $daftar = IntegrasiDataset::when($kode, fn ($q) => $q->where('kode', $kode), fn ($q) => $q->where('aktif', true))->get();
            if ($kode && $daftar->isEmpty()) {
                $this->error("Dataset {$kode} tidak terdaftar di integrasi_dataset.");

                return self::FAILURE;
            }
            foreach ($daftar as $ds) {
                if (! $kode && (! $ds->jadwal_cron || ! (new CronExpression($ds->jadwal_cron))->isDue(now(config('app.schedule_timezone') ?: config('app.timezone'))))) {
                    continue;
                }
                try {
                    $this->line("{$ds->kode}: ".$outbox->antrekan($ds).' baris outbox baru');
                } catch (\Throwable $e) {
                    $ds->forceFill(['terakhir_galat' => mb_substr('Gagal mengambil perubahan: '.$e->getMessage(), 0, 500)])->save();
                    $this->warn("{$ds->kode}: {$e->getMessage()}");
                }
            }
        }

        $hitung = ['terkirim' => 0, 'sebagian' => 0, 'gagal' => 0, 'ditolak' => 0, 'menunggu' => 0];
        $outbox->jatuhTempo($kode)->limit(1000)->get()->each(function ($baris) use ($outbox, &$hitung) {
            $status = $outbox->kirim($baris)->status;
            $hitung[$status] = ($hitung[$status] ?? 0) + 1;
        });
        $this->info("Outbox: terkirim {$hitung['terkirim']}, sebagian {$hitung['sebagian']}, gagal sementara {$hitung['gagal']}, ditolak {$hitung['ditolak']}, tetap menunggu (koneksi belum diatur) {$hitung['menunggu']}.");

        return $hitung['ditolak'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
