<?php

namespace App\Console\Commands;

use App\Services\Referensi\TautanReferensiService;
use Illuminate\Console\Command;

class ReferensiTautkan extends Command
{
    protected $signature = 'referensi:tautkan {--uji : hanya tampilkan ringkasan tautan, tanpa mengubah data}';

    protected $description = 'Tautkan master lokal (jabatan pokok, jenjang, pembina, sumber, alias instansi) ke kode referensi baku Dashboard';

    public function handle(TautanReferensiService $svc): int
    {
        if (! $this->option('uji')) {
            $baru = $svc->tautkan();
            $this->info('Tautan baru: '.collect($baru)->map(fn ($n, $k) => "{$k} {$n}")->implode(', ').'.');
        }

        $this->table(['Master', 'Referensi', 'Total', 'Terisi', 'Terverifikasi', '% terisi'], collect($svc->ringkasan())->map(fn ($r, $k) => [
            $k, $r['jenis'].($r['disinkron'] ? '' : ' (belum disinkron)'), $r['total'], $r['terisi'], $r['terverifikasi'] ?? '-', $r['persen'],
        ])->values()->all());

        return self::SUCCESS;
    }
}
