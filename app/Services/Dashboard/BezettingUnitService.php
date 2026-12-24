<?php

namespace App\Services\Dashboard;

use App\Models\Instansi;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Salin agregat bezetting JF per unit kerja SIASN dari Dashboard (GET /api/v1/jf/bezetting-unit, scope jf-agregat-unit).
 * Hanya angka agregat (instansi, unor, jabatan, jenjang, jumlah); tanpa NIP/nama (ADR-0005). Dashboard mewajibkan instansi_siasn_id,
 * jadi penarikan per instansi KEB yang ber-ID SIASN. Satu instansi diganti dalam satu transaksi hanya bila SELURUH halamannya berhasil
 * ditarik; angka yang disamarkan (izin hanya jf-agregat) menggagalkan penarikan, tidak dijadikan 0; gagal sebagian mempertahankan salinan lama instansi itu. Batas laju (429) menghentikan putaran; sisanya tetap salinan lama.
 */
class BezettingUnitService
{
    private const ENDPOINT = '/api/v1/jf/bezetting-unit';

    private const MAKS_HALAMAN = 500;

    public function __construct(private PusbinClient $client) {}

    /**
     * @return array{instansi: int, baris: int, gagal: array<string, string>, terhenti: ?string}
     */
    public function tarik(?Instansi $hanya = null): array
    {
        $daftar = Instansi::where('is_active', true)->whereNotNull('siasn_instansi_id')->where('siasn_instansi_id', '!=', '')
            ->when($hanya, fn ($q) => $q->whereKey($hanya->id))->orderBy('id')->get(['id', 'nama', 'siasn_instansi_id']);

        $hasil = ['instansi' => 0, 'baris' => 0, 'gagal' => [], 'terhenti' => null];
        foreach ($daftar as $ins) {
            try {
                $hasil['baris'] += $this->tarikInstansi((string) $ins->siasn_instansi_id);
                $hasil['instansi']++;
            } catch (Throwable $e) {
                $hasil['gagal'][$ins->nama] = $e->getMessage();
                // laju terlampaui atau izin ditolak berlaku untuk semua instansi: hentikan putaran, sisanya tetap salinan lama
                if (preg_match('/\b(429|401|403)\b|otorisasi/', $e->getMessage())) {
                    $hasil['terhenti'] = $e->getMessage();
                    break;
                }
            }
        }

        return $hasil;
    }

    private function tarikInstansi(string $siasnId): int
    {
        $baris = [];
        $afterId = null;
        $waktu = now();
        for ($i = 0; $i < self::MAKS_HALAMAN; $i++) {
            $json = $this->client->ambil(self::ENDPOINT, array_filter(['instansi_siasn_id' => $siasnId, 'after_id' => $afterId, 'limit' => 500], fn ($v) => $v !== null));
            foreach ((array) ($json['data'] ?? []) as $r) {
                $r = (array) $r;
                if (! empty($r['disamarkan'])) {
                    throw new RuntimeException('Dashboard menyamarkan angka kecil per unit; beri klien SIMONKEB izin baca jf-agregat-unit');
                }
                $baris[] = [
                    'instansi_siasn_id' => $siasnId,
                    'unor_id' => $this->teks($r['unor_id'] ?? null, 64),
                    'unor_nama' => $this->teks($r['unor_nama'] ?? null, 255),
                    'tanpa_unit_kerja' => (bool) ($r['tanpa_unit_kerja'] ?? false) || blank($r['unor_id'] ?? null),
                    'kel_jabatan_siasn_id' => $this->teks($r['kel_jabatan_siasn_id'] ?? null, 64),
                    'jabatan_siasn_id' => $this->teks($r['jabatan_siasn_id'] ?? null, 64),
                    'jenjang_kode' => $this->teks($r['jenjang_kode'] ?? null, 16),
                    'jumlah' => is_numeric($r['jumlah'] ?? null) ? max(0, (int) $r['jumlah']) : 0,
                    'disalin_pada' => $waktu,
                ];
            }
            $meta = (array) ($json['meta'] ?? []);
            $berikut = $meta['next_after_id'] ?? null;
            if (! ($meta['has_more'] ?? false) || $berikut === null || (string) $berikut === (string) $afterId) {
                break;
            }
            $afterId = $berikut;
        }

        DB::transaction(function () use ($siasnId, $baris) {
            DB::table('bezetting_unit_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($siasnId)])->delete();
            foreach (array_chunk($baris, 500) as $potongan) {
                DB::table('bezetting_unit_dashboard')->insert($potongan);
            }
        });

        return count($baris);
    }

    private function teks(mixed $v, int $maks): ?string
    {
        return $v === null || $v === '' ? null : mb_substr((string) $v, 0, $maks);
    }
}
