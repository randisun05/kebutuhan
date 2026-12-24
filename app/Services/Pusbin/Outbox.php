<?php

namespace App\Services\Pusbin;

use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use Illuminate\Support\Facades\DB;

/**
 * Outbox kiriman ke DSB (A4: setiap kiriman keluar punya jejak, dapat dikirim ulang dari konsol).
 *  - antrekan(dataset): ambil perubahan dari SumberDataset sejak kursor → baris outbox (≤500 item per baris) → kursor maju.
 *  - tambah(dataset, items, kunci): antrekan item langsung (mis. referensi-usulan).
 *  - kirim(baris): satu permintaan; jadwal ulang 1, 5, 15, 30, 60, 120, 240, 480 menit untuk gagal sementara; sesudah
 *    MAKS_PERCOBAAN tetap dicoba sekali sehari dengan peringatan (2.3.0), sehingga gangguan panjang pulih tanpa kirim ulang manual.
 */
class Outbox
{
    /** @var array<int, int> menit */
    public const JEDA_MENIT = [1, 5, 15, 30, 60, 120, 240, 480];

    /** Batas jadwal rapat; sesudahnya sekali sehari. */
    public const MAKS_PERCOBAAN = 9;

    public const JEDA_HARIAN_MENIT = 1440;

    public const MAKS_HALAMAN_SEKALI_ANTRE = 200;

    public function __construct(private PusbinClient $client) {}

    /** @return int jumlah baris outbox baru */
    public function antrekan(IntegrasiDataset $ds): int
    {
        $sumber = $ds->sumber();
        $batas = max(1, min(PusbinClient::BATAS, (int) $ds->ukuran_batch));
        $baru = 0;
        for ($i = 0; $i < self::MAKS_HALAMAN_SEKALI_ANTRE; $i++) {
            $kursorLama = $ds->kursor;
            $hasil = $sumber->ambilPerubahan($kursorLama, $batas);
            if ($hasil->items === []) {
                if ($hasil->kursor !== null && $hasil->kursor !== $kursorLama) {
                    $ds->forceFill(['kursor' => $hasil->kursor])->save();   // halaman tersaring habis tetapi kursor maju: lanjut, jangan macet

                    continue;
                }
                break;
            }
            DB::transaction(function () use ($ds, $hasil, $batas, &$baru) {
                foreach (array_chunk(array_values($hasil->items), $batas) as $potongan) {
                    $baris = IntegrasiOutbox::firstOrCreate(
                        ['idempotency_key' => PusbinClient::ringkasKunci($ds->kode.':'.sha1(json_encode($potongan).'|'.$hasil->kursor))],   // isi dan kursor sama = kiriman sama; isi yang KEMBALI ke nilai lama (A, B, A) punya kursor baru = dikirim lagi
                        ['dataset' => $ds->kode, 'payload' => ['items' => $potongan], 'jumlah_item' => count($potongan), 'status' => 'menunggu'],
                    );
                    $baru += (int) $baris->wasRecentlyCreated;
                }
                $ds->forceFill(['kursor' => $hasil->kursor])->save();
            });
            if ($hasil->kursor === null || $hasil->kursor === $kursorLama) {
                break;                                                    // selesai, atau sumber tidak memajukan kursor (cegah putaran tanpa akhir)
            }
        }

        return $baru;
    }

    /** @param  array<int, array<string, mixed>>  $items */
    public function tambah(string $dataset, array $items, string $kunci): int
    {
        $baru = 0;
        foreach (array_chunk(array_values($items), PusbinClient::BATAS) as $n => $potongan) {
            $baris = IntegrasiOutbox::firstOrCreate(['idempotency_key' => PusbinClient::ringkasKunci("{$kunci}:{$n}")],
                ['dataset' => $dataset, 'payload' => ['items' => $potongan], 'jumlah_item' => count($potongan), 'status' => 'menunggu']);
            $baru += (int) $baris->wasRecentlyCreated;
        }

        return $baru;
    }

    /** Baris yang waktunya dikirim (menunggu, atau gagal sementara yang jadwalnya tiba). */
    public function jatuhTempo(?string $dataset = null)
    {
        return IntegrasiOutbox::whereIn('status', IntegrasiOutbox::STATUS_TERBUKA)
            ->whereNull('diselesaikan_pada')                      // ditandai selesai = ditutup sengaja: tidak dicoba lagi otomatis
            ->where(fn ($q) => $q->whereNull('jadwal_berikut')->orWhere('jadwal_berikut', '<=', now()))
            ->when($dataset, fn ($q) => $q->where('dataset', $dataset))
            ->orderBy('id');
    }

    public function kirim(IntegrasiOutbox $baris): IntegrasiOutbox
    {
        $ds = IntegrasiDataset::where('kode', $baris->dataset)->first();
        try {
            ApiConnections::koneksi('pusbin');
        } catch (PusbinKonfigurasiException $e) {
            // Koneksi belum diatur/nonaktif: baris dibiarkan menunggu (bukan ditolak) dan terkirim sendiri setelah koneksi diatur.
            $baris->forceFill(['galat_terakhir' => $e->getMessage()])->save();

            return $baris;
        }
        $baris->percobaan = min(65535, $baris->percobaan + 1);
        try {
            $hasil = $this->client->kirimSatu($baris->dataset, $baris->payload['items'] ?? [], $baris->idempotency_key);
        } catch (PusbinTidakTersedia $e) {
            $habis = $baris->percobaan >= self::MAKS_PERCOBAAN;
            $tunggu = $habis ? 60 * self::JEDA_HARIAN_MENIT : ($e->tungguDetik ?? 60 * self::JEDA_MENIT[$baris->percobaan - 1]);
            $baris->fill(['status' => 'gagal', 'galat_terakhir' => $e->getMessage().($habis ? " (sudah {$baris->percobaan} kali gagal: dicoba lagi sekali sehari, periksa penyebabnya)" : ''),
                'jadwal_berikut' => now()->addSeconds($tunggu)])->save();
            $ds?->forceFill(['terakhir_galat' => mb_substr($e->getMessage(), 0, 500)])->save();

            return $baris;
        } catch (PusbinKonfigurasiException $e) {
            $baris->fill(['status' => 'ditolak', 'galat_terakhir' => $e->getMessage(), 'jadwal_berikut' => null])->save();
            $ds?->forceFill(['terakhir_galat' => mb_substr($e->getMessage(), 0, 500)])->save();

            return $baris;
        }

        $baris->fill([
            'status' => $hasil->bersih() ? 'terkirim' : 'sebagian', 'diterima' => $hasil->diterima, 'ditolak' => $hasil->ditolak,
            'galat_terakhir' => $hasil->bersih() ? null : json_encode(array_slice($hasil->galat, 0, 20), JSON_UNESCAPED_UNICODE),
            'terkirim_pada' => now(), 'jadwal_berikut' => null,
        ])->save();
        $ds?->forceFill(['terakhir_berhasil_pada' => now(), 'terakhir_galat' => $hasil->bersih() ? null : "{$hasil->ditolak} item ditolak DSB (lihat outbox #{$baris->id})"])->save();

        return $baris;
    }

    /**
     * Siapkan ulang baris untuk dikirim (tombol "Kirim ulang").
     * Baris `ditolak`/`sebagian` SUDAH dijawab DSB: dengan Idempotency-Key yang sama DSB hanya me-replay jawaban lama (A6), jadi
     * diberi kunci baru `<kunci asal>:u<n>` agar diproses ulang (mis. setelah penyebab penolakan diperbaiki di DSB). Baris `gagal`
     * (jaringan/server, belum tentu sampai) tetap memakai kunci lama agar tidak tercatat ganda. Item yang ditolak karena isinya
     * tetap harus diperbaiki di sumber dan dikirim dengan versi naik.
     */
    public function siapkanUlang(IntegrasiOutbox $baris): void
    {
        if (in_array($baris->status, ['ditolak', 'sebagian'], true)) {
            $asal = PusbinClient::ringkasKunci(preg_replace('/:u\d+$/', '', $baris->idempotency_key));   // baris lama berkunci > 94 ikut diringkas
            $n = preg_match('/:u(\d+)$/', $baris->idempotency_key, $m) ? (int) $m[1] + 1 : 1;
            $baris->idempotency_key = PusbinClient::ringkasKunci("$asal:u$n", PusbinClient::MAKS_KUNCI);
        }
        // Kirim ulang disengaja membuka kembali baris yang tadinya ditandai selesai (riwayat catatan dibersihkan; status baru dimulai).
        $baris->fill(['status' => 'menunggu', 'percobaan' => 0, 'jadwal_berikut' => null, 'diselesaikan_pada' => null, 'diselesaikan_oleh' => null, 'catatan_selesai' => null])->save();
    }

    /** Catatan alasan minimal ini (huruf) agar tanda selesai tidak asal-asalan. */
    public const MIN_HURUF_CATATAN = 10;

    public static function catatanCukup(string $catatan): bool
    {
        return preg_match_all('/\p{L}/u', $catatan) >= self::MIN_HURUF_CATATAN;
    }

    /**
     * Tutup peringatan baris `sebagian`/`gagal` dengan sengaja (DSB-M5): baris TIDAK dihapus, status TIDAK diubah, dan TIDAK dikirim ulang.
     * Hanya mengisi penanda (waktu, siapa, catatan alasan). Baris yang ditandai tidak dihitung di peringatan integrasi:cek dan tidak dicoba lagi otomatis.
     *
     * @throws \InvalidArgumentException status tidak boleh ditandai, sudah ditandai, atau catatan kurang
     */
    public function tandaiSelesai(IntegrasiOutbox $baris, string $catatan, string $oleh): IntegrasiOutbox
    {
        $catatan = trim($catatan);
        if (! in_array($baris->status, IntegrasiOutbox::STATUS_BOLEH_SELESAI, true)) {
            throw new \InvalidArgumentException('Hanya baris berstatus sebagian atau gagal yang bisa ditandai selesai.');
        }
        if ($baris->ditandaiSelesai()) {
            throw new \InvalidArgumentException('Baris ini sudah ditandai selesai.');
        }
        if (! self::catatanCukup($catatan)) {
            throw new \InvalidArgumentException('Catatan alasan wajib diisi, minimal '.self::MIN_HURUF_CATATAN.' huruf.');
        }
        $baris->forceFill(['diselesaikan_pada' => now(), 'diselesaikan_oleh' => mb_substr($oleh, 0, 100), 'catatan_selesai' => mb_substr($catatan, 0, 500)])->save();

        return $baris;
    }
}
