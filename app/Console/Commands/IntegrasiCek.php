<?php

namespace App\Console\Commands;

use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\PusbinKonfigurasiException;
use App\Services\Pusbin\PusbinTidakTersedia;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan kesehatan integrasi, baca saja (DSB-M2). Sama di semua aplikasi:
 *   php artisan integrasi:cek [--tanpa-ping] [--koneksi=pusbin]
 * Keluaran berbahasa biasa. Kode keluar 0 = tidak ada masalah (peringatan boleh ada), 1 = ada masalah.
 * Tidak mengubah data, tidak menampilkan token. Dipakai pula untuk pemeriksaan terjadwal atau sebelum/sesudah memperbarui paket.
 */
class IntegrasiCek extends Command
{
    protected $signature = 'integrasi:cek {--tanpa-ping : lewati panggilan ke DSB (periksa data lokal saja)} {--koneksi=pusbin : kunci koneksi di menu Integrasi → Koneksi}';

    protected $description = 'Periksa kesehatan integrasi dengan DSB (PUSBIN): koneksi, versi paket, referensi, outbox, rekonsiliasi';

    /** Referensi lebih tua dari ini (hari) diberi peringatan: penjadwal sinkron harian tampaknya tidak jalan. */
    private const REFERENSI_USANG_HARI = 3;

    /** @var list<string> */
    private array $masalah = [];

    /** @var list<string> */
    private array $peringatan = [];

    public function handle(): int
    {
        $this->masalah = [];       // objek perintah dipakai ulang bila dipanggil berkali-kali dalam satu proses
        $this->peringatan = [];
        $this->line('Paket klien DSB versi '.Paket::VERSI.' (kontrak API DSB '.Paket::KONTRAK.')');
        $this->cekKoneksi();
        $this->cekReferensi();
        $this->cekOutbox();
        $this->cekRekonsiliasi();

        $this->newLine();
        foreach ($this->peringatan as $p) {
            $this->warn('Peringatan: '.$p);
        }
        foreach ($this->masalah as $m) {
            $this->error('Masalah: '.$m);
        }
        if ($this->masalah) {
            $this->error(count($this->masalah).' masalah ditemukan.');

            return self::FAILURE;
        }
        $this->info($this->peringatan ? 'Tidak ada masalah, '.count($this->peringatan).' peringatan.' : 'Semua baik.');

        return self::SUCCESS;
    }

    private function cekKoneksi(): void
    {
        if ($this->option('tanpa-ping')) {
            $this->line('Koneksi ke DSB: dilewati (--tanpa-ping).');

            return;
        }
        try {
            $p = (new PusbinClient((string) $this->option('koneksi')))->ping();
            $this->info('Koneksi ke DSB: tersambung. Dikenali sebagai "'.($p['client'] ?? '?').'", boleh mengirim '.count((array) ($p['datasets'] ?? [])).' dataset.');
        } catch (PusbinKonfigurasiException|PusbinTidakTersedia $e) {
            $this->masalah[] = 'Tidak bisa tersambung ke DSB: '.$e->getMessage();
        }
    }

    private function cekReferensi(): void
    {
        $jenis = DB::table('referensi_jenis');
        $n = (clone $jenis)->count();
        if ($n === 0) {
            $this->masalah[] = 'Referensi baku belum tersalin dari DSB. Jalankan: php artisan integrasi:sinkron-referensi';

            return;
        }
        $butir = DB::table('referensi_item')->count();
        $tertua = (clone $jenis)->min('disinkron_pada');
        $belum = (clone $jenis)->whereNull('disinkron_pada')->count();
        $this->line("Referensi tersalin: {$n} jenis, {$butir} butir".($tertua ? ', sinkron terlama '.Carbon::parse($tertua)->diffForHumans() : '').'.');
        if ($belum > 0) {
            $this->masalah[] = "{$belum} jenis referensi belum pernah disinkron. Jalankan: php artisan integrasi:sinkron-referensi";
        } elseif ($tertua && Carbon::parse($tertua)->lt(now()->subDays(self::REFERENSI_USANG_HARI))) {
            $this->peringatan[] = 'Referensi terakhir disinkron lebih dari '.self::REFERENSI_USANG_HARI.' hari lalu. Periksa penjadwal (integrasi:sinkron-referensi).';
        }
    }

    private function cekOutbox(): void
    {
        // Paket 2.2.0: baris yang ditandai selesai (diselesaikan_pada) tidak dihitung dan tidak diperingatkan; dihitung terpisah.
        $bisaTandai = Schema::hasColumn('integrasi_outbox', 'diselesaikan_pada');
        if (! $bisaTandai) {
            $this->peringatan[] = 'Kolom penanda selesai belum ada di tabel integrasi_outbox. Salin migrasi paket 2026_12_19_000100_outbox_diselesaikan.php lalu jalankan: php artisan migrate';
        }
        $aktif = fn () => $bisaTandai ? IntegrasiOutbox::whereNull('diselesaikan_pada') : IntegrasiOutbox::query();
        $selesai = $bisaTandai ? IntegrasiOutbox::whereNotNull('diselesaikan_pada')->count() : 0;

        $per = $aktif()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $menunggu = (int) ($per['menunggu'] ?? 0);
        $gagal = (int) ($per['gagal'] ?? 0);
        $sebagian = (int) ($per['sebagian'] ?? 0);
        $itemDitolak = $sebagian ? (int) $aktif()->where('status', 'sebagian')->sum('ditolak') : 0;
        // 'sebagian' = sebagian item ditolak DSB: BUKAN terkirim bersih, jadi dipisahkan dari hitungan terkirim.
        $this->line("Outbox: {$menunggu} menunggu, {$gagal} gagal (diulang otomatis), ".(int) ($per['terkirim'] ?? 0)." terkirim bersih, {$sebagian} sebagian (".$itemDitolak.' item ditolak)'
            .($selesai > 0 ? ", {$selesai} ditandai selesai (riwayat, tidak diperingatkan)." : '.'));
        if ($gagal > 0) {
            $this->masalah[] = "{$gagal} kiriman gagal dan sedang dijadwal ulang. Periksa koneksi/token DSB, lalu lihat menu Integrasi → Outbox.";
        }
        // Ditolak/sebagian hanya dihitung 7 hari terakhir sebagai masalah; yang lebih lama menjadi peringatan sampai ditandai selesai.
        $baru = $aktif()->whereIn('status', ['ditolak', 'sebagian'])->where('updated_at', '>=', now()->subDays(7))->count();
        $sebagianBaru = $aktif()->where('status', 'sebagian')->where('updated_at', '>=', now()->subDays(7))->count();
        if ($sebagian - $sebagianBaru > 0) {                       // yang lama tetap terlihat: peringatan, bukan masalah baru
            $this->peringatan[] = ($sebagian - $sebagianBaru).' kiriman berstatus sebagian lebih lama dari 7 hari (sebagian item ditolak DSB, belum diselesaikan). Buka menu Integrasi → Outbox, baca alasan di galat terakhir. Bila datanya diperbaiki (naikkan versi), Kirim ulang; bila sudah ditangani atau memang tidak perlu dikirim ulang, klik Tandai selesai dan isi catatannya agar peringatan ini tertutup. Item yang hanya diabaikan karena versi lebih lama tidak lagi dihitung ditolak sejak kontrak DSB 1.8.0.';
        }
        if ($baru > 0) {
            $this->masalah[] = "{$baru} kiriman ditolak sebagian atau seluruhnya oleh DSB dalam 7 hari terakhir. Lihat alasannya di menu Integrasi → Outbox.";
        }
        $macet = $aktif()->where('status', 'menunggu')->where('created_at', '<', now()->subHour())->count();
        if ($macet > 0) {
            $this->peringatan[] = "{$macet} kiriman menunggu lebih dari 1 jam. Pastikan worker antrean dan penjadwal (integrasi:kirim) berjalan.";
        }
    }

    private function cekRekonsiliasi(): void
    {
        $r = Paket::rekonsiliasiTerakhir();
        if (! $r) {
            $this->peringatan[] = 'Belum ada hasil rekonsiliasi tercatat. Aplikasi yang punya perintah rekonsiliasi memanggil Paket::catatRekonsiliasi() di akhirnya.';

            return;
        }
        $this->line('Rekonsiliasi terakhir: '.Carbon::parse($r['waktu'])->diffForHumans().', '.($r['cocok'] ? 'cocok' : 'TIDAK cocok').($r['ringkasan'] !== '' ? " ({$r['ringkasan']})" : '').'.');
        if (! $r['cocok']) {
            $this->masalah[] = 'Rekonsiliasi terakhir tidak cocok dengan DSB: '.$r['ringkasan'];
        } elseif (Carbon::parse($r['waktu'])->lt(now()->subDays(2))) {
            $this->peringatan[] = 'Rekonsiliasi terakhir lebih dari 2 hari lalu.';
        }
    }
}
