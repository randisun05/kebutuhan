<?php

namespace App\Services\Dashboard;

use App\Models\Instansi;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\SiasnJabatanPeta;
use App\Models\User;
use App\Services\Pusbin\ApiConnections;
use App\Services\Pusbin\PusbinKonfigurasiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * KEB-V2-G3: isian otomatis formulir pegawai dari satu NIP (Dashboard GET /api/v1/jf/ringkas/{nip}, scope `jf-ringkas`).
 * Dipanggil dari server (token tidak pernah ke peramban), tidak menyimpan salinan apa pun, dan hanya mencocokkan lewat
 * kode baku: tidak ada pencocokan nama dan tidak ada master yang dibuat otomatis.
 */
class RingkasNipService
{
    /** Batas di sisi KEB, di bawah batas DSB (30/menit, 300/hari per klien) agar satu pengguna tidak menghabiskan jatah. */
    public const PER_MENIT_PENGGUNA = 10;

    public const PER_HARI_PENGGUNA = 100;

    private const SESI = 'ringkas_nip';

    private const SESI_NILAI = 'ringkas_nip_nilai';

    /** Kolom yang sumbernya Dashboard untuk pegawai JF. */
    public const KOLOM = ['nama' => 'Nama', 'instansi_id' => 'Instansi', 'jabatan_id' => 'Jabatan'];

    public static function sidik(string $nama): string
    {
        return sha1(mb_strtolower(trim($nama)));
    }

    /**
     * Penguncian data pegawai JF: nilai yang sama dengan Dashboard dikunci; kolom terkunci hanya boleh berubah mengikuti Dashboard.
     * Mengembalikan isi kolom kunci_dashboard yang baru, atau melempar galat validasi.
     */
    public static function kunci(array $data, ?Pegawai $pegawai = null): ?string
    {
        $terkunci = array_filter(explode(',', (string) $pegawai?->kunci_dashboard));
        if ($terkunci && $data['nip'] !== $pegawai->nip) {
            throw ValidationException::withMessages(['nip' => 'NIP pegawai JF dari Dashboard tidak dapat diubah.']);
        }
        // NIP kini tidak dikenal Dashboard (bukan JF lagi): kunci dilepas
        if (self::tanda($data['nip']) === true && ! session()->has(self::SESI_NILAI.'.'.sha1($data['nip']))) {
            return null;
        }
        $dashboard = (array) session(self::SESI_NILAI.'.'.sha1($data['nip']), []);
        $sama = fn (string $k) => isset($dashboard[$k])
            && ($k === 'nama' ? self::sidik($data[$k]) === $dashboard[$k] : (int) $data[$k] === (int) $dashboard[$k]);

        $galat = [];
        foreach (self::KOLOM as $k => $label) {
            $tetap = $pegawai && (string) $data[$k] === (string) $pegawai->{$k};
            // pegawai baru wajib mengikuti Dashboard; kolom terkunci tidak boleh diubah di luar nilai Dashboard
            if ((! $pegawai && isset($dashboard[$k]) && ! $sama($k)) || (in_array($k, $terkunci, true) && ! $tetap && ! $sama($k))) {
                $galat[$k] = $label.' pegawai JF berasal dari Dashboard dan tidak dapat diubah di sini.';
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
        $baru = array_values(array_filter(array_keys(self::KOLOM), fn ($k) => in_array($k, $terkunci, true) || $sama($k)));

        return $baru ? implode(',', $baru) : null;
    }

    /**
     * Tanda "perlu diverifikasi" untuk NIP yang disimpan dari formulir, berdasar hasil pencarian pengguna ini di sesi:
     * true = Dashboard tidak mengenalinya (atau di instansi lain), false = ditemukan, null = tidak pernah dicari / Dashboard gangguan.
     */
    public static function tanda(string $nip): ?bool
    {
        return session(self::SESI.'.'.sha1($nip));
    }

    /** @return array{status: string, pesan: string, data?: array<string, mixed>} */
    public function cari(string $nip, User $user): array
    {
        $hasil = $this->tanya($nip, $user);
        if (in_array($hasil['status'], ['ditemukan', 'tidak_ditemukan', 'di_luar_instansi'], true)) {
            session()->put(self::SESI.'.'.sha1($nip), $hasil['status'] !== 'ditemukan');
        }
        if ($hasil['status'] === 'ditemukan') {
            $d = $hasil['data'];
            // hanya sidik nama yang disimpan di sesi, bukan namanya
            session()->put(self::SESI_NILAI.'.'.sha1($nip), array_filter([
                'nama' => self::sidik($d['nama']), 'instansi_id' => $d['instansi_id'], 'jabatan_id' => $d['jabatan_id'],
            ]));
        } elseif ($hasil['status'] === 'tidak_ditemukan') {
            session()->forget(self::SESI_NILAI.'.'.sha1($nip));
        }

        return $hasil;
    }

    private function tanya(string $nip, User $user): array
    {
        $menit = 'ringkas-nip:'.$user->id;
        $hari = 'ringkas-nip-hari:'.$user->id.':'.now()->format('Ymd');
        if (RateLimiter::tooManyAttempts($menit, self::PER_MENIT_PENGGUNA) || RateLimiter::tooManyAttempts($hari, self::PER_HARI_PENGGUNA)) {
            return $this->gagal('batas', 'Terlalu banyak pencarian NIP. Coba lagi nanti, atau isi manual.');
        }
        RateLimiter::hit($menit, 60);
        RateLimiter::hit($hari, 86400);

        try {
            $koneksi = ApiConnections::koneksi('pusbin');
        } catch (PusbinKonfigurasiException) {
            return $this->gagal('belum_aktif', 'Isian otomatis belum tersedia (sambungan ke Dashboard belum diatur). Isi manual.');
        }

        // Tidak lewat PusbinClient: log panggilannya menyimpan path utuh, padahal NIP tidak boleh ikut tercatat.
        $mulai = microtime(true);
        $catat = fn (int $status, ?string $galat = null) => ApiConnections::catat($koneksi, 'GET', '/api/v1/jf/ringkas/{nip}', $status, $mulai, $galat);
        try {
            $res = ApiConnections::http('pusbin')->get('/api/v1/jf/ringkas/'.$nip);
        } catch (ConnectionException) {
            $catat(0, 'tidak terhubung');

            return $this->gagal('gangguan', 'Dashboard sedang tidak bisa diakses. Coba lagi nanti, atau isi manual.');
        }
        $catat($res->status(), $res->successful() || $res->status() === 404 ? null : (string) ($res->json('message') ?? ''));

        if ($res->status() === 404) {
            return $this->gagal('tidak_ditemukan', 'NIP tidak ditemukan di Data JF Dashboard (bukan JF MASN atau tidak aktif). Isi manual; data akan ditandai perlu diverifikasi.');
        }
        if (in_array($res->status(), [401, 403], true)) {
            return $this->gagal('belum_aktif', 'Dashboard belum memberi izin isian otomatis kepada SIMONKEB. Isi manual.');
        }
        if ($res->status() === 429) {
            return $this->gagal('batas', 'Batas pencarian di Dashboard tercapai. Coba lagi nanti, atau isi manual.');
        }
        if (! $res->successful()) {
            return $this->gagal('gangguan', 'Dashboard sedang tidak bisa diakses. Coba lagi nanti, atau isi manual.');
        }
        $d = (array) $res->json('data', []);
        if (blank($d['nama'] ?? null)) {
            return $this->gagal('gangguan', 'Jawaban Dashboard tidak lengkap. Isi manual.');
        }

        // operator instansi tidak boleh melihat data ASN instansi lain
        $instansi = filled($d['instansi_siasn_id'] ?? null)
            ? Instansi::where('is_active', true)->where('siasn_instansi_id', $d['instansi_siasn_id'])->first() : null;
        if ($user->isScopedToInstansi() && (! $instansi || ! $user->canAccessInstansi($instansi->id))) {
            return $this->gagal('di_luar_instansi', 'Menurut Dashboard, NIP ini tidak tercatat di instansi Anda (atau ID SIASN instansi Anda belum diisi). Isi manual.');
        }

        $jabatanId = $this->jabatanId($d['jabatan_siasn_id'] ?? null);

        return [
            'status' => 'ditemukan',
            'pesan' => 'Data ditemukan di Dashboard.',
            'data' => [
                'nama' => (string) $d['nama'],
                'instansi_nama' => $d['instansi'] ?? null,
                'instansi_id' => $instansi?->id,
                'jabatan_nama' => $d['jabatan']['nama'] ?? null,
                'jenjang' => $d['jabatan']['jenjang'] ?? null,
                'jabatan_id' => $jabatanId,
            ],
        ];
    }

    /** Jabatan lokal dari kode jabatan SIASN: master jabatan, lalu peta jabatan SIASN. Null bila tidak ada atau ganda. */
    private function jabatanId(?string $siasnId): ?int
    {
        if (blank($siasnId)) {
            return null;
        }
        $ids = Jabatan::where('is_active', true)->where('siasn_jabatan_id', $siasnId)->pluck('id');
        if ($ids->isEmpty()) {
            $ids = Jabatan::where('is_active', true)
                ->whereIn('id', SiasnJabatanPeta::where('siasn_jabatan_id', $siasnId)->whereNotNull('jabatan_id')->select('jabatan_id'))
                ->pluck('id');
        }

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    private function gagal(string $status, string $pesan): array
    {
        return ['status' => $status, 'pesan' => $pesan];
    }
}
