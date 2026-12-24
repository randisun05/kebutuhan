<?php

namespace App\Http\Controllers;

use App\Jobs\KirimKePusbin;
use App\Models\ApiConnection;
use App\Models\ApiRequestLog;
use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Models\ReferensiJenis;
use App\Models\ReferensiPetaLokal;
use App\Services\Dashboard\StatusIntegrasiService;
use App\Services\Pusbin\Outbox;
use App\Services\Pusbin\PusbinClient;
use App\Services\Pusbin\Referensi;
use App\Services\Pusbin\Sambungan;
use App\Services\Pusbin\SinkronReferensi;
use App\Services\Pusbin\SumberDataset;
use App\Services\Referensi\TautanReferensiService;
use App\Support\JadwalIntegrasi;
use App\Support\SalinanBezetting;
use Cron\CronExpression;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Konsol Integrasi (A7): Koneksi, Dataset Kirim, Outbox, Referensi, Log, Pengaturan. Hanya untuk admin sistem (gate kelola-integrasi).
 * Token tidak pernah dikirim ke browser; kosongkan isian token untuk mempertahankan yang lama.
 *
 * Tambahan KEB (di luar paket): jam tarik bezetting dari Dashboard (KEB-03) dan tautan master lokal ke kode baku (KEB-02).
 */
class IntegrasiController extends Controller
{
    /** Status Integrasi: satu keadaan, tombol Sambungkan, dan daftar "Perlu tindakan" berbahasa biasa. Rincian teknis di lanjutan(). */
    public function status(StatusIntegrasiService $status, Sambungan $sambungan)
    {
        return Inertia::render('Integrasi/Status', $status->ringkas() + ['sambungkan' => ['langkah' => $sambungan->rencana(), 'formulir' => Sambungan::formulir()]]);
    }

    /** Satu langkah tombol "Sambungkan"; layar memanggilnya berurutan. Perubahan koneksi tercatat di log audit lewat model. */
    public function sambungkan(Request $request, Sambungan $sambungan)
    {
        $d = $request->validate(['langkah' => ['required', 'string', 'max:60'], 'base_url' => ['nullable', 'string', 'max:300'], 'token' => ['nullable', 'string', 'max:500']]);

        return response()->json($sambungan->jalankan($d['langkah'], $d + ['oleh' => $request->user()?->getAuthIdentifier()]));
    }

    /** Lanjutan (admin teknis): koneksi, dataset, outbox, referensi, log. */
    public function index(Request $request)
    {
        $koneksi = ApiConnection::kunci('pusbin');
        $status = $request->query('status');

        return Inertia::render('Integrasi/Index', [
            'koneksi' => $koneksi ? [
                'base_url' => $koneksi->base_url, 'timeout' => $koneksi->timeout, 'is_active' => $koneksi->is_active,
                'token_terisi' => $koneksi->getRawOriginal('token') !== null, 'last_called_at' => $koneksi->last_called_at?->toIso8601String(),
                'last_status' => $koneksi->last_status,
            ] : null,
            'datasets' => IntegrasiDataset::orderBy('kode')->get()->map(fn ($d) => [
                'id' => $d->id, 'kode' => $d->kode, 'kelas_sumber' => $d->kelas_sumber, 'aktif' => $d->aktif, 'jadwal_cron' => $d->jadwal_cron,
                'ukuran_batch' => $d->ukuran_batch, 'kursor' => $d->kursor, 'terakhir_berhasil_pada' => $d->terakhir_berhasil_pada?->toIso8601String(),
                'terakhir_galat' => $d->terakhir_galat,
                // yang ditandai selesai dipisah (kunci "selesai") agar tidak ikut lencana status bermasalah
                'outbox' => IntegrasiOutbox::where('dataset', $d->kode)->whereNull('diselesaikan_pada')->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')
                    ->when(IntegrasiOutbox::where('dataset', $d->kode)->whereNotNull('diselesaikan_pada')->count(), fn ($c, $n) => $c->put('selesai', $n)),
            ]),
            // filter status=selesai menampilkan baris yang ditandai selesai (apa pun statusnya)
            'outbox' => IntegrasiOutbox::when($status === 'selesai', fn ($q) => $q->whereNotNull('diselesaikan_pada'), fn ($q) => $q->when($status, fn ($w) => $w->where('status', $status)))->latest('id')->limit(100)
                ->get(['id', 'dataset', 'idempotency_key', 'jumlah_item', 'status', 'percobaan', 'jadwal_berikut', 'diterima', 'ditolak', 'galat_terakhir', 'terkirim_pada', 'created_at', 'diselesaikan_pada', 'diselesaikan_oleh', 'catatan_selesai']),
            'ringkasanOutbox' => [
                'perlu_perhatian' => IntegrasiOutbox::whereNull('diselesaikan_pada')->whereIn('status', ['sebagian', 'gagal', 'ditolak'])->count(),
                'ditandai_selesai' => IntegrasiOutbox::whereNotNull('diselesaikan_pada')->count(),
            ],
            'referensi' => ReferensiJenis::withCount(['items', 'items as aktif_count' => fn ($q) => $q->where('aktif', true)])->orderBy('kode')->get()
                ->map(fn ($j) => ['kode' => $j->kode, 'nama' => $j->nama, 'versi_data' => $j->versi_data, 'items_count' => $j->items_count,
                    'aktif_count' => $j->aktif_count, 'disinkron_pada' => $j->disinkron_pada?->toIso8601String()]),
            'petaMenunggu' => ReferensiPetaLokal::with('jenis:id,kode')->whereIn('status', ['menunggu', 'diusulkan'])->orderByDesc('jumlah_kemunculan')->limit(200)->get()
                ->map(fn ($p) => ['id' => $p->id, 'jenis' => $p->jenis?->kode, 'nilai_lokal' => $p->nilai_lokal, 'status' => $p->status, 'jumlah' => $p->jumlah_kemunculan]),
            'log' => ApiRequestLog::where('direction', 'out')->latest('id')->limit(100)->get(['id', 'method', 'path', 'status', 'duration_ms', 'error', 'created_at']),
            'retensiHari' => (int) Pengaturan::nilai('integrasi.log_retensi_hari', 90),
            'filterStatus' => $status,
            // tambahan KEB
            'jamTarik' => JadwalIntegrasi::jamHarian(JadwalIntegrasi::cron('integrasi.tarik_bezetting_cron', '30 2 * * *')),
            'tautan' => app(TautanReferensiService::class)->ringkasan(),
            'salinanBezetting' => SalinanBezetting::semua(),
        ]);
    }

    public function simpanKoneksi(Request $request)
    {
        $d = $request->validate([
            'base_url' => ['required', 'url', 'max:255', 'regex:#^https?://#'],
            'token' => ['nullable', 'string', 'max:500'],
            'timeout' => ['required', 'integer', 'min:1', 'max:120'],
            'is_active' => ['boolean'],
        ]);
        if (str_ends_with(rtrim($d['base_url'], '/'), '/api/v1')) {
            throw ValidationException::withMessages(['base_url' => 'Isi alamat dasar tanpa /api/v1.']);
        }
        $koneksi = ApiConnection::firstOrNew(['key' => 'pusbin']);
        $koneksi->fill(['base_url' => rtrim($d['base_url'], '/'), 'timeout' => $d['timeout'], 'is_active' => (bool) ($d['is_active'] ?? true), 'updated_by' => $request->user()?->getAuthIdentifier()]);
        if (! empty($d['token'])) {
            $koneksi->token = $d['token'];
        }
        if (! $koneksi->exists && empty($d['token'])) {
            throw ValidationException::withMessages(['token' => 'Token wajib diisi pada koneksi baru.']);
        }
        $koneksi->save();

        return back()->with('success', 'Koneksi DSB disimpan.');
    }

    public function uji(PusbinClient $client)
    {
        try {
            $p = $client->ping();

            return back()->with('success', 'Terhubung ke DSB sebagai "'.($p['client'] ?? '?').'". Dataset yang boleh dikirim: '.implode(', ', (array) ($p['datasets'] ?? [])).'.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Uji koneksi gagal: '.$e->getMessage());
        }
    }

    public function tambahDataset(Request $request)
    {
        return $this->simpanDataset($request, null);
    }

    public function ubahDataset(Request $request, IntegrasiDataset $dataset)
    {
        return $this->simpanDataset($request, $dataset);
    }

    private function simpanDataset(Request $request, ?IntegrasiDataset $dataset)
    {
        $d = $request->validate([
            'kode' => $dataset ? ['prohibited'] : ['required', 'regex:/^[a-z0-9][a-z0-9\-]{1,59}$/', 'unique:integrasi_dataset,kode'],
            'kelas_sumber' => ['required', 'string', 'max:255'],
            'aktif' => ['boolean'],
            'jadwal_cron' => ['nullable', 'string', 'max:60'],
            'ukuran_batch' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
        if (! class_exists($d['kelas_sumber']) || ! is_subclass_of($d['kelas_sumber'], SumberDataset::class)) {
            throw ValidationException::withMessages(['kelas_sumber' => 'Kelas tidak ada atau tidak mengimplementasikan SumberDataset.']);
        }
        if (($d['jadwal_cron'] ?? null) && ! CronExpression::isValidExpression($d['jadwal_cron'])) {
            throw ValidationException::withMessages(['jadwal_cron' => 'Ekspresi cron tidak sah (contoh: */15 * * * *).']);
        }
        ($dataset ?? new IntegrasiDataset(['kode' => $d['kode']]))->fill([
            'kelas_sumber' => $d['kelas_sumber'], 'aktif' => (bool) ($d['aktif'] ?? false), 'jadwal_cron' => ($d['jadwal_cron'] ?? null) ?: null, 'ukuran_batch' => $d['ukuran_batch'],
        ])->save();

        return back()->with('success', 'Dataset disimpan.');
    }

    /** Ambil perubahan sekarang dan kirim outbox dataset ini. Dengan backfill=1: kursor diulang dari awal (kirim ulang semua). */
    public function kirimSekarang(Request $request, IntegrasiDataset $dataset, Outbox $outbox)
    {
        if ($request->boolean('backfill')) {
            $dataset->forceFill(['kursor' => null])->save();
        }
        try {
            $baru = $outbox->antrekan($dataset);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengambil perubahan: '.$e->getMessage());
        }
        $hasil = $outbox->jatuhTempo($dataset->kode)->limit(200)->get()->map(fn ($b) => $outbox->kirim($b)->status)->countBy();

        return back()->with('success', "{$baru} baris outbox baru; ".collect($hasil)->map(fn ($n, $s) => "{$s} {$n}")->implode(', '));
    }

    public function kirimUlang(IntegrasiOutbox $outbox, Outbox $layanan)
    {
        $layanan->siapkanUlang($outbox);
        KirimKePusbin::dispatch($outbox->id)->afterCommit();

        return back()->with('success', "Outbox #{$outbox->id} diantrekan ulang.");
    }

    /** DSB-M5: tutup peringatan baris sebagian/gagal dengan catatan alasan. Tidak menghapus, tidak mengubah status, tidak mengirim ulang. */
    public function tandaiSelesai(Request $request, IntegrasiOutbox $outbox, Outbox $layanan)
    {
        $d = $request->validate(['catatan' => ['required', 'string', 'max:500']]);
        $oleh = $request->user();
        try {
            $layanan->tandaiSelesai($outbox, $d['catatan'], (string) ($oleh?->name ?? $oleh?->getAuthIdentifier() ?? 'tidak diketahui'));
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['catatan' => $e->getMessage()]);
        }
        \Illuminate\Support\Facades\Log::info('Integrasi: outbox ditandai selesai', ['outbox' => $outbox->id, 'dataset' => $outbox->dataset, 'oleh' => $outbox->diselesaikan_oleh]);

        return back()->with('success', "Outbox #{$outbox->id} ditandai selesai. Baris tetap tersimpan sebagai riwayat.");
    }

    public function sinkronReferensi(SinkronReferensi $sinkron)
    {
        try {
            $h = $sinkron->jalankan();
        } catch (\Throwable $e) {
            return back()->with('error', 'Sinkron referensi gagal: '.$e->getMessage());
        }

        return back()->with('success', 'Sinkron referensi: '.collect($h)->map(fn ($x, $k) => "{$k} {$x['butir']}")->implode(', '));
    }

    public function usulkan(Request $request, Referensi $referensi)
    {
        $d = $request->validate(['aplikasi' => ['required', 'string', 'max:30']]);

        return back()->with('success', 'Diusulkan ke DSB: '.$referensi->usulkan($d['aplikasi']).' nilai lokal (terkirim lewat outbox).');
    }

    public function simpanPengaturan(Request $request)
    {
        $d = $request->validate(['retensi_hari' => ['required', 'integer', 'min:1', 'max:3650']]);
        Pengaturan::simpan('integrasi.log_retensi_hari', $d['retensi_hari'], 'angka', $request->user()?->getAuthIdentifier(), 'Retensi log panggilan integrasi (hari)');

        return back()->with('success', 'Pengaturan disimpan.');
    }

    // ---- Tambahan KEB ----

    /** Jam tarik bezetting harian (KEB-03), disimpan sebagai cron di pengaturan integrasi.tarik_bezetting_cron. */
    public function simpanJadwal(Request $request)
    {
        $d = $request->validate(['jam' => ['required', 'date_format:H:i']]);
        [$jam, $menit] = array_map('intval', explode(':', $d['jam']));
        Pengaturan::simpan('integrasi.tarik_bezetting_cron', "{$menit} {$jam} * * *", 'teks', $request->user()?->getAuthIdentifier(), 'Jadwal tarik bezetting JF dari Dashboard (cron)');

        return back()->with('success', "Bezetting ditarik setiap hari pukul {$d['jam']}.");
    }

    /** Isi kode baku master lokal yang masih kosong dari salinan referensi (KEB-02). */
    public function tautkan(TautanReferensiService $ref)
    {
        $n = collect($ref->tautkan())->sum();

        return back()->with('success', "Penautan selesai: {$n} tautan baru diisi (kode baku dan pemetaan alias ke referensi BKN).");
    }
}
