<?php

namespace App\Services\Dashboard;

use App\Models\Instansi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perbandingan TINGKAT INSTANSI: kebutuhan instansi (rekomendasi/penetapan, sumber fakta jenis "kebutuhan" menurut urutan) melawan bezetting
 * agregat Dashboard per jabatan pokok x jenjang. Tidak ada unit kerja dan tidak dicampur ke hitungan per unit.
 * Sel Dashboard yang disamarkan (NULL) tidak dihitung sebagai nol: jumlah = angka yang diketahui, minimal = true.
 * Instansi tanpa satu pun baris bezetting Dashboard = "belum ada data" (bukan nol).
 */
class BandingInstansiService
{
    /** @return array{status: string, baris: array<int, array<string, mixed>>, ringkas: array<string, int>}|null null bila bezetting belum pernah disalin */
    public function untukInstansi(Instansi $instansi): ?array
    {
        if (! DB::table('bezetting_dashboard')->exists()) {
            return null;
        }
        $kosong = ['kurang' => 0, 'belum_pasti' => 0, 'cukup' => 0, 'lebih' => 0, 'tanpa_kebutuhan' => 0, 'kekurangan' => 0];
        if (blank($instansi->siasn_instansi_id)) {
            return ['status' => 'tanpa_id', 'baris' => [], 'ringkas' => $kosong];
        }
        $kode = mb_strtolower($instansi->siasn_instansi_id);
        $bezetting = DB::table('bezetting_dashboard')->whereRaw('LOWER(instansi_siasn_id) = ?', [$kode])->get();
        if ($bezetting->isEmpty()) {
            return ['status' => 'belum_ada_data', 'baris' => [], 'ringkas' => $kosong];
        }

        $pokok = DB::table('jf_jabatan_pokok')->whereNotNull('kel_jabatan_siasn_id')->get(['id', 'nama', 'urutan', 'kel_jabatan_siasn_id'])->keyBy(fn ($j) => mb_strtolower($j->kel_jabatan_siasn_id));
        $jenjang = DB::table('jf_jenjang')->get(['id', 'nama', 'urutan', 'jenjang_kode']);
        $jenjangKode = $jenjang->whereNotNull('jenjang_kode')->keyBy(fn ($j) => mb_strtoupper($j->jenjang_kode));

        // bezetting per jabatan pokok x jenjang
        $ada = [];
        foreach ($bezetting as $b) {
            $j = $pokok[mb_strtolower((string) $b->kel_jabatan_siasn_id)] ?? null;
            $n = $jenjangKode[mb_strtoupper((string) $b->jenjang_kode)] ?? null;
            if (! $j || ! $n) {
                continue;
            }
            $sel = &$ada[$j->id.'|'.$n->id];
            $sel ??= ['jumlah' => 0, 'minimal' => false];
            $b->jumlah === null ? $sel['minimal'] = true : $sel['jumlah'] += (int) $b->jumlah;
            unset($sel);
        }

        $kebutuhan = $this->kebutuhan($kode);
        $baris = [];
        foreach (array_unique([...array_keys($kebutuhan), ...array_keys($ada)]) as $k) {
            [$jid, $nid] = array_map('intval', explode('|', $k));
            $jab = $pokok->firstWhere('id', $jid) ?? (object) ['nama' => '-', 'urutan' => 999];
            $jen = $jenjang->firstWhere('id', $nid);
            $b = $ada[$k] ?? ['jumlah' => 0, 'minimal' => false];   // instansi punya data Dashboard, tetapi tidak ada baris ini = tidak ada JF
            $baris[] = ['jabatan' => $jab->nama, 'jenjang' => $jen->nama ?? '-', 'kebutuhan' => $kebutuhan[$k]['nilai'] ?? null, 'sumber' => $kebutuhan[$k]['sumber'] ?? null,
                'bezetting' => $b['jumlah'], 'minimal' => $b['minimal']] + $this->nilai($kebutuhan[$k]['nilai'] ?? null, $b) + ['_u' => [$jab->urutan, $jen->urutan ?? 99]];
        }
        usort($baris, fn ($a, $b) => [$a['_u'], $a['jabatan']] <=> [$b['_u'], $b['jabatan']]);
        $ringkas = $kosong;
        foreach ($baris as &$r) {
            unset($r['_u']);
            $ringkas[$r['status']]++;
            $ringkas['kekurangan'] += $r['status'] === 'kurang' ? -$r['selisih'] : 0;
        }

        return ['status' => 'ok', 'baris' => $baris, 'ringkas' => $ringkas];
    }

    /** Status satu sel. kurang = pasti kurang; belum_pasti = kebutuhan melampaui angka yang diketahui tetapi ada bagian disamarkan. */
    private function nilai(?int $kebutuhan, array $b): array
    {
        if ($kebutuhan === null) {
            return ['status' => 'tanpa_kebutuhan', 'selisih' => null];
        }
        if ($b['jumlah'] >= $kebutuhan) {
            return ['status' => $b['jumlah'] > $kebutuhan && ! $b['minimal'] ? 'lebih' : 'cukup', 'selisih' => $b['minimal'] ? null : $b['jumlah'] - $kebutuhan];
        }

        return $b['minimal'] ? ['status' => 'belum_pasti', 'selisih' => null] : ['status' => 'kurang', 'selisih' => $b['jumlah'] - $kebutuhan];
    }

    /** @return array<string, array{nilai: int, sumber: string}> kunci "jabatanPokokId|jenjangId"; sumber berurutan lebih dulu menang per sel */
    private function kebutuhan(string $kodeSiasn): array
    {
        $sumber = DB::table('sumber_data')->where('jenis', 'kebutuhan')->where('adapter', 'fakta')->where('is_active', true)->orderBy('urutan')->orderBy('id')->get(['id', 'nama']);
        if ($sumber->isEmpty()) {
            return [];
        }
        $alias = DB::table('instansi_alias')->whereRaw('LOWER(instansi_siasn_id) = ?', [$kodeSiasn])->pluck('id');
        $fakta = DB::table('kebutuhan_fakta as f')->join('rekomendasi_jf as r', 'r.id', '=', 'f.rekomendasi_jf_id')
            ->whereIn('r.alias_id', $alias)->whereIn('f.sumber_id', $sumber->pluck('id'))->where('f.is_terbaru', true)->whereNull('f.unit_kerja_id')->whereNotNull('f.nilai')
            ->get(['r.jabatan_pokok_id as jab', 'f.jenjang_id as jen', 'f.sumber_id', 'f.nilai']);

        $hasil = [];
        foreach ($sumber as $s) {
            foreach ($fakta->where('sumber_id', $s->id) as $f) {
                $hasil[$f->jab.'|'.$f->jen] ??= ['nilai' => 0, 'sumber' => $s->nama, '_s' => $s->id];
                if ($hasil[$f->jab.'|'.$f->jen]['_s'] === $s->id) {
                    $hasil[$f->jab.'|'.$f->jen]['nilai'] += (int) $f->nilai;
                }
            }
        }

        return $hasil;
    }

    /** Hitungan untuk kartu Dashboard KEB: jumlah instansi menurut status perbandingan. Null bila bezetting belum disalin. */
    public function ringkasan(?int $instansiId = null): ?array
    {
        $semua = $this->semua()->when($instansiId, fn ($c) => $c->filter(fn ($r) => $r['instansi']->id === $instansiId));
        if (! DB::table('bezetting_dashboard')->exists()) {
            return null;
        }

        return [
            'instansi' => $semua->count(),
            'kurang' => $semua->where('ringkas.kurang', '>', 0)->count(),
            'belum_pasti' => $semua->filter(fn ($r) => $r['ringkas']['kurang'] === 0 && $r['ringkas']['belum_pasti'] > 0)->count(),
            'belum_ada_data' => $semua->where('status', '!=', 'ok')->count(),
        ];
    }

    /** Ringkas semua instansi aktif yang punya kebutuhan terpetakan (untuk Peringatan dini dan Dashboard KEB). @return Collection<int, array> */
    public function semua(): Collection
    {
        if (! DB::table('bezetting_dashboard')->exists()) {
            return collect();
        }
        $kode = DB::table('instansi_alias as a')->join('rekomendasi_jf as r', 'r.alias_id', '=', 'a.id')->whereNotNull('a.instansi_siasn_id')
            ->pluck('a.instansi_siasn_id')->map(fn ($k) => mb_strtolower($k))->unique();

        return Instansi::where('is_active', true)->whereNotNull('siasn_instansi_id')->get(['id', 'nama', 'siasn_instansi_id'])
            ->filter(fn ($i) => $kode->contains(mb_strtolower($i->siasn_instansi_id)))
            ->map(fn ($i) => ['instansi' => $i] + $this->untukInstansi($i))->values();
    }
}
