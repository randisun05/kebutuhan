<?php

namespace App\Services;

use App\Support\Waktu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Monev posisi instansi untuk JF milik satu pembina: patokan kebutuhan (PatokanJfService) melawan bezetting kini dari salinan Dashboard.
 * Dihitung per jenjang: kelebihan di satu jenjang tidak menutup kekurangan di jenjang lain, jadi patokan − terisi = kurang (atau belum pasti).
 * Instansi yang belum punya satu pun baris di Dashboard memakai bezetting saat rekomendasi (ditandai "foto"), bukan dianggap nol.
 * Sel yang disamarkan Dashboard (null) membuat angka menjadi "minimal" dan kekurangannya "belum pasti".
 */
class PosisiInstansiService
{
    public const TAHAP = ['ditetapkan' => 'Sudah ditetapkan', 'sebagian' => 'Sebagian ditetapkan', 'menunggu' => 'Menunggu penetapan', 'belum' => 'Belum ada rekomendasi'];

    public const KEISIAN = ['kurang' => 'Kurang', 'belum_pasti' => 'Belum pasti', 'lebih' => 'Lebih', 'terpenuhi' => 'Terpenuhi',
        'tanpa_bezetting' => 'Bezetting belum ada', 'tanpa_patokan' => 'Tanpa patokan'];

    private const BULAN_RIWAYAT = 12;

    public function __construct(private PatokanJfService $patokan) {}

    /** @return Collection<int, array<string, mixed>> satu baris per instansi, dengan rincian per jabatan dan jenjang */
    public function semua(int $pembinaId, ?string $jabatanNama = null): Collection
    {
        $pokok = DB::table('jf_jabatan_pokok')->where('pembina_id', $pembinaId)->where('is_active', true)->when($jabatanNama, fn ($q) => $q->where('nama', $jabatanNama))
            ->orderBy('urutan')->get(['id', 'nama', 'kel_jabatan_siasn_id'])->keyBy('id');
        $jenjang = DB::table('jf_jenjang')->orderBy('urutan')->get(['id', 'nama', 'jenjang_kode'])->keyBy('id');
        $header = $this->header($pokok->keys());
        $patokan = $this->patokan->hitung($header);
        $foto = $this->foto($pembinaId, $header);
        [$kini, $namaDashboard] = $this->kini($pembinaId, $pokok, $jenjang);

        $lokal = DB::table('instansis')->whereNotNull('siasn_instansi_id')->get(['id', 'siasn_instansi_id'])->mapWithKeys(fn ($i) => [mb_strtolower($i->siasn_instansi_id) => $i->id]);
        $perInstansi = $header->groupBy('kunci');

        return $perInstansi->keys()->merge(array_keys($namaDashboard))->unique()->map(function ($kunci) use ($perInstansi, $pokok, $jenjang, $patokan, $foto, $kini, $namaDashboard, $lokal) {
            $kunci = (string) $kunci;
            $hs = $perInstansi->get($kunci, collect());
            $dariDashboard = isset($namaDashboard[$kunci]);
            $jabatan = [];
            foreach ($pokok as $j) {
                $k = $kunci.'|'.$j->id;
                $h = $hs->where('jabatan_pokok_id', $j->id);
                $bez = $dariDashboard ? ($kini[$k] ?? []) : ($foto[$k] ?? null);
                if ($h->isEmpty() && ! $bez) {
                    continue;
                }
                $jabatan[] = $this->jabatan($j, $h, $patokan[$k] ?? null, $bez, $jenjang);
            }

            return ['kunci' => $kunci, 'nama' => $hs->first()->nama ?? $namaDashboard[$kunci], 'pokja' => $hs->pluck('pokja')->filter()->first(),
                'dipetakan' => ! str_starts_with($kunci, 'alias-'), 'instansi_id' => $lokal[$kunci] ?? $hs->pluck('instansi_id')->filter()->first(),
                'asal' => $dariDashboard ? 'dashboard' : 'foto', 'jabatan' => $jabatan] + $this->rekap($jabatan);
        })->filter(fn ($i) => $i['jabatan'])->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** Jumlah instansi per tahap dan keisian, serta total angka. */
    public function ringkasan(Collection $semua): array
    {
        $terukur = $semua->sum('patokan_terukur');

        return [
            'instansi' => $semua->count(), 'patokan' => $semua->sum('patokan'), 'terisi' => $semua->sum('terisi'), 'kurang' => $semua->sum('kurang'), 'bezetting' => $semua->sum('bezetting'),
            'minimal' => $semua->contains('minimal', true), 'persen' => $terukur ? round($semua->sum('terisi') / $terukur * 100, 1) : null,
            'tahap' => array_map(fn ($t) => $semua->where('tahap', $t)->count(), array_combine(array_keys(self::TAHAP), array_keys(self::TAHAP))),
            'keisian' => array_map(fn ($t) => $semua->where('keisian', $t)->count(), array_combine(array_keys(self::KEISIAN), array_keys(self::KEISIAN))),
            'foto' => $semua->where('asal', 'foto')->count(),
        ];
    }

    /**
     * Bezetting tiap akhir bulan dari riwayat salinan Dashboard (kebutuhan_fakta berversi); null = belum ada salinan saat itu.
     *
     * @return array{label: array<int, string>, nilai: array<int, ?int>}|null null bila belum ada riwayat
     */
    public function riwayat(int $pembinaId, string $kunci): ?array
    {
        $sumber = DB::table('sumber_data')->where('pembina_id', $pembinaId)->where('adapter', 'dashboard')->value('id');
        $header = $this->header(DB::table('jf_jabatan_pokok')->where('pembina_id', $pembinaId)->where('is_active', true)->pluck('id'))->where('kunci', $kunci)->pluck('id');
        $fakta = DB::table('kebutuhan_fakta')->where('sumber_id', $sumber)->whereIn('rekomendasi_jf_id', $header)->whereNotNull('nilai')->orderBy('id')
            ->get(['rekomendasi_jf_id', 'jenjang_id', 'nilai', 'tanggal_data', 'created_at'])
            ->map(fn ($f) => ['sel' => $f->rekomendasi_jf_id.'|'.$f->jenjang_id, 'nilai' => (int) $f->nilai, 'tanggal' => substr((string) ($f->tanggal_data ?? $f->created_at), 0, 10)]);
        if (! $sumber || $fakta->isEmpty()) {
            return null;
        }

        $label = $nilai = [];
        for ($i = self::BULAN_RIWAYAT - 1; $i >= 0; $i--) {
            $bulan = Waktu::kini()->startOfMonth()->subMonths($i);
            $berlaku = $fakta->where('tanggal', '<=', $bulan->copy()->endOfMonth()->toDateString());
            $label[] = Carbon::parse($bulan->toDateString())->locale('id')->translatedFormat('M Y');
            $nilai[] = $berlaku->isEmpty() ? null : $berlaku->keyBy('sel')->sum('nilai');   // versi terakhir tiap sel menang
        }

        return ['label' => $label, 'nilai' => $nilai];
    }

    /** Baris rekomendasi beserta kunci instansinya: kode SIASN bila sudah dipetakan, selain itu aliasnya sendiri. */
    private function header(Collection $pokokIds): Collection
    {
        return DB::table('rekomendasi_jf as r')->join('instansi_alias as a', 'a.id', '=', 'r.alias_id')->leftJoin('ref_instansi_bkn as ref', 'ref.id', '=', 'a.ref_instansi_id')
            ->whereIn('r.jabatan_pokok_id', $pokokIds)->orderBy('a.id')
            ->get(['r.id', 'r.jabatan_pokok_id', 'r.status_rekom', 'r.status_menpan', 'r.pokja', 'a.id as alias_id', 'a.instansi_siasn_id', 'ref.instansi_id', DB::raw('COALESCE(ref.nama, a.nama) as nama')])
            ->each(function ($h) {
                $h->kunci = filled($h->instansi_siasn_id) ? mb_strtolower($h->instansi_siasn_id) : 'alias-'.$h->alias_id;
            });
    }

    /** Bezetting saat rekomendasi (sumber bezetting impor pertama): [instansi|jabatan][jenjang] = {jumlah, minimal}. */
    private function foto(int $pembinaId, Collection $header): array
    {
        $sumber = DB::table('sumber_data')->where('pembina_id', $pembinaId)->where('jenis', 'bezetting')->where('adapter', 'fakta')->where('is_active', true)->orderBy('urutan')->value('id');
        $h = $header->keyBy('id');
        $hasil = [];
        foreach ($sumber ? $header->pluck('id')->chunk(500) : [] as $potong) {
            foreach (DB::table('kebutuhan_fakta')->where('sumber_id', $sumber)->where('is_terbaru', true)->whereNotNull('nilai')->whereIn('rekomendasi_jf_id', $potong)->get(['rekomendasi_jf_id', 'jenjang_id', 'nilai']) as $f) {
                $this->tambah($hasil, $h[$f->rekomendasi_jf_id]->kunci.'|'.$h[$f->rekomendasi_jf_id]->jabatan_pokok_id, $f->jenjang_id, (int) $f->nilai);
            }
        }

        return $hasil;
    }

    /** Bezetting kini dari salinan Dashboard. @return array{0: array<string, array<int, array>>, 1: array<string, string>} angka dan nama instansi yang punya data */
    private function kini(int $pembinaId, Collection $pokok, Collection $jenjang): array
    {
        $jab = $pokok->whereNotNull('kel_jabatan_siasn_id')->mapWithKeys(fn ($j) => [mb_strtolower($j->kel_jabatan_siasn_id) => $j->id]);
        $jen = $jenjang->whereNotNull('jenjang_kode')->mapWithKeys(fn ($j) => [mb_strtoupper($j->jenjang_kode) => $j->id]);
        $semuaJab = DB::table('jf_jabatan_pokok')->where('pembina_id', $pembinaId)->whereNotNull('kel_jabatan_siasn_id')->pluck('kel_jabatan_siasn_id')->map(fn ($k) => mb_strtolower($k))->flip();
        $angka = $nama = [];
        foreach (DB::table('bezetting_dashboard')->whereNotNull('instansi_siasn_id')->get(['instansi_siasn_id', 'instansi_nama', 'kel_jabatan_siasn_id', 'jenjang_kode', 'jumlah']) as $b) {
            $kode = mb_strtolower((string) $b->kel_jabatan_siasn_id);
            if (! isset($semuaJab[$kode])) {
                continue;
            }
            $kunci = mb_strtolower($b->instansi_siasn_id);
            $nama[$kunci] ??= $b->instansi_nama ?: $b->instansi_siasn_id;
            $jid = $jab[$kode] ?? null;
            $nid = $jen[mb_strtoupper((string) $b->jenjang_kode)] ?? null;
            if ($jid && $nid) {
                $this->tambah($angka, $kunci.'|'.$jid, $nid, $b->jumlah === null ? null : (int) $b->jumlah);
            }
        }

        return [$angka, $nama];
    }

    private function tambah(array &$hasil, string $k, int $jenjangId, ?int $jumlah): void
    {
        $hasil[$k][$jenjangId] ??= ['jumlah' => 0, 'minimal' => false];
        $jumlah === null ? $hasil[$k][$jenjangId]['minimal'] = true : $hasil[$k][$jenjangId]['jumlah'] += $jumlah;
    }

    /** @param  array<int, array{jumlah: int, minimal: bool}>|null  $bezetting  null = tidak ada data; jenjang yang tidak ada = 0 */
    private function jabatan(object $pokok, Collection $h, ?array $patokan, ?array $bezetting, Collection $jenjang): array
    {
        $rincian = [];
        foreach ($jenjang as $j) {
            $p = $patokan['jenjang'][$j->id] ?? null;
            $b = $bezetting[$j->id] ?? null;
            if ($p === null && $b === null) {
                continue;
            }
            $jumlah = $bezetting === null ? null : ($b['jumlah'] ?? 0);
            $minimal = $b['minimal'] ?? false;
            $butuh = $patokan === null ? null : ($p ?? 0);
            $kosong = $butuh === null || $jumlah === null ? 0 : max(0, $butuh - $jumlah);
            $rincian[] = ['jenjang' => $j->nama, 'patokan' => $butuh, 'bezetting' => $jumlah, 'minimal' => $minimal,
                'kurang' => $minimal ? 0 : $kosong, 'belum_pasti' => $minimal ? $kosong : 0, 'lebih' => $butuh === null || $jumlah === null ? 0 : max(0, $jumlah - $butuh)];
        }
        $r = collect($rincian);
        $ditetapkan = ($patokan['utama'] ?? false) || $h->contains('status_menpan', 'ditetapkan');

        return [
            'nama' => $pokok->nama, 'tahap' => $ditetapkan ? 'ditetapkan' : ($patokan ? 'menunggu' : 'belum'), 'sumber' => $patokan['sumber'] ?? null, 'utama' => $patokan['utama'] ?? false,
            'status_rekom' => $h->pluck('status_rekom')->filter()->first(), 'rekomendasi_id' => $h->first()?->id,
            'patokan' => $patokan ? (int) $r->sum('patokan') : null, 'bezetting' => $bezetting === null ? null : (int) $r->sum('bezetting'), 'minimal' => $r->contains('minimal', true),
            'kurang' => $r->sum('kurang'), 'belum_pasti' => $r->sum('belum_pasti'), 'lebih' => $r->sum('lebih'), 'jenjang' => $rincian,
        ] + ['keisian' => $this->keisian($patokan !== null, $bezetting !== null, $r)];
    }

    private function rekap(array $jabatan): array
    {
        $j = collect($jabatan);
        $berpatokan = $j->whereNotNull('patokan');
        $terukur = $berpatokan->whereNotNull('bezetting');
        $patokan = $berpatokan->isEmpty() ? null : (int) $berpatokan->sum('patokan');
        $patokanTerukur = (int) $terukur->sum('patokan');   // jabatan tanpa bezetting tidak ikut menurunkan persentase
        $terisi = $terukur->isEmpty() ? null : (int) $terukur->sum(fn ($x) => $x['patokan'] - $x['kurang'] - $x['belum_pasti']);
        $berjalan = $j->where('tahap', '!=', 'belum');
        $tetap = $berjalan->where('tahap', 'ditetapkan')->count();

        return [
            'tahap' => $berjalan->isEmpty() ? 'belum' : ($tetap === $berjalan->count() ? 'ditetapkan' : ($tetap ? 'sebagian' : 'menunggu')),
            'patokan' => $patokan, 'cadangan' => $berpatokan->contains('utama', false), 'patokan_terukur' => $patokanTerukur, 'terisi' => $terisi,
            'persen' => $patokanTerukur ? round($terisi / $patokanTerukur * 100, 1) : null,
            'bezetting' => $j->whereNotNull('bezetting')->isEmpty() ? null : (int) $j->sum('bezetting'), 'minimal' => $j->contains('minimal', true),
            'tanpa_patokan' => (int) $j->whereNull('patokan')->sum('bezetting'),
            'kurang' => $j->sum('kurang'), 'belum_pasti' => $j->sum('belum_pasti'), 'lebih' => $berpatokan->sum('lebih'),
            'keisian' => $this->keisian($patokan !== null, $terisi !== null, $berpatokan),
        ];
    }

    private function keisian(bool $adaPatokan, bool $adaBezetting, Collection $r): string
    {
        return match (true) {
            ! $adaPatokan => 'tanpa_patokan',
            ! $adaBezetting => 'tanpa_bezetting',
            $r->sum('kurang') > 0 => 'kurang',
            $r->sum('belum_pasti') > 0 => 'belum_pasti',
            $r->sum('lebih') > 0 => 'lebih',
            default => 'terpenuhi',
        };
    }
}
