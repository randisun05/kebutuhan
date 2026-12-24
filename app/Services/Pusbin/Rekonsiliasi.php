<?php

namespace App\Services\Pusbin;

use App\Models\IntegrasiOutbox;
use Illuminate\Support\Carbon;

/**
 * Bandingkan catatan DSB (GET /api/v1/ingest/{dataset}/status) dengan outbox aplikasi (2.3.0).
 *
 * Hanya RENTANG hari terakhir yang dibandingkan (`sejak`, kontrak 1.9.0), karena log DSB dipangkas menurut retensinya. Yang dianggap selisih
 * hanya bila DSB mencatat LEBIH SEDIKIT daripada yang menurut aplikasi sudah diterima. DSB mencatat lebih banyak itu wajar: baris yang
 * dikirim ulang tercatat dua kali di DSB tetapi hanya sekali di outbox.
 */
class Rekonsiliasi
{
    public const RENTANG_HARI = 30;

    /** Kelonggaran beda jam antar-server dan jeda antara pencatatan DSB dan outbox. */
    private const LONGGAR_JAM = 2;

    public function __construct(private PusbinClient $client) {}

    /**
     * Melempar galat klien bila status DSB tidak dapat dibaca.
     *
     * @return array{cocok: bool, dsb: int, aplikasi: int, tertahan: int, ditolak_dsb: int, hari: int, terakhir: ?string, catatan: list<string>}
     */
    public function periksa(string $dataset): array
    {
        $dsb = $this->client->ambil("/api/v1/ingest/{$dataset}/status", ['sejak' => now()->subDays(self::RENTANG_HARI)->subHours(self::LONGGAR_JAM)->toIso8601String()]);
        $hari = max(1, min(self::RENTANG_HARI, ((int) ($dsb['log_retensi_hari'] ?? 90)) - 1));
        $sejak = now()->subDays($hari);

        $outbox = fn () => IntegrasiOutbox::where('dataset', $dataset);
        $aplikasi = (int) $outbox()->whereIn('status', ['terkirim', 'sebagian'])
            ->where(fn ($q) => $q->where('terkirim_pada', '>=', $sejak)->orWhere(fn ($w) => $w->whereNull('terkirim_pada')->where('updated_at', '>=', $sejak)))
            ->sum('diterima');
        // baris yang baru saja diantrekan belum "tertahan"
        $tertahan = $outbox()->whereNull('diselesaikan_pada')
            ->where(fn ($q) => $q->whereIn('status', ['gagal', 'ditolak'])->orWhere(fn ($w) => $w->where('status', 'menunggu')->where('created_at', '<', Carbon::now()->subHour())))
            ->count();
        $diterima = (int) ($dsb['item_diterima_total'] ?? 0);

        $catatan = [];
        if ($diterima < $aplikasi) {
            $catatan[] = "item diterima {$hari} hari terakhir menurut Dashboard {$diterima}, menurut outbox {$aplikasi}";
        }
        if ($tertahan > 0) {
            $catatan[] = "{$tertahan} baris outbox belum terkirim";
        }

        return ['cocok' => $catatan === [], 'dsb' => $diterima, 'aplikasi' => $aplikasi, 'tertahan' => $tertahan,
            'ditolak_dsb' => (int) ($dsb['item_ditolak_total'] ?? 0), 'hari' => $hari, 'terakhir' => $dsb['terakhir']['waktu'] ?? null, 'catatan' => $catatan];
    }
}
