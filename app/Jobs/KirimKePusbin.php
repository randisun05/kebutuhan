<?php

namespace App\Jobs;

use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Outbox;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Mengirim SATU baris outbox ke DSB. Jadwal ulang dicatat di baris outbox itu (jadwal_berikut) dan dijalankan oleh
 * `integrasi:kirim` (terjadwal tiap menit), jadi job tidak perlu diulang oleh antrean.
 *
 *   KirimKePusbin::dispatch($baris->id)->afterCommit();
 */
class KirimKePusbin implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $outboxId) {}

    public function handle(Outbox $outbox): void
    {
        $baris = IntegrasiOutbox::find($this->outboxId);
        if ($baris && in_array($baris->status, IntegrasiOutbox::STATUS_TERBUKA, true)) {
            $outbox->kirim($baris);
        }
    }
}
