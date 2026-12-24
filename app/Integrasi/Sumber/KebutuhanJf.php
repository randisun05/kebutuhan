<?php

namespace App\Integrasi\Sumber;

use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Dataset `kebutuhan-jf` (KEB-04, INTEGRASI.md A6.1): angka kebutuhan terbaru per instansi × kelompok jabatan × jenjang × sumber
 * kebutuhan, dari kebutuhan_fakta (tingkat instansi) untuk sumber yang dicentang "kirim ke Dashboard".
 *
 * - Kursor = id fakta terakhir yang dipindai. Setiap perubahan angka membuat baris fakta baru (id naik), sehingga ikut terkirim.
 * - Beberapa alias yang menuju instansi yang sama digabung: nilai = jumlah nilai terbaru (null bila semuanya dicabut),
 *   tanggal_data = tanggal terbaru.
 * - versi = waktu perubahan terakhir (fakta atau rekomendasinya), detik epoch; kolom versi DSB unsignedInteger (maks 4.294.967.295),
 *   jadi jangan dikalikan. Melepas atau memindah alias
 *   menyentuh rekomendasinya (InstansiAlias::tandaiKodeBerubah), jadi versi tetap naik walau fakta terbaru ikut pergi bersama alias.
 * - Baris tanpa kode baku (alias, jabatan, jenjang, atau sumber belum ditautkan) tidak dikirim; setelah ditautkan, pakai Backfill.
 */
class KebutuhanJf implements SumberDataset
{
    public function kode(): string
    {
        return 'kebutuhan-jf';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $pindai = $this->dasar()->where('f.id', '>', (int) $kursor)->orderBy('f.id')->limit($batas)
            ->get(['f.id', 'a.instansi_siasn_id', 'j.kel_jabatan_siasn_id', 'g.jenjang_kode', 's.sumber_kebutuhan_kode']);
        if ($pindai->isEmpty()) {
            return new HasilSumber([], $kursor);
        }

        $kunci = $pindai->map(fn ($r) => $this->kunci($r))->unique()->values();
        $instansi = $pindai->map(fn ($r) => mb_strtolower($r->instansi_siasn_id))->unique()->values()->all();

        // semua fakta terbaru instansi tersebut, lalu dikelompokkan per kunci (menggabungkan alias yang menuju instansi sama)
        $grup = $this->dasar()->whereIn(DB::raw('LOWER(a.instansi_siasn_id)'), $instansi)
            ->get(['f.id', 'f.nilai', 'f.tanggal_data', 'f.created_at', 'r.updated_at as rekom_diubah', 'a.instansi_siasn_id', 'j.kel_jabatan_siasn_id', 'g.jenjang_kode', 's.sumber_kebutuhan_kode'])
            ->groupBy(fn ($r) => $this->kunci($r));

        $items = $kunci->map(function ($k) use ($grup) {
            $baris = $grup->get($k, collect());
            $acuan = $baris->sortByDesc('id')->first();
            $nilai = $baris->pluck('nilai')->filter(fn ($v) => $v !== null);

            return [
                'instansi_siasn_id' => $acuan->instansi_siasn_id, 'kel_jabatan_siasn_id' => $acuan->kel_jabatan_siasn_id,
                'jenjang_kode' => $acuan->jenjang_kode, 'sumber_kebutuhan_kode' => $acuan->sumber_kebutuhan_kode,
                'nilai' => $nilai->isEmpty() ? null : (int) $nilai->sum(),
                'tanggal_data' => $baris->map(fn ($r) => substr((string) ($r->tanggal_data ?: $r->created_at), 0, 10))->max(),
                'versi' => $baris->max(fn ($r) => max((int) strtotime((string) $r->created_at), (int) strtotime((string) $r->rekom_diubah))),
            ];
        })->values()->all();

        return new HasilSumber($items, (string) $pindai->last()->id);
    }

    /**
     * Kunci (huruf kecil) yang saat ini masih dihasilkan untuk satu instansi, dari alias mana pun.
     *
     * @return list<string>
     */
    public function kunciAktif(string $kodeInstansi): array
    {
        return $this->dasar()->where(DB::raw('LOWER(a.instansi_siasn_id)'), mb_strtolower($kodeInstansi))->get(['a.instansi_siasn_id', 'j.kel_jabatan_siasn_id', 'g.jenjang_kode', 's.sumber_kebutuhan_kode'])
            ->map(fn ($r) => mb_strtolower($this->kunci($r)))->unique()->values()->all();
    }

    /** Fakta terbaru tingkat instansi yang dapat dikirim: sumber dicentang dan semua kode baku tersedia. */
    private function dasar(): Builder
    {
        return DB::table('kebutuhan_fakta as f')
            ->join('rekomendasi_jf as r', 'r.id', '=', 'f.rekomendasi_jf_id')
            ->join('instansi_alias as a', 'a.id', '=', 'r.alias_id')
            ->join('jf_jabatan_pokok as j', 'j.id', '=', 'r.jabatan_pokok_id')
            ->join('jf_jenjang as g', 'g.id', '=', 'f.jenjang_id')
            ->join('sumber_data as s', 's.id', '=', 'f.sumber_id')
            ->where('f.is_terbaru', true)->whereNull('f.unit_kerja_id')
            ->where('s.kirim_ke_dashboard', true)->where('s.adapter', '!=', 'dashboard')
            ->whereNotNull('a.instansi_siasn_id')->whereNotNull('j.kel_jabatan_siasn_id')
            ->whereNotNull('g.jenjang_kode')->whereNotNull('s.sumber_kebutuhan_kode');
    }

    private function kunci(object $r): string
    {
        return mb_strtolower($r->instansi_siasn_id).'|'.mb_strtolower($r->kel_jabatan_siasn_id).'|'.$r->jenjang_kode.'|'.$r->sumber_kebutuhan_kode;
    }
}
