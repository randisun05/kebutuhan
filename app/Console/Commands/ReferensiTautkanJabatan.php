<?php

namespace App\Console\Commands;

use App\Services\Referensi\TautanJabatanSiasnService;
use Illuminate\Console\Command;

class ReferensiTautkanJabatan extends Command
{
    protected $signature = 'referensi:tautkan-jabatan {--uji : hanya tampilkan usulan, tanpa mengubah data}';

    protected $description = 'Tautkan jabatan fungsional KEB (satu per jenjang) ke ID jabatan SIASN dari referensi Dashboard; hanya yang pasti, sisanya "perlu dipadankan"';

    public function handle(TautanJabatanSiasnService $svc): int
    {
        $u = $svc->usulan();
        if (! $u['referensi_ada']) {
            $this->warn('Referensi jabatan fungsional belum disalin dari Dashboard. Jalankan integrasi:sinkron-referensi dahulu.');

            return self::FAILURE;
        }

        if (! $this->option('uji')) {
            $this->info($svc->tautkan().' jabatan ditautkan.');
            $u = $svc->usulan();
        } else {
            $this->line(count($u['pasti']).' jabatan pasti dapat ditautkan (mode uji, tidak diubah).');
        }

        $this->line("Sudah bertaut: {$u['terisi']}.");
        $perlu = array_merge(
            array_map(fn ($r) => [$r['kode'], $r['nama'], 'nama kembar di referensi ('.$r['calon'].')'], $u['ganda']),
            array_map(fn ($r) => [$r['kode'], $r['nama'], 'tidak ada nama yang sama di referensi'], $u['tidak_ada']),
        );
        if ($perlu) {
            $this->warn('Perlu dipadankan oleh admin (menu Jabatan, tombol Pilih):');
            $this->table(['Kode', 'Jabatan', 'Alasan'], $perlu);
        }

        return self::SUCCESS;
    }
}
