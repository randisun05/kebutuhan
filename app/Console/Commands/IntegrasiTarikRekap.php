<?php

namespace App\Console\Commands;

use App\Services\Dashboard\RekapDashboardService;
use Illuminate\Console\Command;
use Throwable;

class IntegrasiTarikRekap extends Command
{
    protected $signature = 'integrasi:tarik-rekap {jenis?* : ukom, pembinaan, dan/atau bezetting (bawaan: ukom dan pembinaan)}';

    protected $description = 'Salin rekap ukom dan pembinaan per instansi dari Dashboard (KEB-06; menggantikan salinan lama)';

    public function handle(RekapDashboardService $svc): int
    {
        $jenis = array_values(array_intersect((array) $this->argument('jenis') ?: array_keys(RekapDashboardService::JENIS), array_keys(RekapDashboardService::JENIS + RekapDashboardService::TAMBAHAN)));
        $gagal = false;
        foreach ($jenis as $j) {
            try {
                $this->info("rekap {$j}: ".$svc->tarik($j).' baris disalin.');
            } catch (Throwable $e) {
                $this->error("rekap {$j}: gagal ({$e->getMessage()}); salinan lama dipertahankan.");
                $gagal = true;
            }
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
