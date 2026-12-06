<?php

namespace App\Console\Commands;

use App\Models\Instansi;
use App\Services\Dashboard\BezettingUnitService;
use Illuminate\Console\Command;

class IntegrasiTarikUnit extends Command
{
    protected $signature = 'integrasi:tarik-unit {--instansi= : id instansi KEB (bawaan: semua instansi aktif ber-ID SIASN)}';

    protected $description = 'Salin agregat bezetting JF per unit kerja SIASN dari Dashboard (/api/v1/jf/bezetting-unit; tanpa data per orang)';

    public function handle(BezettingUnitService $svc): int
    {
        $hanya = $this->option('instansi') ? Instansi::find($this->option('instansi')) : null;
        if ($this->option('instansi') && ! $hanya) {
            $this->error('Instansi tidak ditemukan.');

            return self::FAILURE;
        }

        $h = $svc->tarik($hanya);
        $this->info("bezetting per unit: {$h['instansi']} instansi, {$h['baris']} baris disalin.");
        foreach ($h['gagal'] as $nama => $pesan) {
            $this->error("{$nama}: gagal ({$pesan}); salinan lama dipertahankan.");
        }
        if ($h['terhenti']) {
            $this->error('Putaran dihentikan: '.$h['terhenti']);
        }

        return $h['gagal'] ? self::FAILURE : self::SUCCESS;
    }
}
