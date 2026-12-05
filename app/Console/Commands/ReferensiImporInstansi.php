<?php

namespace App\Console\Commands;

use App\Models\Instansi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Muat master instansi dari salinan referensi `instansi` Dashboard (kode SIASN = kunci). Idempoten: instansi yang ID SIASN-nya
 * sudah ada dilewati. Instansi contoh tidak dihapus: --arsip=KODE menonaktifkannya (data dan akunnya tetap utuh).
 */
class ReferensiImporInstansi extends Command
{
    protected $signature = 'referensi:impor-instansi {--dry-run : tampilkan hasil tanpa menyimpan} {--arsip=* : kode instansi contoh yang dinonaktifkan}';

    protected $description = 'Muat master instansi dari referensi Dashboard dan arsipkan instansi contoh';

    public function handle(): int
    {
        $jenisId = DB::table('referensi_jenis')->where('kode', 'instansi')->value('id');
        $butir = $jenisId ? DB::table('referensi_item')->where('jenis_id', $jenisId)->where('aktif', true)->orderBy('nama')->get(['kode', 'nama']) : collect();
        if ($butir->isEmpty()) {
            $this->error('Salinan referensi instansi kosong. Jalankan integrasi:sinkron-referensi lebih dulu.');

            return self::FAILURE;
        }
        $dryRun = (bool) $this->option('dry-run');
        $ada = Instansi::whereNotNull('siasn_instansi_id')->pluck('id', 'siasn_instansi_id')->mapWithKeys(fn ($id, $k) => [mb_strtolower($k) => $id]);
        $kodePakai = Instansi::pluck('id', 'kode')->all();

        $baru = 0;
        foreach ($butir as $b) {
            if (isset($ada[mb_strtolower($b->kode)])) {
                continue;
            }
            $kode = $this->kode($b->kode, $kodePakai);
            $kodePakai[$kode] = true;
            $baru++;
            if (! $dryRun) {
                Instansi::create(['kode' => $kode, 'siasn_instansi_id' => $b->kode, 'nama' => mb_substr($b->nama, 0, 255), 'jenis' => $this->jenis($b->nama)]);
            }
        }

        $arsip = 0;
        foreach ((array) $this->option('arsip') as $kode) {
            $i = Instansi::where('kode', $kode)->where('is_active', true)->first();
            if ($i) {
                $arsip++;
                $dryRun || $i->update(['is_active' => false]);
            }
        }

        $this->line(($dryRun ? 'Akan dimuat' : 'Dimuat').": {$baru} instansi baru (sudah ada: ".($butir->count() - $baru).')');
        $this->line(($dryRun ? 'Akan diarsipkan' : 'Diarsipkan').": {$arsip} instansi contoh");

        return self::SUCCESS;
    }

    private function jenis(string $nama): string
    {
        return match (true) {
            (bool) preg_match('/^pemerintah\s+kab/iu', $nama) => 'kabupaten',
            (bool) preg_match('/^pemerintah\s+kota/iu', $nama) => 'kota',
            (bool) preg_match('/^pemerintah\s+provinsi/iu', $nama) => 'provinsi',
            default => 'pusat',
        };
    }

    /** Kode lokal maks 20 karakter, unik, diturunkan dari ID SIASN. */
    private function kode(string $siasnId, array $dipakai): string
    {
        $dasar = 'S-'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $siasnId), 0, 12));
        $kode = $dasar;
        for ($i = 2; isset($dipakai[$kode]); $i++) {
            $kode = $dasar.'-'.$i;
        }

        return $kode;
    }
}
