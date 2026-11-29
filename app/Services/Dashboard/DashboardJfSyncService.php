<?php

namespace App\Services\Dashboard;

use App\Models\InstansiAlias;
use App\Models\InstansiPembina;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\RefInstansiBkn;
use App\Models\RekomendasiJf;
use App\Models\RekomendasiJfImpor;
use App\Models\SumberData;
use App\Services\KebutuhanFaktaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * KEB-03: menulis bezetting dari GET /api/v1/jf/bezetting Dashboard ke kebutuhan_fakta (berversi) untuk sumber ber-adapter "dashboard"
 * milik satu pembina. Pencocokan hanya lewat kode baku (INTEGRASI.md A5): instansi_siasn_id, kel_jabatan_siasn_id, jenjang_kode.
 * Baris berkode null (belum terpetakan di Dashboard) atau berkode yang tidak dikenal master SIMONKEB dilaporkan, tidak membuat master baru.
 * PNS dan PPPK dijumlahkan per instansi × jabatan × jenjang.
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
        $tglData = $this->tanggal($hasil['per']) ?? now()->toDateString();

        $jabatan = JfJabatanPokok::where('pembina_id', $pembina->id)->whereNotNull('kel_jabatan_siasn_id')->with('jenjangs:id')->get()
            ->keyBy(fn ($j) => mb_strtolower($j->kel_jabatan_siasn_id));
        $jenjang = JfJenjang::whereNotNull('jenjang_kode')->get()->keyBy(fn ($j) => mb_strtoupper($j->jenjang_kode));

        $tak = [];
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
                $catat('jumlah kosong', $r['instansi_siasn_id'], $r['instansi_nama']);
            }
            if (! $jab || ! $jen || $r['jumlah'] === null) {
                continue;
            }
            $kodeInstansi = mb_strtolower($r['instansi_siasn_id']);
            $k = $kodeInstansi.'|'.$jab->id.'|'.$jen->id;
            $agregat[$k] ??= ['siasn' => $r['instansi_siasn_id'], 'kunci' => $kodeInstansi, 'nama' => $r['instansi_nama'], 'jab' => $jab->id, 'jen' => $jen->id, 'n' => 0];
            $agregat[$k]['n'] += max(0, $r['jumlah']);
        }

        $ringkas = ['per' => $hasil['per'], 'baris' => count($hasil['baris']), 'belum_terpetakan' => $belum];
        if ($uji) {
            return $ringkas + ['impor_id' => null, 'fakta_baru' => 0, 'alias_baru' => 0, 'header_baru' => 0, 'tak_cocok' => $tak, 'siap' => count($agregat)];
        }

        return DB::transaction(function () use ($agregat, $hasil, $sumber, $tak, $tglData, $pembina, $ringkas) {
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
            $impor->update(['dibuat' => $headerBaru, 'fakta_baru' => $faktaBaru]);

            return $ringkas + ['impor_id' => $impor->id, 'fakta_baru' => $faktaBaru, 'alias_baru' => $aliasBaru, 'header_baru' => $headerBaru, 'tak_cocok' => $tak];
        });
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
