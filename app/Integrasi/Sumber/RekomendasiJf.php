<?php

namespace App\Integrasi\Sumber;

use App\Models\RekomendasiJfSurat;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Dataset `rekomendasi-jf` (KEB-04, INTEGRASI.md A6.1): status rekomendasi BKN, status KemenPANRB, dan daftar surat per
 * instansi × kelompok jabatan × instansi pembina, dari rekomendasi_jf + rekomendasi_jf_surat.
 *
 * - Kursor = "updated_at|id" baris terakhir. Perubahan surat menyentuh updated_at rekomendasinya ($touches), jadi ikut terkirim.
 * - versi = waktu perubahan (detik epoch): naik setiap kali rekomendasi atau suratnya berubah.
 * - Beberapa alias yang menuju instansi yang sama hanya mengirim satu item per kunci: rekomendasi yang terakhir diubah (lalu id terbesar).
 * - Baris tanpa kode baku atau tanpa status rekomendasi (wajib di Dashboard) tidak dikirim.
 */
class RekomendasiJf implements SumberDataset
{
    private const KOLOM = ['r.id', 'r.updated_at', 'r.status_rekom', 'r.jenis_rekom', 'r.status_menpan', 'a.instansi_siasn_id', 'j.kel_jabatan_siasn_id', 'p.kode_baku'];

    public function kode(): string
    {
        return 'rekomendasi-jf';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        [$waktu, $id] = $kursor ? explode('|', $kursor, 2) + [1 => 0] : ['1970-01-01 00:00:00', 0];

        $baris = $this->dasar()
            ->where(fn ($q) => $q->where('r.updated_at', '>', $waktu)->orWhere(fn ($q) => $q->where('r.updated_at', $waktu)->where('r.id', '>', (int) $id)))
            ->orderBy('r.updated_at')->orderBy('r.id')->limit($batas)
            ->get(self::KOLOM);
        if ($baris->isEmpty()) {
            return new HasilSumber([], $kursor);
        }
        $akhir = $baris->last();

        // satu wakil per kunci DSB: yang terakhir diubah di antara semua alias instansi itu
        $kunci = $baris->map(fn ($r) => $this->kunci($r))->unique()->flip();
        $baris = $this->dasar()->whereIn(DB::raw('LOWER(a.instansi_siasn_id)'), $baris->map(fn ($r) => mb_strtolower($r->instansi_siasn_id))->unique()->values()->all())
            ->orderBy('r.updated_at')->orderBy('r.id')->get(self::KOLOM)
            ->filter(fn ($r) => $kunci->has($this->kunci($r)))->keyBy(fn ($r) => $this->kunci($r))->values();

        $surat = RekomendasiJfSurat::whereIn('rekomendasi_jf_id', $baris->pluck('id'))->orderBy('jenis')->orderBy('urutan')->get()->groupBy('rekomendasi_jf_id');

        $items = $baris->map(fn ($r) => [
            'instansi_siasn_id' => $r->instansi_siasn_id, 'kel_jabatan_siasn_id' => $r->kel_jabatan_siasn_id, 'instansi_pembina_kode' => $r->kode_baku,
            'status_rekom' => $r->status_rekom, 'jenis_rekom' => $r->jenis_rekom, 'status_menpan' => $r->status_menpan,
            'surat' => $surat->get($r->id, collect())->map(fn ($s) => ['jenis' => $s->jenis, 'nomor' => $s->nomor, 'tanggal' => $s->tanggal?->toDateString()])->values()->all(),
            'versi' => strtotime((string) $r->updated_at) ?: 0,
        ])->values()->all();

        return new HasilSumber($items, $akhir->updated_at.'|'.$akhir->id);
    }

    /**
     * Kunci (huruf kecil) yang saat ini masih dihasilkan untuk satu instansi, dari alias mana pun.
     *
     * @return list<string>
     */
    public function kunciAktif(string $kodeInstansi): array
    {
        return $this->dasar()->where(DB::raw('LOWER(a.instansi_siasn_id)'), mb_strtolower($kodeInstansi))->get(['a.instansi_siasn_id', 'j.kel_jabatan_siasn_id', 'p.kode_baku'])
            ->map(fn ($r) => $this->kunci($r))->unique()->values()->all();
    }

    /** Rekomendasi yang dapat dikirim: semua kode baku tersedia dan status rekomendasi terisi. */
    private function dasar(): Builder
    {
        return DB::table('rekomendasi_jf as r')
            ->join('instansi_alias as a', 'a.id', '=', 'r.alias_id')
            ->join('jf_jabatan_pokok as j', 'j.id', '=', 'r.jabatan_pokok_id')
            ->join('instansi_pembina as p', 'p.id', '=', 'j.pembina_id')
            ->whereNotNull('a.instansi_siasn_id')->whereNotNull('j.kel_jabatan_siasn_id')->whereNotNull('p.kode_baku')
            ->whereNotNull('r.status_rekom')->where('r.status_rekom', '!=', '');
    }

    private function kunci(object $r): string
    {
        return mb_strtolower($r->instansi_siasn_id.'|'.$r->kel_jabatan_siasn_id.'|'.$r->kode_baku);
    }
}
