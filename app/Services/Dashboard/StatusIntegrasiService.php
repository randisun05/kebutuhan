<?php

namespace App\Services\Dashboard;

use App\Models\ApiConnection;
use App\Models\Instansi;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiPetaLokal;
use App\Services\Referensi\TautanJabatanSiasnService;
use App\Services\Referensi\TautanReferensiService;
use App\Support\Waktu;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Status Integrasi (konsep v2 butir 5): lampu hijau/kuning/merah dan daftar "Perlu tindakan" berbahasa biasa.
 * Hanya membaca data lokal; tidak memanggil Dashboard. Rincian teknis ada di menu Lanjutan.
 */
class StatusIntegrasiService
{
    private const URUTAN = ['hijau' => 0, 'kuning' => 1, 'merah' => 2];

    /** @return array{lampu: string, ringkasan: string, tindakan: array<int, array{tingkat: string, teks: string}>, kartu: array<string, mixed>} */
    public function ringkas(): array
    {
        $tindakan = [];
        $tambah = function (string $tingkat, string $teks) use (&$tindakan) {
            $tindakan[] = ['tingkat' => $tingkat, 'teks' => $teks];
        };

        $koneksi = ApiConnection::kunci('pusbin');
        $tersambung = (bool) ($koneksi && $koneksi->is_active && $koneksi->base_url && $koneksi->token);
        if (! $tersambung) {
            $tambah('merah', 'Belum tersambung ke Dashboard. Isi alamat dan token di menu Lanjutan → Koneksi.');
        } elseif ($koneksi->last_status !== null && ($koneksi->last_status === 0 || $koneksi->last_status >= 400)) {
            $tambah('kuning', 'Panggilan terakhir ke Dashboard gagal. Coba "Uji koneksi" di menu Lanjutan; bila terus gagal, hubungi admin Dashboard.');
        }

        // baris yang ditandai selesai (paket 2.2.0) tidak dihitung sebagai masalah/menunggu
        $outbox = IntegrasiOutbox::whereNull('diselesaikan_pada')->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        if ($n = (int) ($outbox['ditolak'] ?? 0)) {
            $tambah('merah', "{$n} kiriman ditolak Dashboard. Buka Lanjutan → Outbox untuk melihat alasannya, lalu perbaiki datanya dan kirim ulang.");
        }
        if ($n = (int) ($outbox['gagal'] ?? 0)) {
            $tambah('kuning', "{$n} kiriman gagal dan akan dicoba lagi otomatis. Bila tidak kunjung berhasil, periksa koneksi.");
        }
        if ($n = IntegrasiDataset::where('aktif', true)->whereNotNull('terakhir_galat')->count()) {
            $tambah('kuning', "{$n} jenis data gagal diambil untuk dikirim pada percobaan terakhir. Rinciannya ada di Lanjutan → Dataset kirim.");
        }

        if ($n = Instansi::where('is_active', true)->where(fn ($q) => $q->whereNull('siasn_instansi_id')->orWhere('siasn_instansi_id', ''))->count()) {
            $tambah('kuning', "{$n} instansi belum punya ID SIASN, sehingga data Dashboard belum bisa dicocokkan. Isi di menu Instansi.");
        }

        $referensiAda = DB::table('referensi_item')->exists();
        if (! $referensiAda) {
            $tambah('kuning', 'Referensi baku dari Dashboard belum disalin. Jalankan "Sinkron referensi" di Lanjutan → Referensi.');
        } else {
            $belumTertaut = collect(app(TautanReferensiService::class)->ringkasan())->filter(fn ($r) => $r['disinkron'] && $r['persen'] < 99)->count();
            if ($belumTertaut) {
                $tambah('kuning', "{$belumTertaut} data master belum seluruhnya tertaut ke kode baku Dashboard (Lanjutan → Referensi).");
            }
        }
        if ($referensiAda && ($n = app(TautanJabatanSiasnService::class)->belumBertaut())) {
            $tambah('kuning', "{$n} jabatan fungsional belum bertaut ke jabatan SIASN, sehingga existing-nya tampil \"belum ada data\". Pilih jabatan SIASN di menu Jabatan, atau jalankan referensi:tautkan-jabatan untuk yang namanya pasti sama.");
        }
        if ($n = ReferensiPetaLokal::whereIn('status', ['menunggu', 'diusulkan'])->count()) {
            $tambah('kuning', "{$n} nama lokal menunggu dipetakan atau disetujui Dashboard.");
        }

        $rekap = app(RekapDashboardService::class)->disalinPada();
        if (! array_filter($rekap)) {
            $tambah('kuning', 'Rekap ujikom dan pembinaan dari Dashboard belum pernah disalin.');
        } else {
            // batas hari dapat diatur di pengaturan `integrasi.rekap_batas_hari` (A4: bukan angka tetap di kode)
            $batas = max(1, (int) Pengaturan::nilai('integrasi.rekap_batas_hari', 3));
            $nama = ['ukom' => 'ujikom', 'pembinaan' => 'pembinaan'];
            foreach ($rekap as $jenis => $waktu) {
                $umur = $waktu ? (int) Carbon::parse($waktu)->diffInDays(now()) : null;
                if ($umur === null) {
                    $tambah('kuning', "Rekap {$nama[$jenis]} dari Dashboard belum pernah disalin.");
                } elseif ($umur > $batas) {
                    $tambah('kuning', "Rekap {$nama[$jenis]} dari Dashboard terakhir diperbarui {$umur} hari lalu (batas {$batas} hari); periksa penjadwal (integrasi:tarik-rekap).");
                }
            }
        }

        $lampu = collect($tindakan)->pluck('tingkat')->sortByDesc(fn ($t) => self::URUTAN[$t])->first() ?? 'hijau';

        return [
            'lampu' => $lampu,
            'ringkasan' => match ($lampu) {
                'hijau' => 'Semua berjalan baik. Tidak ada yang perlu dilakukan.',
                'kuning' => 'Berjalan, tetapi ada hal yang perlu diperhatikan.',
                default => 'Ada masalah yang perlu segera ditangani.',
            },
            'tindakan' => collect($tindakan)->sortByDesc(fn ($t) => self::URUTAN[$t['tingkat']])->values()->all(),
            'kartu' => [
                'tersambung' => $tersambung,
                'panggilan_terakhir' => $koneksi?->last_called_at?->toIso8601String(),
                'terkirim' => (int) ($outbox['terkirim'] ?? 0),
                'menunggu' => (int) (($outbox['menunggu'] ?? 0) + ($outbox['sebagian'] ?? 0)),
                'terkirim_terakhir' => Waktu::iso(IntegrasiOutbox::where('status', 'terkirim')->max('terkirim_pada')),
                'referensi_disalin' => Waktu::iso(DB::table('referensi_jenis')->max('disinkron_pada')),
                'rekap_ukom' => $rekap['ukom'] ?? null,
                'rekap_pembinaan' => $rekap['pembinaan'] ?? null,
            ],
        ];
    }
}
