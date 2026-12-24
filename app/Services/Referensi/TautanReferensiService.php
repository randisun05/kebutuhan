<?php

namespace App\Services\Referensi;

use App\Models\InstansiAlias;
use App\Services\Pusbin\Referensi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan master lokal SIMONKEB ke referensi baku Dashboard (INTEGRASI.md A5, KEB-02).
 * Master lokal (jabatan pokok, jenjang, instansi pembina, sumber, alias instansi) tetap ada sebagai data, ditambah kolom kode baku.
 * Salinan referensi (referensi_jenis/item/alias) diisi sinkron dari Dashboard (paket integrasi); layanan ini hanya membaca salinan itu
 * untuk memeriksa dan melengkapi tautan, dan tidak pernah menambah butir referensi sendiri.
 * Memakai query builder agar dapat dipanggil dari migrasi maupun seeder.
 */
class TautanReferensiService
{
    /** Master lokal => [tabel, kolom kode baku, jenis referensi, kolom nama]. */
    public const MASTER = [
        'jabatan_pokok' => ['tabel' => 'jf_jabatan_pokok', 'kolom' => 'kel_jabatan_siasn_id', 'jenis' => 'kel-jabatan', 'nama' => 'nama'],
        'jenjang' => ['tabel' => 'jf_jenjang', 'kolom' => 'jenjang_kode', 'jenis' => 'jenjang', 'nama' => 'nama'],
        'instansi_pembina' => ['tabel' => 'instansi_pembina', 'kolom' => 'kode_baku', 'jenis' => 'instansi-pembina', 'nama' => 'nama'],
        'sumber_kebutuhan' => ['tabel' => 'sumber_data', 'kolom' => 'sumber_kebutuhan_kode', 'jenis' => 'sumber-kebutuhan', 'nama' => 'nama'],
        'instansi_alias' => ['tabel' => 'instansi_alias', 'kolom' => 'instansi_siasn_id', 'jenis' => 'instansi', 'nama' => 'nama'],
    ];

    public const STATUS = [
        'tertaut' => 'Tertaut',
        'belum' => 'Belum ditautkan',
        'belum_diverifikasi' => 'Belum diverifikasi (referensi belum disinkron)',
        'tidak_dikenal' => 'Kode tidak ada di referensi',
        'nonaktif' => 'Butir referensi nonaktif',
    ];

    /** Bentuk normal teks, sama dengan Dashboard: huruf kecil, spasi dirapatkan, dipangkas. */
    public static function normal(?string $teks): string
    {
        return Referensi::normal($teks);
    }

    /** Isi kode baku master bawaan dari database/data/tautan-referensi-awal.json; hanya kolom yang masih kosong. */
    public function isiAwal(): int
    {
        $berkas = database_path('data/tautan-referensi-awal.json');
        if (! File::exists($berkas)) {
            return 0;
        }
        $data = json_decode(File::get($berkas), true) ?: [];
        $n = 0;
        foreach (['jabatan_pokok', 'jenjang', 'instansi_pembina', 'sumber_kebutuhan'] as $master) {
            $m = self::MASTER[$master];
            foreach ((array) ($data[$master] ?? []) as $kodeLokal => $kodeBaku) {
                $q = DB::table($m['tabel'])->where('kode', $kodeLokal)->whereNull($m['kolom']);
                // sumber impor bawaan yang baru diberi kode langsung ikut dikirim ke Dashboard (KEB-04; dapat dimatikan di Master JF & Sumber)
                if ($master === 'sumber_kebutuhan' && Schema::hasColumn('sumber_data', 'kirim_ke_dashboard')) {
                    $n += (clone $q)->where('adapter', 'fakta')->update([$m['kolom'] => $kodeBaku, 'kirim_ke_dashboard' => true]);
                }
                $n += $q->update([$m['kolom'] => $kodeBaku]);
            }
        }

        return $n + $this->salinIdInstansiAlias();
    }

    /** Alias instansi yang sudah dipetakan ke ref_instansi_bkn mewarisi ID SIASN-nya (= INSTANSI_ID tabref). */
    public function salinIdInstansiAlias(): int
    {
        $n = 0;
        DB::table('instansi_alias')->whereNull('instansi_siasn_id')->whereNotNull('ref_instansi_id')->orderBy('id')
            ->chunkById(500, function ($baris) use (&$n) {
                $ref = DB::table('ref_instansi_bkn')->whereIn('id', $baris->pluck('ref_instansi_id'))->pluck('siasn_id', 'id');
                foreach ($baris as $b) {
                    if (filled($ref[$b->ref_instansi_id] ?? null)) {
                        $n += DB::table('instansi_alias')->where('id', $b->id)->update(['instansi_siasn_id' => $ref[$b->ref_instansi_id]]);
                        InstansiAlias::tandaiKodeBerubah([$ref[$b->ref_instansi_id]], [$b->id]);
                    }
                }
            });

        return $n;
    }

    /**
     * Lengkapi tautan yang masih kosong dengan mencocokkan nama lokal ke salinan referensi (kode, nama, lalu alias disetujui).
     * Alias instansi yang tetap tidak cocok masuk antrean referensi_peta_lokal (status menunggu) untuk diusulkan ke Dashboard.
     *
     * @return array<string, int> jumlah tautan baru per master
     */
    public function tautkan(): array
    {
        $hasil = ['awal' => $this->isiAwal()];
        foreach (self::MASTER as $master => $m) {
            $jenisId = $this->jenisId($m['jenis']);
            $hasil[$master] = 0;
            if (! $jenisId) {
                continue;
            }
            $kamus = $this->kamus($jenisId);
            $belumCocok = [];
            DB::table($m['tabel'])->whereNull($m['kolom'])->orderBy('id')->get(['id', $m['nama'].' as nama'])
                ->each(function ($b) use ($m, $kamus, &$hasil, $master, &$belumCocok, $jenisId) {
                    $kode = $kamus[self::normal($b->nama)] ?? null;
                    if ($kode) {
                        $hasil[$master] += DB::table($m['tabel'])->where('id', $b->id)->update([$m['kolom'] => $kode]);
                        if ($master === 'instansi_alias') {
                            InstansiAlias::tandaiKodeBerubah([$kode], [$b->id]);
                        }
                        // antrean yang dulu menunggu kini terpetakan (mis. setelah alias disetujui di Dashboard)
                        DB::table('referensi_peta_lokal')->where('jenis_id', $jenisId)->where('nilai_normal', self::normal($b->nama))->update([
                            'status' => 'terpetakan', 'updated_at' => now(),
                            'referensi_item_id' => DB::table('referensi_item')->where('jenis_id', $jenisId)->where('kode', $kode)->value('id'),
                        ]);
                    } else {
                        $belumCocok[$b->id] = $b->nama;
                    }
                });
            if ($master === 'instansi_alias') {
                $this->antrekan($jenisId, $belumCocok);
            }
        }
        $hasil['alias_ref_bkn'] = $this->isiRefInstansiAlias();

        return $hasil;
    }

    /**
     * Kebalikan salinIdInstansiAlias: alias yang sudah ber-kode baku (instansi_siasn_id) tetapi belum dipetakan ke ref_instansi_bkn
     * dipetakan ke baris referensi BKN dengan siasn_id yang sama (mis. nama di Excel berbeda dengan nama tabref). Tanpa ini halaman
     * Perbandingan menandai alias itu "belum dipetakan" dan kolom pegawai/ABK SIMONKEB kosong. Kode sementara Dashboard yang tidak
     * ada di referensi BKN dibiarkan.
     */
    public function isiRefInstansiAlias(): int
    {
        $n = 0;
        DB::table('instansi_alias')->whereNull('ref_instansi_id')->whereNotNull('instansi_siasn_id')->orderBy('id')
            ->chunkById(500, function ($baris) use (&$n) {
                $ref = DB::table('ref_instansi_bkn')->whereIn('siasn_id', $baris->pluck('instansi_siasn_id'))->pluck('id', 'siasn_id');
                foreach ($baris as $b) {
                    if ($id = $ref[$b->instansi_siasn_id] ?? null) {
                        $n += DB::table('instansi_alias')->where('id', $b->id)->update(['ref_instansi_id' => $id, 'updated_at' => now()]);
                    }
                }
            });

        return $n;
    }

    /** Status tautan satu kode terhadap salinan referensi. */
    public function status(?string $kode, string $jenis): array
    {
        if (blank($kode)) {
            return ['status' => 'belum', 'label' => self::STATUS['belum'], 'nama' => null, 'diganti_oleh' => null];
        }
        $jenisId = $this->jenisId($jenis);
        if (! $jenisId) {
            return ['status' => 'belum_diverifikasi', 'label' => self::STATUS['belum_diverifikasi'], 'nama' => null, 'diganti_oleh' => null];
        }
        $item = DB::table('referensi_item')->where('jenis_id', $jenisId)->whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)])->first();
        $status = ! $item ? 'tidak_dikenal' : ($item->aktif ? 'tertaut' : 'nonaktif');

        return ['status' => $status, 'label' => self::STATUS[$status], 'nama' => $item?->nama, 'diganti_oleh' => $item?->diganti_oleh_kode];
    }

    /** Ringkasan tautan per master: total, terisi, terverifikasi (cocok dengan butir aktif), dan persen terisi. */
    public function ringkasan(): array
    {
        return collect(self::MASTER)->map(function ($m, $master) {
            $q = DB::table($m['tabel'])->when($master === 'sumber_kebutuhan', fn ($q) => $q->where('jenis', 'kebutuhan'));
            $total = (clone $q)->count();
            $terisi = (clone $q)->whereNotNull($m['kolom'])->count();
            $jenisId = $this->jenisId($m['jenis']);
            $terverifikasi = null;
            if ($jenisId) {
                $kodeAktif = DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->pluck('kode')->map(fn ($k) => mb_strtolower($k))->flip();
                $terverifikasi = (clone $q)->whereNotNull($m['kolom'])->pluck($m['kolom'])->filter(fn ($k) => isset($kodeAktif[mb_strtolower($k)]))->count();
            }

            return ['jenis' => $m['jenis'], 'total' => $total, 'terisi' => $terisi, 'terverifikasi' => $terverifikasi,
                'disinkron' => (bool) $jenisId, 'persen' => $total ? round($terisi * 100 / $total, 1) : 100.0];
        })->all();
    }

    /** Pilihan butir aktif satu jenis untuk isian form (kosong bila referensi belum disinkron). */
    public function opsi(string $jenis): array
    {
        $jenisId = $this->jenisId($jenis);

        return $jenisId ? DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->orderBy('nama')->get(['kode', 'nama'])
            ->map(fn ($i) => ['kode' => $i->kode, 'nama' => $i->nama])->all() : [];
    }

    /** Apakah kode dikenal pada salinan referensi; null bila referensi jenis itu belum disinkron (tidak dapat diperiksa). */
    public function dikenal(string $kode, string $jenis): ?bool
    {
        $jenisId = $this->jenisId($jenis);

        return $jenisId ? DB::table('referensi_item')->where('jenis_id', $jenisId)->whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)])->exists() : null;
    }

    private function jenisId(string $jenis): ?int
    {
        $id = DB::table('referensi_jenis')->where('kode', $jenis)->value('id');

        return $id && DB::table('referensi_item')->where('jenis_id', $id)->exists() ? (int) $id : null;
    }

    /** teks normal => kode butir aktif, dari kode, nama, lalu alias disetujui (alias menang bila bentrok dengan nama ganda). */
    private function kamus(int $jenisId): array
    {
        $kamus = [];
        $ganda = [];
        foreach (DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->get(['kode', 'nama']) as $i) {
            foreach ([self::normal($i->kode), self::normal($i->nama)] as $k) {
                if (isset($kamus[$k]) && $kamus[$k] !== $i->kode) {
                    $ganda[$k] = true;
                }
                $kamus[$k] = $i->kode;
            }
        }
        // nama yang dipakai lebih dari satu butir tidak dicocokkan otomatis
        $kamus = array_diff_key($kamus, $ganda);
        foreach (DB::table('referensi_alias')->where('jenis_id', $jenisId)->get(['teks_normal', 'kode']) as $a) {
            $kamus[$a->teks_normal] = $a->kode;
        }

        return $kamus;
    }

    /** Masukkan teks lokal yang tidak cocok ke antrean referensi_peta_lokal (dikirim sebagai referensi-usulan oleh paket integrasi). */
    private function antrekan(int $jenisId, array $teks): void
    {
        foreach ($teks as $nama) {
            $normal = self::normal($nama);
            if ($normal === '') {
                continue;
            }
            $ada = DB::table('referensi_peta_lokal')->where('jenis_id', $jenisId)->where('nilai_normal', $normal)->first();
            if (! $ada) {
                DB::table('referensi_peta_lokal')->insert([
                    'jenis_id' => $jenisId, 'nilai_lokal' => mb_substr($nama, 0, 255), 'nilai_normal' => mb_substr($normal, 0, 255),
                    'status' => 'menunggu', 'jumlah_kemunculan' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }
}
