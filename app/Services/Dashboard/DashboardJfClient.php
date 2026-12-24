<?php

namespace App\Services\Dashboard;

use App\Services\Pusbin\ApiConnections;
use App\Services\Pusbin\PusbinKonfigurasiException;
use Throwable;

/**
 * Klien GET /api/v1/jf/bezetting Dashboard (DSB-05, kontrak INTEGRASI.md A6): jumlah ASN JF per instansi × kelompok jabatan × jenjang
 * × jenis ASN dengan kode baku, dibaca berhalaman lewat kursor after_id. Alamat, token, timeout, dan saklar dari koneksi `pusbin`
 * di menu Integrasi (Paket Integrasi DSB v2: ApiConnections::koneksi/http/catat). Tidak menulis data selain log panggilan.
 */
class DashboardJfClient
{
    public const ENDPOINT = '/api/v1/jf/bezetting';

    private const BATAS = 500;

    private const MAKS_HALAMAN = 10000;

    public function aktif(): bool
    {
        return ApiConnections::aktif('pusbin');
    }

    /**
     * Ambil seluruh baris untuk satu instansi pembina (kode baku referensi `instansi-pembina`).
     *
     * @return array{per: ?string, sumber: ?string, belum_terpetakan: int, belum_terpetakan_jumlah: int,
     *     baris: array<int, array{instansi_siasn_id: ?string, instansi_nama: ?string, kel_jabatan_siasn_id: ?string, kel_jabatan_nama: ?string,
     *     jenjang_kode: ?string, jenjang_nama: ?string, jenis_asn: ?string, jumlah: ?int, terpetakan: bool}>}
     */
    public function ambil(string $pembinaKode, ?string $per = null): array
    {
        try {
            $koneksi = ApiConnections::koneksi('pusbin');
        } catch (PusbinKonfigurasiException) {
            throw new DashboardJfException('Koneksi Dashboard belum aktif. Atur alamat dan token di menu Integrasi, lalu aktifkan koneksinya.');
        }

        $baris = [];
        $meta = [];
        $perDiterima = null;
        $afterId = null;
        $halaman = 0;

        do {
            $query = array_filter(['per' => $per, 'instansi_pembina_kode' => $pembinaKode, 'after_id' => $afterId, 'limit' => self::BATAS], fn ($v) => $v !== null && $v !== '');
            $mulai = microtime(true);
            try {
                $res = ApiConnections::http('pusbin')->get(self::ENDPOINT, $query);
            } catch (Throwable $e) {
                ApiConnections::catat($koneksi, 'GET', self::ENDPOINT, 0, $mulai, 'tidak terhubung');
                throw new DashboardJfException('Tidak dapat menghubungi API Dashboard: '.$e->getMessage(), 0, $e);
            }
            ApiConnections::catat($koneksi, 'GET', self::ENDPOINT, $res->status(), $mulai, $res->successful() ? null : "HTTP {$res->status()}");
            if (in_array($res->status(), [401, 403], true)) {
                throw new DashboardJfException("API Dashboard menolak akses (HTTP {$res->status()}). Periksa token koneksi Dashboard di menu Integrasi dan izin baca jf-agregat.");
            }
            if ($res->status() === 404) {
                throw new DashboardJfException($per
                    ? "Dashboard belum memiliki snapshot bezetting pada atau sebelum {$per}."
                    : 'Endpoint bezetting tidak ditemukan (HTTP 404). Periksa alamat dasar koneksi Dashboard di menu Integrasi.');
            }
            if (! $res->successful()) {
                throw new DashboardJfException("API Dashboard gagal (HTTP {$res->status()}).");
            }

            $json = (array) $res->json();
            $data = $json['data'] ?? null;
            if (! is_array($data)) {
                throw new DashboardJfException('Respons API Dashboard tidak memuat field "data" berisi daftar. Periksa alamat dasar koneksi Dashboard di menu Integrasi.');
            }
            $meta = (array) ($json['meta'] ?? []);
            $perDiterima ??= is_string($json['per'] ?? null) ? $json['per'] : null;

            foreach ($data as $r) {
                $r = (array) $r;
                $jumlah = $r['jumlah'] ?? null;
                $baris[] = [
                    'instansi_siasn_id' => $this->teks($r['instansi_siasn_id'] ?? null), 'instansi_nama' => $this->teks($r['instansi_nama'] ?? null),
                    'kel_jabatan_siasn_id' => $this->teks($r['kel_jabatan_siasn_id'] ?? null), 'kel_jabatan_nama' => $this->teks($r['kel_jabatan_nama'] ?? null),
                    'jenjang_kode' => $this->teks($r['jenjang_kode'] ?? null), 'jenjang_nama' => $this->teks($r['jenjang_nama'] ?? null),
                    'jenis_asn' => $this->teks($r['jenis_asn'] ?? null), 'jumlah' => is_numeric($jumlah) ? (int) round((float) $jumlah) : null,
                    'disamarkan' => (bool) ($r['disamarkan'] ?? false), 'terpetakan' => (bool) ($r['terpetakan'] ?? true),
                ];
            }

            $lanjut = (bool) ($meta['has_more'] ?? false) && filled($meta['next_after_id'] ?? null) && $data !== [];
            if ($lanjut && (string) $meta['next_after_id'] === (string) $afterId) {
                throw new DashboardJfException('Kursor halaman API Dashboard tidak bergerak (next_after_id sama); penarikan dihentikan.');
            }
            $afterId = $meta['next_after_id'] ?? null;
        } while ($lanjut && ++$halaman < self::MAKS_HALAMAN);

        return [
            'per' => $perDiterima, 'sumber' => $meta['sumber'] ?? null,
            'belum_terpetakan' => (int) ($meta['belum_terpetakan'] ?? 0), 'belum_terpetakan_jumlah' => (int) ($meta['belum_terpetakan_jumlah'] ?? 0),
            'baris' => $baris,
        ];
    }

    private function teks(mixed $v): ?string
    {
        return $v === null || $v === '' ? null : trim((string) $v);
    }
}
