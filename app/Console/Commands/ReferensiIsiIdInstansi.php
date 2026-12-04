<?php

namespace App\Console\Commands;

use App\Models\Instansi;
use App\Services\Referensi\TautanReferensiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Isi ID Instansi SIASN master instansi dari salinan referensi `instansi` Dashboard (tanpa memanggil layanan apa pun).
 * Hanya mengisi yang kosong dan cocok pasti: nama atau alias disetujui, tepat satu kandidat, ID belum dipakai instansi lain.
 */
class ReferensiIsiIdInstansi extends Command
{
    protected $signature = 'referensi:isi-id-instansi {--dry-run : tampilkan hasil tanpa menyimpan}';

    protected $description = 'Isi ID Instansi SIASN master instansi dari salinan referensi Dashboard';

    /** Badan baru yang tidak boleh memakai ID Kementerian BUMN lama. */
    private const ID_WAJIB = ['badan pengaturan badan usaha milik negara' => 'c8c99326-166c-4eef-bcd1-0578fe4afd2d'];

    public function handle(): int
    {
        $jenisId = DB::table('referensi_jenis')->where('kode', 'instansi')->value('id');
        $butir = DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->get(['kode', 'nama']);
        if ($butir->isEmpty()) {
            $this->error('Salinan referensi instansi kosong. Jalankan integrasi:sinkron-referensi lebih dulu.');

            return self::FAILURE;
        }
        $aktif = $butir->pluck('kode')->flip();
        $kamus = [];
        foreach ($butir as $b) {
            $kamus[$this->normal($b->nama)][$b->kode] = true;
        }
        foreach (DB::table('referensi_alias')->where('jenis_id', $jenisId)->get(['teks_normal', 'kode']) as $a) {
            if (isset($aktif[$a->kode])) {
                $kamus[$this->normal($a->teks_normal)][$a->kode] = true;
            }
        }

        $dryRun = (bool) $this->option('dry-run');
        $terisi = $ragu = $takKetemu = [];
        foreach (Instansi::orderBy('id')->get() as $instansi) {
            if (filled($instansi->siasn_instansi_id)) {
                continue;
            }
            $nama = $this->normal($instansi->nama);
            $kandidat = array_keys($kamus[$nama] ?? []);
            $wajib = self::ID_WAJIB[$nama] ?? null;
            if (! $kandidat) {
                $takKetemu[] = $instansi->nama;
            } elseif (count($kandidat) > 1 || ($wajib && strcasecmp($kandidat[0], $wajib) !== 0)) {
                $ragu[] = $instansi->nama.' — kandidat: '.implode(', ', $kandidat);
            } elseif (Instansi::whereRaw('LOWER(siasn_instansi_id) = ?', [mb_strtolower($kandidat[0])])->exists()) {
                $ragu[] = $instansi->nama.' — ID '.$kandidat[0].' sudah dipakai instansi lain';
            } else {
                $terisi[] = $instansi->nama.' = '.$kandidat[0];
                if (! $dryRun) {
                    $instansi->update(['siasn_instansi_id' => $kandidat[0]]);
                }
            }
        }

        foreach ([($dryRun ? 'Akan diisi' : 'Terisi') => $terisi, 'Ragu (periksa manual)' => $ragu, 'Tidak ketemu' => $takKetemu] as $judul => $daftar) {
            $this->line($judul.': '.count($daftar));
            foreach ($daftar as $baris) {
                $this->line('  - '.$baris);
            }
        }

        return self::SUCCESS;
    }

    /** Normalisasi aman: huruf/spasi, dan singkatan "Kab." = "Kabupaten". */
    private function normal(string $nama): string
    {
        return TautanReferensiService::normal(preg_replace('/\bkab\.\s*/iu', 'kabupaten ', $nama));
    }
}
