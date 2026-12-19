<?php

namespace App\Console\Commands;

use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Console\Command;
use Throwable;

/**
 * Tambahan KEB (KEB-04): rekonsiliasi harian kiriman ke Dashboard. Membandingkan catatan Dashboard (GET /api/v1/ingest/{dataset}/status)
 * dengan outbox SIMONKEB: jumlah item diterima harus sama, dan tidak boleh ada baris outbox yang tertahan.
 * Selisih dicatat di integrasi_dataset.terakhir_galat (tampil di menu Integrasi → Dataset kirim).
 */
class IntegrasiRekonsiliasi extends Command
{
    protected $signature = 'integrasi:rekonsiliasi {dataset?* : kode dataset (bawaan: semua dataset aktif)}';

    protected $description = 'Cocokkan jumlah item diterima Dashboard dengan outbox SIMONKEB per dataset';

    public function handle(PusbinClient $client): int
    {
        $kode = (array) $this->argument('dataset');
        $daftar = IntegrasiDataset::when($kode, fn ($q) => $q->whereIn('kode', $kode), fn ($q) => $q->where('aktif', true))->orderBy('kode')->get();
        $cocok = true;
        $ringkas = [];

        foreach ($daftar as $ds) {
            try {
                $dsb = $client->ambil("/api/v1/ingest/{$ds->kode}/status");
            } catch (Throwable $e) {
                $this->warn("{$ds->kode}: status Dashboard tidak dapat dibaca ({$e->getMessage()}).");
                $cocok = false;
                $ringkas[] = "{$ds->kode} status DSB tidak terbaca";

                continue;
            }
            $outbox = IntegrasiOutbox::where('dataset', $ds->kode);
            $diterimaKeb = (int) (clone $outbox)->whereIn('status', ['terkirim', 'sebagian'])->sum('diterima');
            $tertahan = (clone $outbox)->whereNotIn('status', ['terkirim', 'sebagian'])->count();
            $diterimaDsb = (int) ($dsb['item_diterima_total'] ?? 0);

            $catatan = [];
            if ($diterimaDsb !== $diterimaKeb) {
                $catatan[] = "item diterima menurut Dashboard {$diterimaDsb}, menurut outbox {$diterimaKeb}";
            }
            if ($tertahan > 0) {
                $catatan[] = "{$tertahan} baris outbox belum terkirim";
            }
            if ($catatan === []) {
                $this->info("{$ds->kode}: cocok ({$diterimaKeb} item diterima).");
                $ringkas[] = "{$ds->kode} {$diterimaDsb} = {$diterimaKeb}";

                continue;
            }
            $cocok = false;
            $ringkas[] = "{$ds->kode} DSB {$diterimaDsb} <> KEB {$diterimaKeb}";
            $pesan = 'Rekonsiliasi '.now()->format('Y-m-d').': '.implode('; ', $catatan).'.';
            $ds->forceFill(['terakhir_galat' => mb_substr($pesan, 0, 500)])->save();
            $this->warn("{$ds->kode}: {$pesan}");
        }

        Paket::catatRekonsiliasi($cocok, 'dataset '.($ringkas === [] ? 'tidak ada yang aktif' : implode(', ', $ringkas)));

        return $cocok ? self::SUCCESS : self::FAILURE;
    }
}
