<?php

namespace App\Console\Commands;

use App\Models\ApiRequestLog;
use App\Models\Pengaturan;
use Illuminate\Console\Command;

/** Hapus log panggilan lebih tua dari `integrasi.log_retensi_hari` (bawaan 90, diatur di konsol). Jadwalkan harian. */
class IntegrasiPangkasLog extends Command
{
    protected $signature = 'integrasi:pangkas-log';

    protected $description = 'Pangkas api_request_logs sesuai retensi di pengaturan';

    public function handle(): int
    {
        $hari = max(1, (int) Pengaturan::nilai('integrasi.log_retensi_hari', 90));
        $n = ApiRequestLog::where('created_at', '<', now()->subDays($hari))->delete();
        $this->info("Dihapus {$n} log lebih tua dari {$hari} hari.");

        return self::SUCCESS;
    }
}
