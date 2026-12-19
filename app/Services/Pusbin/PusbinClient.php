<?php

namespace App\Services\Pusbin;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Klien API DSB (PUSBIN) v2. Koneksi dari tabel api_connections (kunci "pusbin"), bukan .env.
 *
 * - kirim(): memecah per 500 item (batas DSB), Idempotency-Key per potongan ("<kunci>:<n>"), aman dikirim ulang.
 * - kirimSatu(): satu permintaan dengan kunci persis (dipakai outbox: satu baris outbox = satu permintaan).
 * - ambil(): GET berkursor (A6) satu halaman.
 * - Membedakan gagal SEMENTARA (jaringan, 5xx, 429, 401/403 → PusbinTidakTersedia) dari PERMANEN (404, 409 konflik kunci
 *   idempoten (T-18), koneksi belum diatur → PusbinKonfigurasiException). 401/403 sementara (keputusan pengguna 2026-11-30, T-19): token/izin bisa sedang diganti atau
 *   dipulihkan di DSB, jadi baris dijadwal ulang dengan jeda bertahap sampai batas percobaan, bukan langsung ditolak.
 *   422 / rejected > 0 bukan exception: dilaporkan di HasilKirim::$galat dengan nomor item global.
 */
class PusbinClient
{
    public const BATAS = 500;

    /** Batas header Idempotency-Key di DSB. */
    public const MAKS_KUNCI = 100;

    /** Panjang maks kunci dasar: sisa 6 karakter untuk sufiks kirim ulang ":u<n>". */
    public const MAKS_KUNCI_DASAR = 94;

    /**
     * Kunci yang muat di header DSB tanpa bertabrakan: kunci panjang diringkas menjadi awalan + "~" + 16 heksa sha256 kunci utuh
     * (bukan dipotong polos, yang membuat dua kunci berawalan sama menjadi satu dan DSB me-replay jawaban kiriman lain).
     */
    public static function ringkasKunci(string $kunci, int $maks = self::MAKS_KUNCI_DASAR): string
    {
        if (strlen($kunci) <= $maks) {
            return $kunci;
        }

        return mb_strcut($kunci, 0, $maks - 17).'~'.substr(hash('sha256', $kunci), 0, 16);
    }

    /** Percobaan ulang cepat dalam satu panggilan, hanya untuk koneksi putus (5xx/429 dijadwal ulang lewat outbox). */
    public int $ulangCepat = 2;

    public int $jedaMs = 500;

    /** @param  string  $kunci  kunci baris api_connections (bawaan "pusbin"). String, bukan model, agar aman di-resolve container. */
    public function __construct(private string $kunci = 'pusbin') {}

    /** @param  array<int, array<string, mixed>>  $items */
    public function kirim(string $dataset, array $items, ?string $kunci = null, int $batas = self::BATAS): HasilKirim
    {
        $hasil = new HasilKirim;
        $kunci ??= $dataset.':'.sha1((string) json_encode($items));
        $batas = max(1, min(self::BATAS, $batas));
        foreach (array_chunk(array_values($items), $batas) as $n => $potongan) {
            $satu = $this->kirimSatu($dataset, $potongan, self::ringkasKunci("{$kunci}:{$n}"));
            $hasil->kiriman++;
            $hasil->diterima += $satu->diterima;
            $hasil->ditolak += $satu->ditolak;
            $hasil->diabaikan += $satu->diabaikan;
            foreach ($satu->galat as $g) {
                $g['item'] += $n * $batas;
                $hasil->galat[] = $g;
            }
        }

        return $hasil;
    }

    /** @param  array<int, array<string, mixed>>  $items  maks 500 */
    public function kirimSatu(string $dataset, array $items, string $kunci): HasilKirim
    {
        $res = $this->panggil('POST', "/api/v1/ingest/{$dataset}", ['items' => array_values($items)], ['Idempotency-Key' => self::ringkasKunci($kunci, self::MAKS_KUNCI)]);
        $hasil = new HasilKirim;
        $hasil->kiriman = 1;
        $hasil->diterima = (int) $res->json('accepted', 0);
        $hasil->ditolak = (int) $res->json('rejected', $res->status() === 422 ? count($items) : 0);
        $hasil->diabaikan = (int) $res->json('ignored', 0);   // 1.8.0; DSB lama tidak mengirimnya = 0
        foreach ((array) $res->json('errors', []) as $e) {
            $hasil->galat[] = ['item' => (int) ($e['item'] ?? 0), 'field' => (string) ($e['field'] ?? ''), 'message' => (string) ($e['message'] ?? '')];
        }

        return $hasil;
    }

    /** GET satu halaman (mis. /api/v1/referensi/jenjang?after_id=0). @return array<string, mixed> */
    public function ambil(string $path, array $query = []): array
    {
        $res = $this->panggil('GET', $path, $query);
        if ($res->status() === 422) {
            throw new PusbinKonfigurasiException('DSB menolak parameter: '.($res->json('message') ?? ''));
        }

        return (array) $res->json();
    }

    /** @return array<string, mixed> {ok, client, datasets, time} */
    public function ping(): array
    {
        return $this->ambil('/api/v1/ping');
    }

    private function panggil(string $method, string $path, array $data = [], array $headers = []): Response
    {
        $koneksi = ApiConnections::koneksi($this->kunci);
        $mulai = microtime(true);
        try {
            $req = ApiConnections::http($koneksi->key)->withHeaders($headers)
                ->retry($this->ulangCepat + 1, $this->jedaMs, fn ($e) => $e instanceof ConnectionException, false);   // posisional: jalan di Laravel 9-12
            $res = $method === 'GET' ? $req->get($path, $data) : $req->post($path, $data);
        } catch (ConnectionException $e) {
            ApiConnections::catat($koneksi, $method, $path, 0, $mulai, 'tidak terhubung');
            throw new PusbinTidakTersedia('DSB tidak terjangkau: '.$e->getMessage(), null, $e);
        }
        ApiConnections::catat($koneksi, $method, $path, $res->status(), $mulai, $res->successful() ? null : (string) ($res->json('message') ?? ''));

        return match (true) {
            $res->successful(), $res->status() === 422 => $res,
            $res->status() === 429 => throw new PusbinTidakTersedia('DSB membatasi laju (429).', ((int) $res->header('Retry-After')) ?: 60),
            $res->serverError() => throw new PusbinTidakTersedia("DSB galat {$res->status()}."),
            in_array($res->status(), [401, 403], true) => throw new PusbinTidakTersedia("DSB menolak otorisasi: HTTP {$res->status()} ".($res->json('message') ?? '')
                .' (periksa token/izin klien di menu Integrasi; dicoba ulang otomatis).'),
            // T-18: kunci sama dipakai untuk isi berbeda. Permanen (mengulang dengan kunci sama selalu 409); Kirim ulang memberi kunci baru.
            $res->status() === 409 => throw new PusbinKonfigurasiException('DSB menolak: konflik kunci idempoten (HTTP 409). '.($res->json('message') ?? '')),
            default => throw new PusbinKonfigurasiException("DSB menolak: HTTP {$res->status()} ".($res->json('message') ?? '')),
        };
    }
}
