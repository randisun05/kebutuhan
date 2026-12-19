<?php

namespace App\Services\Referensi;

use App\Models\Jabatan;
use Illuminate\Support\Facades\DB;

/**
 * KEB-M3: menautkan jabatan fungsional KEB (satu jabatan per jenjang) ke ID jabatan SIASN per jenjang
 * (`jabatans.siasn_jabatan_id`) dari referensi baku Dashboard yang sudah tersalin.
 *
 * Aturan "jangan menebak": hanya jabatan yang namanya sama persis (setelah dinormalkan) dengan SATU butir referensi aktif yang
 * dipakai otomatis. Nama kembar di referensi (ganda) atau tidak ditemukan dibiarkan kosong dan tampil di daftar "perlu dipadankan"
 * untuk dipilih admin lewat menu Jabatan. Aditif dan dapat diulang: tidak mengubah jabatan yang sudah bertaut, tidak menghapus atau
 * memindahkan ABK, usulan, atau rekomendasi yang merujuk jabatan itu.
 */
class TautanJabatanSiasnService
{
    private const JENIS_REFERENSI = 'jabatan-fungsional';

    /** @return array{pasti: array<int, array<string, mixed>>, ganda: array<int, array<string, mixed>>, tidak_ada: array<int, array<string, mixed>>, terisi: int, referensi_ada: bool} */
    public function usulan(): array
    {
        $jenisId = DB::table('referensi_jenis')->where('kode', self::JENIS_REFERENSI)->value('id');
        $peta = $jenisId
            ? DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->whereNull('diganti_oleh_kode')->get(['kode', 'nama'])
                ->groupBy(fn ($r) => $this->normal($r->nama))
            : collect();

        $hasil = ['pasti' => [], 'ganda' => [], 'tidak_ada' => [], 'terisi' => 0, 'referensi_ada' => $peta->isNotEmpty()];
        foreach (Jabatan::where('jenis', 'fungsional')->where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'siasn_jabatan_id']) as $j) {
            if (filled($j->siasn_jabatan_id)) {
                $hasil['terisi']++;

                continue;
            }
            $cocok = $peta->get($this->normal($j->nama), collect());
            $baris = ['id' => $j->id, 'kode' => $j->kode, 'nama' => $j->nama];
            if ($cocok->count() === 1) {
                $hasil['pasti'][] = $baris + ['siasn_jabatan_id' => $cocok->first()->kode];
            } elseif ($cocok->count() > 1) {
                $hasil['ganda'][] = $baris + ['calon' => $cocok->count()];
            } else {
                $hasil['tidak_ada'][] = $baris;
            }
        }

        return $hasil;
    }

    /** Terapkan hanya yang pasti. Mengembalikan jumlah jabatan yang ditautkan. */
    public function tautkan(): int
    {
        $n = 0;
        foreach ($this->usulan()['pasti'] as $r) {
            // satu ID SIASN hanya boleh dipakai satu jabatan KEB, agar existing tidak terhitung ganda
            if (Jabatan::where('siasn_jabatan_id', $r['siasn_jabatan_id'])->exists()) {
                continue;
            }
            Jabatan::whereKey($r['id'])->whereNull('siasn_jabatan_id')->first()?->update(['siasn_jabatan_id' => $r['siasn_jabatan_id']]);
            $n++;
        }

        return $n;
    }

    /** Jumlah jabatan fungsional aktif yang belum bertaut (untuk Status Integrasi). */
    public function belumBertaut(): int
    {
        return Jabatan::where('jenis', 'fungsional')->where('is_active', true)->where(fn ($q) => $q->whereNull('siasn_jabatan_id')->orWhere('siasn_jabatan_id', ''))->count();
    }

    private function normal(?string $nama): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower((string) $nama)));
    }
}
