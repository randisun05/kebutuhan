<?php

namespace App\Console\Commands;

use App\Models\Pengaturan;
use Illuminate\Console\Command;

class EksistingSumber extends Command
{
    protected $signature = 'eksisting:sumber {nilai? : lokal atau dashboard (kosong = tampilkan saat ini)}';

    protected $description = 'Pilih sumber angka existing per unit kerja: lokal (hanya bila tabel lama masih ada) atau dashboard (agregat per unit + padanan unit)';

    public function handle(): int
    {
        $nilai = $this->argument('nilai');
        if ($nilai === null) {
            $this->info('Sumber existing saat ini: '.Pengaturan::nilai('eksisting.sumber', 'lokal'));

            return self::SUCCESS;
        }
        if (! in_array($nilai, ['lokal', 'dashboard'], true)) {
            $this->error('Nilai harus lokal atau dashboard.');

            return self::FAILURE;
        }
        Pengaturan::simpan('eksisting.sumber', $nilai, 'teks', null, 'Sumber angka existing per unit (lokal|dashboard)');
        $this->info("Sumber existing: {$nilai}.");

        return self::SUCCESS;
    }
}
