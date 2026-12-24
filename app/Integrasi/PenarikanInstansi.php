<?php

namespace App\Integrasi;

use App\Integrasi\Sumber\KebutuhanJf;
use App\Integrasi\Sumber\RekomendasiJf;
use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Outbox;

/**
 * Alias dilepas atau dipindah: data yang pernah dikirim untuk kode instansi itu tetapi kini tidak lagi dihasilkan oleh alias mana pun
 * ditarik dari Dashboard. `kebutuhan-jf` dicabut dengan `nilai: null` (riwayatnya tetap ada di Dashboard), `rekomendasi-jf` dihapus
 * (kontrak 1.9.0). Yang pernah dikirim dibaca dari outbox, jadi hanya data yang benar-benar sudah dikirim yang ditarik.
 */
class PenarikanInstansi
{
    private const KUNCI = [
        'kebutuhan-jf' => ['instansi_siasn_id', 'kel_jabatan_siasn_id', 'jenjang_kode', 'sumber_kebutuhan_kode'],
        'rekomendasi-jf' => ['instansi_siasn_id', 'kel_jabatan_siasn_id', 'instansi_pembina_kode'],
    ];

    public function __construct(private Outbox $outbox, private KebutuhanJf $kebutuhan, private RekomendasiJf $rekomendasi) {}

    /** @return int jumlah item yang ditarik */
    public function tarik(string $kodeInstansi): int
    {
        $kode = mb_strtolower($kodeInstansi);
        $aktif = ['kebutuhan-jf' => $this->kebutuhan->kunciAktif($kode), 'rekomendasi-jf' => $this->rekomendasi->kunciAktif($kode)];
        $jumlah = 0;
        foreach (self::KUNCI as $dataset => $kolom) {
            $items = [];
            foreach (array_diff_key($this->pernahDikirim($dataset, $kolom, $kode), array_flip($aktif[$dataset])) as $i) {
                $kunci = array_intersect_key($i, array_flip($kolom));
                $versi = max(now()->getTimestamp(), (int) $i['versi'] + 1);
                $items[] = $kunci + ($dataset === 'kebutuhan-jf'
                    ? ['nilai' => null, 'tanggal_data' => max(now()->toDateString(), (string) ($i['tanggal_data'] ?? '')), 'versi' => $versi]
                    : ['versi' => $versi, 'dihapus' => true]);
            }
            if ($items) {
                $this->outbox->tambah($dataset, $items, "tarik:{$dataset}:".sha1(json_encode($items)));
                $jumlah += count($items);
            }
        }

        return $jumlah;
    }

    /** Item terakhir per kunci yang pernah masuk outbox dan belum ditarik. */
    private function pernahDikirim(string $dataset, array $kolom, string $kode): array
    {
        $ada = [];
        IntegrasiOutbox::where('dataset', $dataset)->whereRaw('LOWER(payload) LIKE ?', ['%"'.addcslashes($kode, '%_\\').'"%'])
            ->select(['id', 'payload'])->lazyById(50)->each(function (IntegrasiOutbox $o) use (&$ada, $kolom, $kode) {
                foreach ($o->payload['items'] ?? [] as $i) {
                    if (mb_strtolower((string) ($i['instansi_siasn_id'] ?? '')) === $kode) {
                        $ada[mb_strtolower(implode('|', array_map(fn ($k) => (string) ($i[$k] ?? ''), $kolom)))] = $i;
                    }
                }
            });

        return array_filter($ada, fn ($i) => empty($i['dihapus']) && (! array_key_exists('nilai', $i) || $i['nilai'] !== null));
    }
}
