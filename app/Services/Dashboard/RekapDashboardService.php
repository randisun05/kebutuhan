<?php

namespace App\Services\Dashboard;

use App\Services\Pusbin\PusbinClient;
use App\Support\Waktu;
use Illuminate\Support\Facades\DB;

/**
 * KEB-06: salin rekap ukom dan pembinaan dari Dashboard (GET /api/v1/ukom/rekap, /api/v1/pembinaan/rekap; kontrak DSB-07).
 * Rekap dihitung ulang Dashboard sehingga diambil penuh (kursor after_id) lalu menggantikan salinan dalam satu transaksi.
 * Angka yang disamarkan Dashboard (null, disamarkan = true) disimpan null, bukan 0; ringkasan memberi `minimal` = true bila ada bagian seperti itu.
 * Bila penarikan gagal di tengah, salinan lama dipertahankan. Kode instansi tidak dikenal tetap disimpan apa adanya.
 */
class RekapDashboardService
{
    /** jenis => [endpoint, tabel, kolom yang disalin] */
    public const JENIS = [
        'ukom' => ['/api/v1/ukom/rekap', 'rekap_ukom', ['instansi_siasn_id', 'instansi_nama', 'periode_ref', 'jenis_ujian_kode', 'daftar', 'batal', 'hadir', 'lulus', 'tidak_lulus', 'tingkat_lulus', 'disamarkan', 'terpetakan']],
        'pembinaan' => ['/api/v1/pembinaan/rekap', 'rekap_pembinaan', ['instansi_siasn_id', 'instansi_nama', 'kegiatan_diikuti', 'peserta_hadir', 'peserta_terdaftar', 'konsultasi', 'terakhir_dibina', 'disamarkan', 'terpetakan']],
    ];

    /** Salinan tambahan (tidak ikut kartu rekap): agregat bezetting JF. jumlah null = disamarkan Dashboard, bukan nol. */
    public const TAMBAHAN = [
        'bezetting' => ['/api/v1/jf/bezetting', 'bezetting_dashboard', ['instansi_siasn_id', 'instansi_nama', 'kel_jabatan_siasn_id', 'kel_jabatan_nama', 'jabatan_siasn_id', 'jenjang_kode', 'jenjang_nama', 'jenis_asn', 'jumlah', 'disamarkan', 'terpetakan']],
        'pensiun' => ['/api/v1/jf/pensiun', 'pensiun_dashboard', ['instansi_siasn_id', 'kel_jabatan_siasn_id', 'jenjang_kode', 'tahun_pensiun', 'jumlah', 'disamarkan']],
    ];

    private const MAKS_HALAMAN = 2000;

    public function __construct(private PusbinClient $client) {}

    /** @return int jumlah baris salinan baru */
    public function tarik(string $jenis): int
    {
        [$endpoint, $tabel, $kolom] = self::JENIS[$jenis] ?? self::TAMBAHAN[$jenis];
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
            ->selectRaw('LOWER(instansi_siasn_id) as k, SUM(hadir) as hadir, SUM(lulus) as lulus, COUNT(DISTINCT periode_ref) as periode, MAX(CASE WHEN hadir IS NULL OR lulus IS NULL THEN 1 ELSE 0 END) as samar')
            ->groupBy(DB::raw('LOWER(instansi_siasn_id)'))->get()->keyBy('k');
        $bina = DB::table('rekap_pembinaan')->whereNotNull('instansi_siasn_id')->get()->keyBy(fn ($r) => mb_strtolower($r->instansi_siasn_id));

        $hasil = [];
        foreach ($ukom->keys()->merge($bina->keys())->unique() as $k) {
            $u = $ukom->get($k);
            $b = $bina->get($k);
            $hasil[$k] = [
                'ukom' => $u ? ['hadir' => (int) $u->hadir, 'lulus' => (int) $u->lulus, 'periode' => (int) $u->periode,
                    'tingkat' => $u->hadir > 0 && ! $u->samar ? round($u->lulus * 100 / $u->hadir, 1) : null, 'minimal' => (bool) $u->samar] : null,
                'pembinaan' => $b ? ['kegiatan' => (int) $b->kegiatan_diikuti, 'peserta' => (int) $b->peserta_hadir, 'konsultasi' => (int) $b->konsultasi,
                    'terakhir' => $b->terakhir_dibina, 'minimal' => $b->kegiatan_diikuti === null || $b->peserta_hadir === null || $b->konsultasi === null] : null,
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
        $u = DB::table('rekap_ukom')->selectRaw('COALESCE(SUM(hadir),0) as hadir, COALESCE(SUM(lulus),0) as lulus, COUNT(DISTINCT periode_ref) as periode, COUNT(DISTINCT instansi_nama) as instansi, MAX(CASE WHEN hadir IS NULL OR lulus IS NULL THEN 1 ELSE 0 END) as samar')->first();
        $b = DB::table('rekap_pembinaan')->selectRaw('COALESCE(SUM(kegiatan_diikuti),0) as kegiatan, COALESCE(SUM(peserta_hadir),0) as peserta, COALESCE(SUM(konsultasi),0) as konsultasi, COUNT(*) as instansi, MAX(CASE WHEN kegiatan_diikuti IS NULL OR peserta_hadir IS NULL OR konsultasi IS NULL THEN 1 ELSE 0 END) as samar')->first();

        return [
            'ukom' => ['hadir' => (int) $u->hadir, 'lulus' => (int) $u->lulus, 'periode' => (int) $u->periode, 'instansi' => (int) $u->instansi,
                'tingkat' => $u->hadir > 0 && ! $u->samar ? round($u->lulus * 100 / $u->hadir, 1) : null, 'minimal' => (bool) $u->samar],
            'pembinaan' => ['kegiatan' => (int) $b->kegiatan, 'peserta' => (int) $b->peserta, 'konsultasi' => (int) $b->konsultasi, 'instansi' => (int) $b->instansi, 'minimal' => (bool) $b->samar],
            'disalin' => $disalin,
        ];
    }

    /**
     * Bezetting JF Dashboard satu instansi: per jabatan x jenjang (PNS dan PPPK dijumlahkan). Sel yang disamarkan tidak dihitung sebagai nol:
     * jumlah = penjumlahan angka yang diketahui, minimal = true bila ada bagian yang disamarkan (nilai sebenarnya lebih besar).
     * Null bila salinan belum pernah ditarik.
     */
    public function bezettingUntukInstansi(?string $siasnId): ?array
    {
        $disalin = Waktu::iso(DB::table('bezetting_dashboard')->max('disalin_pada'));
        if (! $disalin) {
            return null;
        }
        if (blank($siasnId)) {
            return ['ber_id' => false, 'disalin' => $disalin, 'jabatan' => [], 'jenjang' => [], 'total' => 0, 'minimal' => false];
        }
        $baris = DB::table('bezetting_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($siasnId)])->get();

        $jenjang = [];
        $jabatan = [];
        $total = 0;
        $minimalTotal = false;
        foreach ($baris as $b) {
            $kodeJenjang = $b->jenjang_kode ?: '-';
            $jenjang[$kodeJenjang] = $b->jenjang_nama ?: $kodeJenjang;
            $kunci = $b->kel_jabatan_siasn_id ?: '-';
            $j = &$jabatan[$kunci];
            $j ??= ['nama' => $b->kel_jabatan_nama ?: 'Belum terpetakan di Dashboard', 'sel' => [], 'total' => 0, 'minimal' => false];
            $sel = &$j['sel'][$kodeJenjang];
            $sel ??= ['jumlah' => 0, 'minimal' => false];
            if ($b->jumlah === null) {
                $sel['minimal'] = $j['minimal'] = $minimalTotal = true;
            } else {
                $sel['jumlah'] += (int) $b->jumlah;
                $j['total'] += (int) $b->jumlah;
                $total += (int) $b->jumlah;
            }
            unset($j, $sel);
        }
        uasort($jabatan, fn ($a, $b) => [$b['total'], $a['nama']] <=> [$a['total'], $b['nama']]);
        ksort($jenjang);

        return ['ber_id' => true, 'disalin' => $disalin, 'jabatan' => array_values($jabatan), 'jenjang' => $jenjang, 'total' => $total, 'minimal' => $minimalTotal];
    }

    /**
     * Proyeksi pensiun JF satu instansi per jabatan x tahun (jenjang dijumlahkan). Sel disamarkan tidak dihitung sebagai nol:
     * jumlah = penjumlahan angka yang diketahui, minimal = true bila ada bagian yang disamarkan. Null bila salinan belum ditarik.
     */
    public function pensiunUntukInstansi(?string $siasnId): ?array
    {
        $disalin = Waktu::iso(DB::table('pensiun_dashboard')->max('disalin_pada'));
        if (! $disalin) {
            return null;
        }
        if (blank($siasnId)) {
            return ['ber_id' => false, 'disalin' => $disalin, 'jabatan' => [], 'tahun' => []];
        }
        $baris = DB::table('pensiun_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [mb_strtolower($siasnId)])->get();
        $kel = DB::table('referensi_item')->whereIn('jenis_id', DB::table('referensi_jenis')->where('kode', 'kel-jabatan')->select('id'))
            ->whereIn('kode', $baris->pluck('kel_jabatan_siasn_id')->filter()->unique())->pluck('nama', 'kode');

        $tahun = [];
        $jabatan = [];
        foreach ($baris as $b) {
            $th = (int) $b->tahun_pensiun;
            $tahun[$th] = $th;
            $kunci = $b->kel_jabatan_siasn_id ?: '-';
            $j = &$jabatan[$kunci];
            $j ??= ['nama' => $kel[$b->kel_jabatan_siasn_id] ?? 'Belum terpetakan di Dashboard', 'sel' => [], 'total' => 0, 'minimal' => false];
            $sel = &$j['sel'][$th];
            $sel ??= ['jumlah' => 0, 'minimal' => false];
            if ($b->jumlah === null) {
                $sel['minimal'] = $j['minimal'] = true;
            } else {
                $sel['jumlah'] += (int) $b->jumlah;
                $j['total'] += (int) $b->jumlah;
            }
            unset($j, $sel);
        }
        uasort($jabatan, fn ($a, $b) => [$b['total'], $a['nama']] <=> [$a['total'], $b['nama']]);
        ksort($tahun);

        return ['ber_id' => true, 'disalin' => $disalin, 'jabatan' => array_values($jabatan), 'tahun' => array_values($tahun)];
    }

    /** Waktu salinan terakhir per jenis (null bila belum pernah). */
    public function disalinPada(): array
    {
        return collect(self::JENIS)->map(fn ($d) => Waktu::iso(DB::table($d[1])->max('disalin_pada')))->all();
    }

    private function nilai(string $kolom, mixed $v): mixed
    {
        return match ($kolom) {
            'terpetakan' => (bool) ($v ?? true),
            'disamarkan' => (bool) ($v ?? false),
            'tahun_pensiun' => is_numeric($v) ? (int) $v : null,
            'jumlah' => is_numeric($v) ? max(0, (int) $v) : null,
            'tingkat_lulus' => is_numeric($v) ? (float) $v : null,
            'terakhir_dibina' => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null,
            'instansi_siasn_id', 'instansi_nama', 'periode_ref', 'jenis_ujian_kode', 'kel_jabatan_siasn_id', 'kel_jabatan_nama', 'jabatan_siasn_id', 'jenjang_kode', 'jenjang_nama', 'jenis_asn' => $v === null || $v === '' ? null : mb_substr((string) $v, 0, 255),
            default => is_numeric($v) ? max(0, (int) $v) : null,         // null = disamarkan Dashboard, tidak pernah diubah menjadi 0
        };
    }
}
