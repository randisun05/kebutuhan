<?php

namespace App\Console\Commands;

use App\Models\InstansiPembina;
use App\Services\Dashboard\DashboardJfException;
use App\Services\Dashboard\DashboardJfSyncService;
use App\Support\SalinanBezetting;
use Illuminate\Console\Command;

class JfTarikDashboard extends Command
{
    protected $signature = 'jf:tarik-dashboard
        {--pembina=* : kode instansi pembina (bawaan: semua pembina yang punya sumber adapter dashboard)}
        {--per= : tanggal snapshot (YYYY-MM-DD; Dashboard memakai snapshot terdekat pada/sebelum tanggal itu). Bawaan: data terkini}
        {--uji : hanya uji koneksi dan pencocokan, tanpa menulis data}';

    protected $description = 'Tarik data bezetting JF dari API Dashboard ke kebutuhan_fakta (sumber ber-adapter dashboard)';

    public function handle(DashboardJfSyncService $sync): int
    {
        $kode = array_filter((array) $this->option('pembina'));
        $pembinas = InstansiPembina::whereHas('sumber', fn ($q) => $q->where('adapter', 'dashboard'))
            ->when($kode, fn ($q) => $q->whereIn('kode', $kode))->get();
        if ($pembinas->isEmpty()) {
            $this->warn('Tidak ada pembina dengan sumber data ber-adapter "dashboard".');

            return self::SUCCESS;
        }

        $gagal = false;
        foreach ($pembinas as $p) {
            try {
                $h = $sync->jalankan($p, $this->option('per') ?: null, (bool) $this->option('uji'));
            } catch (DashboardJfException $e) {
                $this->error("[{$p->kode}] ".$e->getMessage());
                if (! $this->option('uji')) {
                    SalinanBezetting::catatGagal($p, $e->getMessage());
                }
                $gagal = true;

                continue;
            }
            $per = $h['per'] ?? 'terkini';
            $this->info("[{$p->kode}] data {$per}: {$h['baris']} baris diterima, {$h['belum_terpetakan']} belum terpetakan di Dashboard"
                .(isset($h['siap']) ? ", {$h['siap']} siap ditulis (uji, tidak disimpan)" : ", {$h['fakta_baru']} fakta baru, {$h['dinolkan']} dinolkan (tidak ada lagi di Dashboard), {$h['header_baru']} header baru, {$h['alias_baru']} alias baru").'.');
            if (! isset($h['siap'])) {
                SalinanBezetting::catatBerhasil($p, $h);
                $this->line('   selisih total salinan vs Dashboard: '.(count($h['selisih']) ? count($h['selisih']).' jabatan × jenjang' : 'tidak ada'));
                foreach (array_slice($h['selisih'], 0, 10) as $s) {
                    $this->line("   - {$s['jabatan']} {$s['jenjang']}: Dashboard {$s['dashboard']}, salinan {$s['salinan']}");
                }
            }
            $this->line('   tak cocok: '.array_sum($h['tak_cocok']).' baris');
            foreach (array_slice($h['tak_cocok'], 0, 20, true) as $k => $n) {
                $this->line("   - ({$n}×) {$k}");
            }
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
