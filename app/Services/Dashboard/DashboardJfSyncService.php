<?php

namespace App\Services\Dashboard;

use App\Models\InstansiAlias;
use App\Models\InstansiPembina;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\KebutuhanFakta;
use App\Models\RefInstansiBkn;
use App\Models\RekomendasiJf;
use App\Models\RekomendasiJfImpor;
use App\Models\SumberData;
use App\Services\KebutuhanFaktaService;
use App\Support\Waktu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * KEB-03: menulis bezetting dari GET /api/v1/jf/bezetting Dashboard ke kebutuhan_fakta (berversi) untuk sumber ber-adapter "dashboard"
 * milik satu pembina. Pencocokan hanya lewat kode baku (INTEGRASI.md A5): instansi_siasn_id, kel_jabatan_siasn_id, jenjang_kode.
 * Baris berkode null (belum terpetakan di Dashboard) atau berkode yang tidak dikenal master SIMONKEB dilaporkan, tidak membuat master baru.
 * PNS dan PPPK dijumlahkan per instansi × jabatan × jenjang.
 * Salinan mengikuti Dashboard: kombinasi yang sebelumnya bernilai tetapi tidak ada lagi pada tarikan penuh dicatat sebagai versi baru
 * bernilai 0 (riwayat tetap ada). Setelah menulis, total salinan per jabatan × jenjang dibandingkan dengan total Dashboard.
 */
class DashboardJfSyncService
{
    public function __construct(private DashboardJfClient $klien, private KebutuhanFaktaService $fakta) {}

    /** @return array{impor_id: ?int, per: ?string, baris: int, fakta_baru: int, alias_baru: int, header_baru: int, belum_terpetakan: int, tak_cocok: array<string, int>, siap?: int} */
    public function jalankan(InstansiPembina $pembina, ?string $per = null, bool $uji = false): array
    {
        $sumber = SumberData::where('pembina_id', $pembina->id)->where('adapter', 'dashboard')->first();
        if (! $sumber) {
            throw new DashboardJfException("Pembina {$pembina->kode} belum punya sumber data ber-adapter \"dashboard\" (menu Master JF & Sumber).");
        }
        if (blank($pembina->kode_baku)) {
            throw new DashboardJfException("Pembina {$pembina->kode} belum punya kode baku referensi (menu Master JF & Sumber → Instansi pembina).");
        }

        $hasil = $this->klien->ambil((string) $pembina->kode_baku, $per);
        $tglData = $this->tanggal($hasil['per']) ?? Waktu::kini()->toDateString();

        $jabatan = JfJabatanPokok::where('pembina_id', $pembina->id)->whereNotNull('kel_jabatan_siasn_id')->with('jenjangs:id')->get()
            ->keyBy(fn ($j) => mb_strtolower($j->kel_jabatan_siasn_id));
        $jenjang = JfJenjang::whereNotNull('jenjang_kode')->get()->keyBy(fn ($j) => mb_strtoupper($j->jenjang_kode));

        // total Dashboard per jabatan × jenjang (termasuk baris yang instansinya belum terpetakan) untuk pemeriksaan selisih
        $totalDsb = [];
        foreach ($hasil['baris'] as $r) {
            $jab = $r['kel_jabatan_siasn_id'] ? ($jabatan[mb_strtolower($r['kel_jabatan_siasn_id'])] ?? null) : null;
            $jen = $r['jenjang_kode'] ? ($jenjang[mb_strtoupper($r['jenjang_kode'])] ?? null) : null;
            if ($jab && $jen && $r['jumlah'] !== null) {
                $totalDsb[$jab->id.'|'.$jen->id] = ($totalDsb[$jab->id.'|'.$jen->id] ?? 0) + max(0, $r['jumlah']);
            }
        }

        $tak = [];
        $tertahan = [];   // kombinasi yang ada di Dashboard tetapi jumlahnya kosong: tidak dinolkan
        $catat = function (string $jenis, ?string $kode, ?string $nama = null) use (&$tak) {
            $k = $jenis.': '.($kode ?? '(kosong)').($nama ? " ({$nama})" : '');
            $tak[$k] = ($tak[$k] ?? 0) + 1;
        };

        // satu nilai per instansi × jabatan × jenjang; PNS + PPPK dan baris ganda dijumlahkan
        $agregat = [];
        $belum = 0;
        foreach ($hasil['baris'] as $r) {
            if (! $r['terpetakan'] || ! $r['instansi_siasn_id'] || ! $r['kel_jabatan_siasn_id'] || ! $r['jenjang_kode']) {
                $belum++;
                $kosong = ! $r['instansi_siasn_id'] ? 'instansi' : (! $r['kel_jabatan_siasn_id'] ? 'jabatan' : 'jenjang');
                $catat("belum terpetakan di Dashboard ({$kosong})", null, $r[$kosong === 'instansi' ? 'instansi_nama' : ($kosong === 'jabatan' ? 'kel_jabatan_nama' : 'jenjang_nama')]);

                continue;
            }
            $jab = $jabatan[mb_strtolower($r['kel_jabatan_siasn_id'])] ?? null;
            $jen = $jenjang[mb_strtoupper($r['jenjang_kode'])] ?? null;
            if (! $jab) {
                $catat('kode jabatan tidak dikenal master', $r['kel_jabatan_siasn_id'], $r['kel_jabatan_nama']);
            }
            if (! $jen) {
                $catat('kode jenjang tidak dikenal master', $r['jenjang_kode'], $r['jenjang_nama']);
            }
            if ($jab && $jen && ! $jab->jenjangs->contains('id', $jen->id)) {
                $catat("jenjang {$jen->nama} tidak berlaku untuk {$jab->nama}", $r['jenjang_kode']);
                $jen = null;
            }
            if ($r['jumlah'] === null) {
                $catat(empty($r['disamarkan']) ? 'jumlah kosong' : 'disamarkan Dashboard (angka kecil, 1–4 orang)', $r['instansi_siasn_id'], $r['instansi_nama']);
                if ($jab && $jen) {
                    $tertahan[mb_strtolower($r['instansi_siasn_id']).'|'.$jab->id.'|'.$jen->id] = true;
                }
            }
            if (! $jab || ! $jen || $r['jumlah'] === null) {
                continue;
            }
            $kodeInstansi = mb_strtolower($r['instansi_siasn_id']);
            $k = $kodeInstansi.'|'.$jab->id.'|'.$jen->id;
            $agregat[$k] ??= ['siasn' => $r['instansi_siasn_id'], 'kunci' => $kodeInstansi, 'nama' => $r['instansi_nama'], 'jab' => $jab->id, 'jen' => $jen->id, 'n' => 0];
            $agregat[$k]['n'] += max(0, $r['jumlah']);
        }

        $ringkas = ['per' => $hasil['per'], 'tanggal_data' => $tglData, 'baris' => count($hasil['baris']), 'belum_terpetakan' => $belum];
        if ($uji) {
            return $ringkas + ['impor_id' => null, 'fakta_baru' => 0, 'alias_baru' => 0, 'header_baru' => 0, 'tak_cocok' => $tak, 'siap' => count($agregat)];
        }

        $tulis = DB::transaction(function () use ($agregat, $tertahan, $hasil, $sumber, $tak, $tglData, $pembina, $ringkas) {
            $impor = RekomendasiJfImpor::create(['nama_berkas' => 'API Dashboard ('.$pembina->kode.')', 'jumlah_baris' => count($hasil['baris']), 'peringatan' => array_slice(array_keys($tak), 0, 300)]);
            $alias = $this->petaAlias();
            $faktaBaru = $aliasBaru = $headerBaru = 0;
            foreach ($agregat as $a) {
                if (! isset($alias[$a['kunci']])) {
                    $alias[$a['kunci']] = $this->buatAlias($a['siasn'], $a['nama']);
                    $aliasBaru++;
                }
                $rekom = RekomendasiJf::firstOrCreate(['alias_id' => $alias[$a['kunci']], 'jabatan_pokok_id' => $a['jab']]);
                $headerBaru += $rekom->wasRecentlyCreated ? 1 : 0;
                $faktaBaru += $this->fakta->simpan($rekom, $sumber->id, $a['jen'], $a['n'], $impor->id, $tglData);
            }
            // tarikan kosong tidak menolkan apa pun (lebih mungkin gangguan daripada semua ASN hilang)
            $dinolkan = $hasil['baris'] ? $this->nolkanYangHilang($sumber->id, $agregat, $tertahan, $impor->id, $tglData) : 0;
            $impor->update(['dibuat' => $headerBaru, 'fakta_baru' => $faktaBaru + $dinolkan]);

            return $ringkas + ['impor_id' => $impor->id, 'fakta_baru' => $faktaBaru, 'dinolkan' => $dinolkan, 'alias_baru' => $aliasBaru, 'header_baru' => $headerBaru, 'tak_cocok' => $tak];
        });

        return $tulis + ['selisih' => $this->selisih($sumber->id, $totalDsb)];
    }

    /** Angka salinan (> 0) yang kombinasi instansi × jabatan × jenjangnya tidak ada lagi di Dashboard dicatat 0 sebagai versi baru. */
    private function nolkanYangHilang(int $sumberId, array $agregat, array $tertahan, int $imporId, string $tglData): int
    {
        $n = 0;
        $this->faktaTerbaru($sumberId)->where('kebutuhan_fakta.nilai', '>', 0)
            ->join('instansi_alias as a', 'a.id', '=', 'r.alias_id')->whereNotNull('a.instansi_siasn_id')
            ->get(['kebutuhan_fakta.rekomendasi_jf_id', 'kebutuhan_fakta.jenjang_id', 'r.jabatan_pokok_id', 'a.instansi_siasn_id'])
            ->each(function ($f) use ($sumberId, $agregat, $tertahan, $imporId, $tglData, &$n) {
                $k = mb_strtolower($f->instansi_siasn_id).'|'.$f->jabatan_pokok_id.'|'.$f->jenjang_id;
                if (! isset($agregat[$k]) && ! isset($tertahan[$k])) {
                    $n += $this->fakta->simpan(RekomendasiJf::findOrFail($f->rekomendasi_jf_id), $sumberId, (int) $f->jenjang_id, 0, $imporId, $tglData);
                }
            });

        return $n;
    }

    /** Selisih total salinan vs total Dashboard per jabatan × jenjang (hanya yang berbeda). */
    private function selisih(int $sumberId, array $totalDsb): array
    {
        $lokal = $this->faktaTerbaru($sumberId)
            ->selectRaw('r.jabatan_pokok_id as jab, kebutuhan_fakta.jenjang_id as jen, SUM(kebutuhan_fakta.nilai) as n')
            ->groupBy('r.jabatan_pokok_id', 'kebutuhan_fakta.jenjang_id')->get()
            ->mapWithKeys(fn ($x) => [$x->jab.'|'.$x->jen => (int) $x->n])->all();
        $namaJab = JfJabatanPokok::pluck('nama', 'id');
        $namaJen = JfJenjang::pluck('nama', 'id');

        $hasil = [];
        foreach (array_unique([...array_keys($totalDsb), ...array_keys($lokal)]) as $k) {
            [$dsb, $sal] = [$totalDsb[$k] ?? 0, $lokal[$k] ?? 0];
            if ($dsb !== $sal) {
                [$jab, $jen] = explode('|', $k);
                $hasil[] = ['jabatan' => $namaJab[$jab] ?? $jab, 'jenjang' => $namaJen[$jen] ?? $jen, 'dashboard' => $dsb, 'salinan' => $sal, 'selisih' => $sal - $dsb];
            }
        }
        usort($hasil, fn ($a, $b) => abs($b['selisih']) <=> abs($a['selisih']));

        return $hasil;
    }

    private function faktaTerbaru(int $sumberId)
    {
        return KebutuhanFakta::query()->join('rekomendasi_jf as r', 'r.id', '=', 'kebutuhan_fakta.rekomendasi_jf_id')
            ->where('kebutuhan_fakta.sumber_id', $sumberId)->where('kebutuhan_fakta.is_terbaru', true)->whereNull('kebutuhan_fakta.unit_kerja_id');
    }

    /** instansi_siasn_id (huruf kecil) => id alias tertua yang memakai kode itu. */
    private function petaAlias(): array
    {
        $peta = [];
        foreach (InstansiAlias::whereNotNull('instansi_siasn_id')->orderBy('id')->get(['id', 'instansi_siasn_id']) as $a) {
            $peta[mb_strtolower($a->instansi_siasn_id)] ??= $a->id;
        }

        return $peta;
    }

    /** Alias untuk instansi yang belum punya: lewat referensi instansi BKN bila ada, atau alias bernama sama yang belum berkode. */
    private function buatAlias(string $siasn, ?string $nama): int
    {
        $ref = RefInstansiBkn::whereRaw('LOWER(siasn_id) = ?', [mb_strtolower($siasn)])->first();
        $nama = filled($nama) ? $nama : ($ref?->nama ?? $siasn);
        $normal = InstansiAlias::normalisasi($nama);

        $ada = InstansiAlias::where('nama_normal', $normal)->first();
        if ($ada) {
            // nama sama: alias lama dipakai bila belum berkode; bila berkode lain, nama dibedakan dengan kodenya
            if (blank($ada->instansi_siasn_id)) {
                $ada->update($ref ? ['ref_instansi_id' => $ref->id] : ['instansi_siasn_id' => $siasn]);

                return $ada->id;
            }
            $nama = "{$nama} [{$siasn}]";
            $normal = InstansiAlias::normalisasi($nama);
        }

        $data = ['nama' => $nama, 'nama_normal' => $normal, 'asal' => 'dashboard'];

        return InstansiAlias::create($ref ? $data + ['ref_instansi_id' => $ref->id] : $data + ['instansi_siasn_id' => $siasn])->id;
    }

    private function tanggal(?string $per): ?string
    {
        if (! $per) {
            return null;
        }
        try {
            return Carbon::parse($per)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
