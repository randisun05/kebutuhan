<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patokan kebutuhan JF per instansi × jabatan pokok: SATU sumber untuk semua jenjang jabatan itu, yaitu sumber berurutan patokan
 * terkecil yang punya angka (bawaan: penetapan KemenPANRB, lalu rekomendasi BKN; sumber_data.urutan_patokan).
 * Sumber utama yang seluruh angkanya 0 hanya dipakai bila rekomendasinya memang berstatus ditetapkan; selain itu 0 di Excel berarti belum diisi.
 */
class PatokanJfService
{
    /**
     * @param  Collection<int, object>  $header  baris rekomendasi_jf: id, kunci (instansi), jabatan_pokok_id, status_menpan
     * @return array<string, array{sumber: string, utama: bool, jenjang: array<int, int>}> kunci "instansi|jabatanPokokId"
     */
    public function hitung(Collection $header): array
    {
        $sumber = DB::table('sumber_data')->where('jenis', 'kebutuhan')->where('adapter', 'fakta')->where('is_active', true)
            ->orderBy('urutan')->orderBy('id')->get(['id', 'nama', 'urutan_patokan'])->sortBy(fn ($s) => $s->urutan_patokan ?? 1000)->values();
        $grup = $header->keyBy('id');

        // [instansi|jabatan][sumber][jenjang] = jumlah semua alias instansi itu
        $nilai = [];
        foreach ($header->pluck('id')->chunk(500) as $potong) {
            foreach (DB::table('kebutuhan_fakta')->where('is_terbaru', true)->whereNull('unit_kerja_id')->whereNotNull('nilai')->whereIn('rekomendasi_jf_id', $potong)
                ->whereIn('sumber_id', $sumber->pluck('id'))->get(['rekomendasi_jf_id', 'sumber_id', 'jenjang_id', 'nilai']) as $f) {
                $h = $grup[$f->rekomendasi_jf_id];
                $sel = &$nilai[$h->kunci.'|'.$h->jabatan_pokok_id][$f->sumber_id][$f->jenjang_id];
                $sel = ($sel ?? 0) + (int) $f->nilai;
                unset($sel);
            }
        }
        $ditetapkan = $header->where('status_menpan', 'ditetapkan')->mapWithKeys(fn ($h) => [$h->kunci.'|'.$h->jabatan_pokok_id => true]);

        $hasil = [];
        foreach ($nilai as $k => $perSumber) {
            foreach ($sumber as $s) {
                $utama = $s->urutan_patokan === 1;
                if (! isset($perSumber[$s->id]) || ($utama && array_sum($perSumber[$s->id]) === 0 && ! isset($ditetapkan[$k]))) {
                    continue;
                }
                $hasil[$k] = ['sumber' => $s->nama, 'utama' => $utama, 'jenjang' => $perSumber[$s->id]];
                break;
            }
        }

        return $hasil;
    }
}
