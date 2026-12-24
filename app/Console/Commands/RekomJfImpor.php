<?php

namespace App\Console\Commands;

use App\Services\RekomJfImporter;
use Illuminate\Console\Command;
use RuntimeException;

class RekomJfImpor extends Command
{
    protected $signature = 'rekom-jf:impor {berkas? : lokasi berkas .xlsx (bawaan: docs/Rekap Kebutuhan JFMASN.xlsx)}';

    protected $description = 'Impor data historis bezetting, rekomendasi BKN, dan penetapan MenPAN JF MASN (menambah dan memperbarui, tidak menghapus)';

    public function handle(RekomJfImporter $importer): int
    {
        try {
            $hasil = $importer->impor($this->argument('berkas') ?? base_path('docs/Rekap Kebutuhan JFMASN.xlsx'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($hasil['peringatan'] as $p) {
            $this->warn($p);
        }
        $this->info("{$hasil['baris']} baris dari {$hasil['instansi']} instansi: {$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui, {$hasil['tetap']} tidak berubah, {$hasil['manual']} dilewati (diubah manual).");
        $this->info("{$hasil['terpetakan']} instansi cocok dengan master Instansi.");

        return self::SUCCESS;
    }
}
