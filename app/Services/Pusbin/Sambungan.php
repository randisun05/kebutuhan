<?php

namespace App\Services\Pusbin;

use App\Models\ApiConnection;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Tombol "Sambungkan" (paket 2.4.0): dari alamat dan token sampai data mengalir, tanpa menyentuh menu teknis.
 *
 * Layar memanggil jalankan() satu langkah demi satu langkah menurut rencana(); langkah yang `gagal` menghentikan urutan dengan satu pesan
 * berisi apa yang harus dilakukan. Semua langkah aman diulang. Tidak ada jalur baru: isinya perintah dan outbox yang sama dengan penjadwal.
 * Yang berbeda tiap aplikasi (dataset, izin baca, perintah pencocokan dan penarikan) ada di config/sambungan.php.
 */
class Sambungan
{
    /** Sisa kiriman di atas batas ini diteruskan penjadwal (integrasi:kirim tiap menit). */
    public const BATAS_DETIK = 20;

    public function __construct(private PusbinClient $client, private Outbox $outbox) {}

    /** @return list<array{kode: string, nama: string}> */
    public function rencana(): array
    {
        $langkah = [['kode' => 'koneksi', 'nama' => 'Memeriksa alamat dan token'], ['kode' => 'acuan', 'nama' => 'Menyamakan daftar acuan']];
        foreach (config('sambungan.kirim', []) as $kode => $nama) {
            $langkah[] = ['kode' => "kirim:$kode", 'nama' => "Mengirim $nama"];
        }
        if (config('sambungan.ambil')) {
            $langkah[] = ['kode' => 'ambil', 'nama' => 'Mengambil data dari Dashboard'];
        }

        return [...$langkah, ['kode' => 'cek', 'nama' => 'Mencocokkan jumlah data']];
    }

    /**
     * @param  array{base_url?: ?string, token?: ?string, oleh?: mixed}  $isian  hanya dipakai langkah "koneksi"
     * @return array{status: string, pesan: string} status: selesai | perhatian | dilewati | gagal (berhenti)
     */
    public function jalankan(string $langkah, array $isian = []): array
    {
        if (! in_array($langkah, array_column($this->rencana(), 'kode'), true)) {
            return self::hasil('gagal', 'Langkah tidak dikenal. Muat ulang halaman ini lalu coba lagi.');
        }
        @set_time_limit(300);
        try {
            return match (true) {
                $langkah === 'koneksi' => $this->koneksi($isian),
                $langkah === 'acuan' => $this->acuan(),
                $langkah === 'ambil' => $this->ambil(),
                $langkah === 'cek' => $this->cek(),
                default => $this->kirim(substr($langkah, 6)),
            };
        } catch (PusbinTidakTersedia|PusbinKonfigurasiException $e) {
            return self::hasil('gagal', self::artiGalat($e->getMessage()));
        } catch (\Throwable $e) {
            Log::error('Sambungkan: langkah gagal', ['langkah' => $langkah, 'galat' => $e->getMessage()]);

            return self::hasil('gagal', 'Terjadi kesalahan di aplikasi ini. Klik Sambungkan sekali lagi; bila tetap gagal, minta pengelola teknis melihat log aplikasi.');
        }
    }

    /**
     * Satu keadaan untuk admin.
     *
     * @param  int  $tindakan  jumlah hal yang benar-benar menunggu manusia (yang pulih sendiri tidak dihitung)
     * @return array{kode: string, judul: string, kalimat: string}
     */
    public static function keadaan(int $tindakan): array
    {
        $c = ApiConnection::kunci('pusbin');
        if (! $c || ! $c->is_active || ! $c->base_url || $c->getRawOriginal('token') === null) {
            return ['kode' => 'terputus', 'judul' => 'Terputus', 'kalimat' => 'Belum tersambung ke Dashboard. Data tetap tersimpan di sini dan dikirim setelah tersambung.'];
        }
        $s = $c->last_status;
        if ($s !== null && ((int) $s === 0 || (int) $s === 401 || $s >= 500)) {
            return ['kode' => 'terputus', 'judul' => 'Terputus', 'kalimat' => self::artiStatus((int) $s).' Data tetap tersimpan di sini dan dikirim setelah tersambung.'];
        }
        if (in_array((int) $s, [403, 404], true)) {
            return ['kode' => 'tindakan', 'judul' => 'Perlu tindakan', 'kalimat' => self::artiStatus((int) $s)];
        }
        if ($tindakan > 0) {
            return ['kode' => 'tindakan', 'judul' => 'Perlu tindakan', 'kalimat' => "Tersambung, tetapi ada $tindakan hal yang perlu Anda kerjakan di bawah."];
        }

        return ['kode' => 'lancar', 'judul' => 'Lancar', 'kalimat' => 'Data terkirim dan terambil otomatis. Tidak ada yang perlu dikerjakan.'];
    }

    /** Alamat untuk mengisi awal formulir; token tidak pernah dikembalikan. @return array{base_url: string, token_terisi: bool} */
    public static function formulir(): array
    {
        $c = ApiConnection::kunci('pusbin');

        return ['base_url' => (string) $c?->base_url, 'token_terisi' => $c?->getRawOriginal('token') !== null];
    }

    /** Koneksi baru hanya tersimpan bila terbukti bisa dipakai; yang lama tidak pernah tertimpa isian yang salah. */
    private function koneksi(array $isian): array
    {
        $url = preg_replace('#/api/v1$#', '', rtrim(trim((string) ($isian['base_url'] ?? '')), '/'));
        $token = trim((string) ($isian['token'] ?? ''));
        if (! preg_match('#^https?://[^\s/?\#@]+(/[^\s?\#]*)?$#i', $url) || strlen($url) > 255) {
            return self::hasil('gagal', 'Alamat Dashboard belum benar. Salin alamatnya dari Dashboard, menu Peta Integrasi (diawali http:// atau https://).');
        }

        // Isian yang sama dengan yang tersimpan diuji apa adanya, supaya kegagalannya tercatat dan keadaan() ikut berubah.
        $lama = ApiConnection::kunci('pusbin');
        if ($lama?->is_active && $lama->token && $lama->base_url === $url && ($token === '' || hash_equals((string) $lama->token, $token))) {
            $ping = $this->client->ping();

            return self::hasilPing($ping, $this->periksaPing($ping));
        }

        DB::beginTransaction();
        try {
            $c = ApiConnection::firstOrNew(['key' => 'pusbin']);
            if ($token === '' && ! $c->token) {
                DB::rollBack();

                return self::hasil('gagal', 'Token belum diisi. Buat tokennya di Dashboard, menu Peta Integrasi, tombol Siapkan.');
            }
            $c->forceFill(['base_url' => $url, 'is_active' => true, 'timeout' => $c->timeout ?: 15, 'updated_by' => $isian['oleh'] ?? $c->updated_by]);
            if ($token !== '') {
                $c->token = $token;
            }
            $c->save();
            $ping = $this->client->ping();
            $galat = $this->periksaPing($ping);
            $galat ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return self::hasilPing($ping, $galat);
    }

    private static function hasilPing(array $ping, ?string $galat): array
    {
        return $galat ? self::hasil('gagal', $galat) : self::hasil('selesai', 'Tersambung. Dashboard mengenali aplikasi ini sebagai "'.$ping['client'].'".');
    }

    private function periksaPing(array $ping): ?string
    {
        if (! isset($ping['client'], $ping['datasets'])) {
            return 'Alamat itu menjawab, tetapi bukan Dashboard. Salin alamatnya dari Dashboard, menu Peta Integrasi.';
        }
        $kirim = array_diff(array_keys(config('sambungan.kirim', [])), (array) $ping['datasets']);
        $baca = array_diff(config('sambungan.baca', []), (array) ($ping['read_scopes'] ?? []));

        return $kirim || $baca
            ? "Token ini milik \"{$ping['client']}\" dan izinnya belum cukup untuk aplikasi ini. Bila namanya salah, pakai token yang benar. Bila benar, buka Dashboard, menu Peta Integrasi, klik Lengkapi izin, lalu klik Sambungkan lagi."
            : null;
    }

    private function acuan(): array
    {
        foreach (['integrasi:sinkron-referensi', ...config('sambungan.acuan', [])] as $perintah) {
            if ($galat = $this->perintah($perintah)) {
                return self::hasil('gagal', 'Daftar acuan belum bisa disamakan. '.$galat);
            }
        }
        // Dinyalakan hanya pada penyambungan pertama. Sesudah ada yang terkirim, saklar yang dimatikan admin dihormati.
        $kode = array_keys(config('sambungan.kirim', []));
        if (! IntegrasiOutbox::whereIn('dataset', $kode)->whereNotNull('terkirim_pada')->exists()) {
            IntegrasiDataset::whereIn('kode', $kode)->update(['aktif' => true]);
        }

        return self::hasil('selesai', 'Daftar acuan sudah sama dengan Dashboard.');
    }

    private function kirim(string $kode): array
    {
        $ds = IntegrasiDataset::where('kode', $kode)->first();
        if (! $ds) {
            return self::hasil('gagal', "Pengaturan kiriman \"$kode\" belum ada. Minta pengelola teknis menjalankan php artisan migrate.");
        }
        if (! $ds->aktif) {
            return self::hasil('dilewati', 'Sengaja dimatikan admin. Nyalakan di menu Lanjutan bila ingin dikirim.');
        }
        $this->outbox->antrekan($ds);

        $sampai = microtime(true) + self::BATAS_DETIK;
        $diterima = $ditolak = 0;
        foreach ($this->outbox->jatuhTempo($kode)->pluck('id') as $id) {
            if (microtime(true) > $sampai) {
                break;
            }
            $baris = IntegrasiOutbox::find($id);
            if (! $baris || ! in_array($baris->status, IntegrasiOutbox::STATUS_TERBUKA, true)) {
                continue;                                                 // sudah dikirim penjadwal
            }
            $baris = $this->outbox->kirim($baris);
            if ($baris->status === 'gagal' || $baris->status === 'menunggu') {
                return self::hasil('gagal', self::artiGalat((string) $baris->galat_terakhir));
            }
            $diterima += (int) $baris->diterima;
            $ditolak += $baris->status === 'ditolak' ? (int) $baris->jumlah_item : (int) $baris->ditolak;
        }
        $sisa = $this->sisa([$kode]);
        $pesan = $diterima || $ditolak ? "$diterima data diterima." : ($sisa ? '' : 'Tidak ada data baru.');
        $pesan .= $sisa ? " $sisa kiriman lagi diteruskan otomatis." : '';

        return $ditolak
            ? self::hasil('perhatian', trim("$pesan $ditolak data ditolak; alasannya ada di bagian Perlu tindakan."))
            : self::hasil('selesai', trim($pesan));
    }

    private function ambil(): array
    {
        foreach (config('sambungan.ambil', []) as $perintah) {
            if ($galat = $this->perintah($perintah)) {
                return self::hasil('gagal', 'Data dari Dashboard belum bisa diambil. '.$galat);
            }
        }

        return self::hasil('selesai', 'Data dari Dashboard sudah diambil.');
    }

    private function cek(): array
    {
        if ($n = $this->sisa(array_keys(config('sambungan.kirim', [])))) {
            return self::hasil('perhatian', "$n kiriman masih berjalan otomatis; jumlahnya dicocokkan besok pagi.");
        }
        Artisan::call('integrasi:rekonsiliasi');
        $r = Paket::rekonsiliasiTerakhir();

        return $r && $r['cocok']
            ? self::hasil('selesai', 'Jumlah data di kedua sisi cocok.')
            : self::hasil('perhatian', 'Jumlah data di kedua sisi belum cocok'.($r && $r['ringkasan'] ? " ({$r['ringkasan']})" : '').'. Dicocokkan lagi otomatis besok pagi; bila masih muncul, hubungi pengelola teknis.');
    }

    private function sisa(array $kode): int
    {
        return IntegrasiOutbox::whereIn('dataset', $kode)->whereIn('status', IntegrasiOutbox::STATUS_TERBUKA)->whereNull('diselesaikan_pada')->count();
    }

    /** @return string|null pesan bila perintah gagal */
    private function perintah(string $perintah): ?string
    {
        if (Artisan::call($perintah) === 0) {
            return null;
        }
        $baris = array_values(array_filter(array_map('trim', explode("\n", Artisan::output()))));

        return self::artiGalat((string) collect($baris)->last(fn ($b) => preg_match('/gagal|HTTP|DSB|belum/i', $b), end($baris) ?: ''));
    }

    /** Terjemahkan pesan teknis klien menjadi apa yang harus dilakukan. */
    public static function artiGalat(string $pesan): string
    {
        return match (true) {
            str_contains($pesan, 'tidak terjangkau') => self::artiStatus(0),
            str_contains($pesan, 'Alamat IP') => 'Dashboard menolak alamat IP server ini. Tambahkan IP server ini di Dashboard, menu Manajemen API.',
            str_contains($pesan, 'kedaluwarsa') => 'Token sudah kedaluwarsa. Ganti token di Dashboard, menu Manajemen API, lalu tempel token barunya di sini.',
            (bool) preg_match('/HTTP (401|403|404)/', $pesan, $m) => self::artiStatus((int) $m[1]),
            (bool) preg_match('/galat (5\d\d)/', $pesan, $m) => self::artiStatus((int) $m[1]),
            str_contains($pesan, '429') => 'Dashboard sedang membatasi permintaan. Tunggu satu menit, lalu klik Sambungkan lagi.',
            default => mb_substr($pesan, 0, 300),
        };
    }

    private static function artiStatus(int $status): string
    {
        return match (true) {
            $status === 0 => 'Dashboard tidak bisa dihubungi dari server ini. Periksa alamatnya, dan pastikan Dashboard menyala serta jaringannya terbuka.',
            $status === 401 => 'Token ditolak Dashboard. Salin ulang token, atau ganti token di Dashboard, menu Manajemen API.',
            $status === 403 => 'Izin aplikasi ini di Dashboard belum cukup atau aksesnya dinonaktifkan. Buka Dashboard, menu Peta Integrasi, lalu klik Lengkapi izin.',
            $status === 404 => 'Alamat itu bukan Dashboard. Salin alamatnya dari Dashboard, menu Peta Integrasi.',
            default => "Dashboard sedang bermasalah (kode $status). Coba lagi beberapa menit lagi; bila tetap begitu, hubungi pengelola Dashboard.",
        };
    }

    /** @return array{status: string, pesan: string} */
    private static function hasil(string $status, string $pesan): array
    {
        return compact('status', 'pesan');
    }
}
