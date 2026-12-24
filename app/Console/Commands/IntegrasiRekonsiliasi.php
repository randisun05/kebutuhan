<?php

namespace App\Console\Commands;

use App\Models\IntegrasiDataset;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\Rekonsiliasi;
use App\Support\Waktu;
use Illuminate\Console\Command;
use Throwable;

/**
 * Tambahan KEB (KEB-04): rekonsiliasi harian kiriman ke Dashboard. Membandingkan catatan Dashboard (GET /api/v1/ingest/{dataset}/status)
 * dengan outbox SIMONKEB: item yang diterima 30 hari terakhir tidak boleh kurang dari outbox, dan tidak boleh ada
 * baris outbox yang tertahan (aturan di App\Services\Pusbin\Rekonsiliasi).
 * Selisih dicatat di integrasi_dataset.terakhir_galat (tampil di menu Integrasi → Dataset kirim).
 */
class IntegrasiRekonsiliasi extends Command
{
    protected $signature = 'integrasi:rekonsiliasi {dataset?* : kode dataset (bawaan: semua dataset aktif)}';

    protected $description = 'Cocokkan jumlah item diterima Dashboard dengan outbox SIMONKEB per dataset';

    public function handle(Rekonsiliasi $rekonsiliasi): int
    {
        $kode = (array) $this->argument('dataset');
        $daftar = IntegrasiDataset::when($kode, fn ($q) => $q->whereIn('kode', $kode), fn ($q) => $q->where('aktif', true))->orderBy('kode')->get();
        $cocok = true;
        $ringkas = [];

        foreach ($daftar as $ds) {
            try {
                $r = $rekonsiliasi->periksa($ds->kode);
            } catch (Throwable $e) {
                $this->warn("{$ds->kode}: status Dashboard tidak dapat dibaca ({$e->getMessage()}).");
                $cocok = false;
                $ringkas[] = "{$ds->kode} status DSB tidak terbaca";

                continue;
            }
            if ($r['cocok']) {
                // Selisih rekonsiliasi sebelumnya sudah tidak berlaku; galat lain (kirim/susun) dibiarkan.
                if (str_starts_with((string) $ds->terakhir_galat, 'Rekonsiliasi ')) {
                    $ds->forceFill(['terakhir_galat' => null])->save();
                }
                $this->info("{$ds->kode}: cocok ({$r['aplikasi']} item diterima, {$r['hari']} hari terakhir).");
                $ringkas[] = "{$ds->kode} DSB {$r['dsb']}, KEB {$r['aplikasi']}";

                continue;
            }
            $cocok = false;
            $ringkas[] = "{$ds->kode} DSB {$r['dsb']}, KEB {$r['aplikasi']}";
            $pesan = 'Rekonsiliasi '.Waktu::kini()->format('Y-m-d').': '.implode('; ', $r['catatan']).'.';
            $ds->forceFill(['terakhir_galat' => mb_substr($pesan, 0, 500)])->save();
            $this->warn("{$ds->kode}: {$pesan}");
        }

        Paket::catatRekonsiliasi($cocok, 'dataset '.($ringkas === [] ? 'tidak ada yang aktif' : implode(', ', $ringkas)));

        return $cocok ? self::SUCCESS : self::FAILURE;
    }
}
