<?php

namespace App\Services\Dashboard;

use App\Models\Instansi;
use App\Services\Pusbin\ApiConnections;
use App\Services\Pusbin\PusbinKonfigurasiException;
use Illuminate\Http\Client\ConnectionException;

/**
 * Baca-tembus daftar pegawai JF MASN satu instansi dari Dashboard (GET /api/v1/jf/daftar, scope `jf-detail`).
 * Data hanya lewat memori untuk satu permintaan: tidak disimpan di database, log, maupun cache KEB.
 * Log panggilan hanya mencatat path tetap (tanpa NIP dan tanpa nilai filter).
 */
class DaftarJfService
{
    public const PATH = '/api/v1/jf/daftar';

    public const BATAS = 25;

    /** @return array{status: string, pesan: string, data: array<int, array<string, mixed>>, berikut: ?int} */
    public function halaman(Instansi $instansi, ?string $jabatanSiasnId = null, ?string $jenjangKode = null, int $afterId = 0): array
    {
        if (blank($instansi->siasn_instansi_id)) {
            return $this->kosong('tanpa_id', 'Instansi ini belum punya ID Instansi SIASN, sehingga Dashboard tidak dapat dicocokkan.');
        }
        try {
            $koneksi = ApiConnections::koneksi('pusbin');
        } catch (PusbinKonfigurasiException) {
            return $this->kosong('belum_aktif', 'Belum tersambung ke Dashboard (menu Integrasi).');
        }

        $mulai = microtime(true);
        try {
            $res = ApiConnections::http('pusbin')->get(self::PATH, array_filter([
                'instansi_siasn_id' => $instansi->siasn_instansi_id, 'jabatan_siasn_id' => $jabatanSiasnId, 'jenjang_kode' => $jenjangKode,
                'after_id' => $afterId ?: null, 'limit' => self::BATAS,
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (ConnectionException) {
            ApiConnections::catat($koneksi, 'GET', self::PATH, 0, $mulai, 'tidak terhubung');

            return $this->kosong('gangguan', 'Dashboard sedang tidak bisa diakses. Coba lagi nanti.');
        }
        ApiConnections::catat($koneksi, 'GET', self::PATH, $res->status(), $mulai, $res->successful() ? null : 'ditolak');

        return match (true) {
            $res->successful() => [
                'status' => 'ok', 'pesan' => '',
                'data' => collect((array) $res->json('data', []))->map(fn ($r) => [
                    'nip' => (string) ($r['nip'] ?? ''), 'nama' => (string) ($r['nama'] ?? ''), 'jabatan' => $r['jabatan'] ?? null,
                    'jenjang' => $r['jenjang'] ?? null, 'status' => $r['status'] ?? null,
                ])->all(),
                'berikut' => $res->json('meta.has_more') ? (int) $res->json('meta.next_after_id') : null,
            ],
            in_array($res->status(), [401, 403], true) => $this->kosong('belum_aktif', 'Dashboard belum memberi izin daftar pegawai kepada SIMONKEB.'),
            $res->status() === 429 => $this->kosong('batas', 'Batas pembukaan daftar di Dashboard tercapai. Coba lagi nanti.'),
            default => $this->kosong('gangguan', 'Dashboard sedang tidak bisa diakses. Coba lagi nanti.'),
        };
    }

    private function kosong(string $status, string $pesan): array
    {
        return ['status' => $status, 'pesan' => $pesan, 'data' => [], 'berikut' => null];
    }
}
