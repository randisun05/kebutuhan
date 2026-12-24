<?php

namespace App\Services\Dashboard;

use App\Models\ApiConnection;
use App\Models\Instansi;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiPetaLokal;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\Sambungan;
use App\Services\Referensi\TautanJabatanSiasnService;
use App\Services\Referensi\TautanReferensiService;
use App\Support\Waktu;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Status Integrasi (konsep v2 butir 5): satu keadaan (Lancar, Perlu tindakan, Terputus) dan daftar "Perlu tindakan" berbahasa biasa.
 * Hanya membaca data lokal; tidak memanggil Dashboard. Rincian teknis ada di menu Lanjutan.
 */
class StatusIntegrasiService
{
    private const URUTAN = ['otomatis' => 0, 'kuning' => 1, 'merah' => 2];

    /** @return array{keadaan: array{kode: string, judul: string, kalimat: string}, tindakan: array<int, array{tingkat: string, teks: string}>, kartu: array<string, mixed>} */
    public function ringkas(): array
    {
        $tindakan = [];
        $tambah = function (string $tingkat, string $teks) use (&$tindakan) {
            $tindakan[] = ['tingkat' => $tingkat, 'teks' => $teks];
        };

        $koneksi = ApiConnection::kunci('pusbin');
        $tersambung = (bool) ($koneksi && $koneksi->is_active && $koneksi->base_url && $koneksi->token);

        // baris yang ditandai selesai (paket 2.2.0) tidak dihitung sebagai masalah/menunggu
        $outbox = IntegrasiOutbox::whereNull('diselesaikan_pada')->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        if ($n = (int) (($outbox['ditolak'] ?? 0) + ($outbox['sebagian'] ?? 0))) {
            $tambah('merah', "{$n} kiriman ditolak Dashboard, seluruhnya atau sebagian. Buka Lanjutan → Outbox untuk melihat alasannya, lalu perbaiki datanya dan kirim ulang.");
        }
        if ($n = (int) ($outbox['gagal'] ?? 0)) {
            $macet = IntegrasiOutbox::whereNull('diselesaikan_pada')->where('status', 'gagal')->where('percobaan', '>=', Outbox::MAKS_PERCOBAAN)->exists();
            $tambah($macet ? 'kuning' : 'otomatis', $macet ? "{$n} kiriman berulang kali gagal. Klik Sambungkan untuk mengetahui sebabnya." : "{$n} kiriman tertunda karena gangguan; dicoba lagi otomatis.");
        }
        if ($n = IntegrasiDataset::where('aktif', true)->whereNotNull('terakhir_galat')
            ->whereNotIn('kode', IntegrasiOutbox::whereNull('diselesaikan_pada')->whereIn('status', ['ditolak', 'sebagian', 'gagal'])->select('dataset'))->count()) {
            $tambah('kuning', "{$n} jenis data gagal diambil untuk dikirim pada percobaan terakhir. Rinciannya ada di Lanjutan → Dataset kirim.");
        }

        if ($n = Instansi::where('is_active', true)->where(fn ($q) => $q->whereNull('siasn_instansi_id')->orWhere('siasn_instansi_id', ''))->count()) {
            $tambah('kuning', "{$n} instansi belum punya ID SIASN, sehingga data Dashboard belum bisa dicocokkan. Isi di menu Instansi.");
        }

        $referensiAda = DB::table('referensi_item')->exists();
        if (! $referensiAda) {
            $tambah('kuning', 'Referensi baku dari Dashboard belum disalin. Klik Sambungkan.');
        } else {
            $belumTertaut = collect(app(TautanReferensiService::class)->ringkasan())->filter(fn ($r) => $r['disinkron'] && $r['persen'] < 99)->count();
            if ($belumTertaut) {
                $tambah('kuning', "{$belumTertaut} data master belum seluruhnya tertaut ke kode baku Dashboard (Lanjutan → Referensi).");
            }
        }
        if ($referensiAda && ($n = app(TautanJabatanSiasnService::class)->belumBertaut())) {
            $tambah('kuning', "{$n} jabatan fungsional belum bertaut ke jabatan SIASN, sehingga existing-nya tampil \"belum ada data\". Pilih jabatan SIASN di menu Jabatan, atau klik Sambungkan untuk yang namanya pasti sama.");
        }
        if ($n = ReferensiPetaLokal::whereIn('status', ['menunggu', 'diusulkan'])->count()) {
            $tambah('kuning', "{$n} nama lokal menunggu dipetakan atau disetujui Dashboard.");
        }

        $rekap = app(RekapDashboardService::class)->disalinPada();
        if (! array_filter($rekap)) {
            $tambah('kuning', 'Rekap ujikom dan pembinaan dari Dashboard belum pernah disalin. Klik Sambungkan.');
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

        return [
            'keadaan' => Sambungan::keadaan(collect($tindakan)->where('tingkat', '!=', 'otomatis')->count()),
            'tindakan' => collect($tindakan)->sortByDesc(fn ($t) => self::URUTAN[$t['tingkat']])->values()->all(),
            'kartu' => [
                'tersambung' => $tersambung,
                'panggilan_terakhir' => $koneksi?->last_called_at?->toIso8601String(),
                'terkirim' => (int) ($outbox['terkirim'] ?? 0),
                'menunggu' => (int) (($outbox['menunggu'] ?? 0) + ($outbox['gagal'] ?? 0)),
                'terkirim_terakhir' => Waktu::iso(IntegrasiOutbox::where('status', 'terkirim')->max('terkirim_pada')),
                'referensi_disalin' => Waktu::iso(DB::table('referensi_jenis')->max('disinkron_pada')),
                'rekap_ukom' => $rekap['ukom'] ?? null,
                'rekap_pembinaan' => $rekap['pembinaan'] ?? null,
            ],
        ];
    }
}
