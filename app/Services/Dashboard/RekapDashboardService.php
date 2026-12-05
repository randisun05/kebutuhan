<?php

namespace App\Services\Dashboard;

use App\Services\Pusbin\PusbinClient;
use Illuminate\Support\Facades\DB;

/**
 * KEB-06: salin rekap ukom dan pembinaan dari Dashboard (GET /api/v1/ukom/rekap, /api/v1/pembinaan/rekap; kontrak DSB-07).
 * Rekap dihitung ulang Dashboard sehingga diambil penuh (kursor after_id) lalu menggantikan salinan dalam satu transaksi.
 * Bila penarikan gagal di tengah, salinan lama dipertahankan. Kode instansi tidak dikenal tetap disimpan apa adanya.
 */
class RekapDashboardService
{
    /** jenis => [endpoint, tabel, kolom yang disalin] */
    public const JENIS = [
        'ukom' => ['/api/v1/ukom/rekap', 'rekap_ukom', ['instansi_siasn_id', 'instansi_nama', 'periode_ref', 'jenis_ujian_kode', 'daftar', 'batal', 'hadir', 'lulus', 'tidak_lulus', 'tingkat_lulus', 'terpetakan']],
        'pembinaan' => ['/api/v1/pembinaan/rekap', 'rekap_pembinaan', ['instansi_siasn_id', 'instansi_nama', 'kegiatan_diikuti', 'peserta_hadir', 'peserta_terdaftar', 'konsultasi', 'terakhir_dibina', 'terpetakan']],
    ];

    private const MAKS_HALAMAN = 2000;

    public function __construct(private PusbinClient $client) {}

    /** @return int jumlah baris salinan baru */
    public function tarik(string $jenis): int
    {
        [$endpoint, $tabel, $kolom] = self::JENIS[$jenis];
        $baris = [];
        $afterId = null;
        $waktu = now();
        for ($i = 0; $i < self::MAKS_HALAMAN; $i++) {
            $json = $this->client->ambil($endpoint, array_filter(['after_id' => $afterId, 'limit' => 500], fn ($v) => $v !== null));
            foreach ((array) ($json['data'] ?? []) as $r) {
                $r = (array) $r;
                $baris[] = array_map(fn ($k) => $this->nilai($k, $r[$k] ?? null), array_combine($kolom, $kolom)) + ['disalin_pada' => $waktu];
            }
            $meta = (array) ($json['meta'] ?? []);
            $berikut = $meta['next_after_id'] ?? null;
            if (! ($meta['has_more'] ?? false) || $berikut === null || (string) $berikut === (string) $afterId) {
                break;
            }
            $afterId = $berikut;
        }

        DB::transaction(function () use ($tabel, $baris) {
            DB::table($tabel)->delete();
            foreach (array_chunk($baris, 500) as $potongan) {
                DB::table($tabel)->insert($potongan);
            }
        });

        return count($baris);
    }

    /** Ringkasan per instansi_siasn_id (huruf kecil) untuk halaman Perbandingan. */
    public function konteks(): array
    {
        $ukom = DB::table('rekap_ukom')->whereNotNull('instansi_siasn_id')
            ->selectRaw('LOWER(instansi_siasn_id) as k, SUM(hadir) as hadir, SUM(lulus) as lulus, COUNT(DISTINCT periode_ref) as periode')
            ->groupBy(DB::raw('LOWER(instansi_siasn_id)'))->get()->keyBy('k');
        $bina = DB::table('rekap_pembinaan')->whereNotNull('instansi_siasn_id')->get()->keyBy(fn ($r) => mb_strtolower($r->instansi_siasn_id));

        $hasil = [];
        foreach ($ukom->keys()->merge($bina->keys())->unique() as $k) {
            $u = $ukom->get($k);
            $b = $bina->get($k);
            $hasil[$k] = [
                'ukom' => $u ? ['hadir' => (int) $u->hadir, 'lulus' => (int) $u->lulus, 'periode' => (int) $u->periode,
                    'tingkat' => $u->hadir > 0 ? round($u->lulus * 100 / $u->hadir, 1) : null] : null,
                'pembinaan' => $b ? ['kegiatan' => (int) $b->kegiatan_diikuti, 'peserta' => (int) $b->peserta_hadir, 'konsultasi' => (int) $b->konsultasi,
                    'terakhir' => $b->terakhir_dibina] : null,
            ];
        }

        return $hasil;
    }

    /** Kartu Monitoring instansi: null bila rekap belum pernah disalin; `data` null bila instansi tanpa catatan. */
    public function untukInstansi(?string $siasnId): ?array
    {
        $disalin = $this->disalinPada();
        if (! array_filter($disalin)) {
            return null;
        }

        return [
            'ber_id' => filled($siasnId),
            'data' => filled($siasnId) ? ($this->konteks()[mb_strtolower($siasnId)] ?? null) : null,
            'disalin' => $disalin,
        ];
    }

    /** Kartu "dari ekosistem" di dashboard: jumlah seluruh instansi pada rekap (agregat); null bila rekap belum pernah disalin. */
    public function agregat(): ?array
    {
        $disalin = $this->disalinPada();
        if (! array_filter($disalin)) {
            return null;
        }
        $u = DB::table('rekap_ukom')->selectRaw('COALESCE(SUM(hadir),0) as hadir, COALESCE(SUM(lulus),0) as lulus, COUNT(DISTINCT periode_ref) as periode, COUNT(DISTINCT instansi_nama) as instansi')->first();
        $b = DB::table('rekap_pembinaan')->selectRaw('COALESCE(SUM(kegiatan_diikuti),0) as kegiatan, COALESCE(SUM(peserta_hadir),0) as peserta, COALESCE(SUM(konsultasi),0) as konsultasi, COUNT(*) as instansi')->first();

        return [
            'ukom' => ['hadir' => (int) $u->hadir, 'lulus' => (int) $u->lulus, 'periode' => (int) $u->periode, 'instansi' => (int) $u->instansi,
                'tingkat' => $u->hadir > 0 ? round($u->lulus * 100 / $u->hadir, 1) : null],
            'pembinaan' => ['kegiatan' => (int) $b->kegiatan, 'peserta' => (int) $b->peserta, 'konsultasi' => (int) $b->konsultasi, 'instansi' => (int) $b->instansi],
            'disalin' => $disalin,
        ];
    }

    /** Waktu salinan terakhir per jenis (null bila belum pernah). */
    public function disalinPada(): array
    {
        return collect(self::JENIS)->map(fn ($d) => DB::table($d[1])->max('disalin_pada'))->all();
    }

    private function nilai(string $kolom, mixed $v): mixed
    {
        return match ($kolom) {
            'terpetakan' => (bool) ($v ?? true),
            'tingkat_lulus' => is_numeric($v) ? (float) $v : null,
            'terakhir_dibina' => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null,
            'instansi_siasn_id', 'instansi_nama', 'periode_ref', 'jenis_ujian_kode' => $v === null || $v === '' ? null : mb_substr((string) $v, 0, 255),
            default => is_numeric($v) ? max(0, (int) $v) : 0,
        };
    }
}
