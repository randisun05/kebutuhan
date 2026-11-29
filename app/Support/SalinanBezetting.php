<?php

namespace App\Support;

use App\Models\InstansiPembina;
use App\Models\Pengaturan;
use App\Models\SumberData;
use Illuminate\Support\Carbon;

/**
 * Catatan penarikan bezetting dari API Dashboard per instansi pembina (disimpan di tabel `pengaturan`, kunci integrasi.bezetting.{kode}):
 * waktu berhasil terakhir, tanggal data, jumlah angka yang dinolkan, selisih total salinan vs Dashboard, dan galat terakhir.
 * Dipakai penanda umur data di halaman Rekomendasi JF / Perbandingan dan kartu di menu Integrasi.
 */
class SalinanBezetting
{
    /** Salinan dianggap usang bila tarikan berhasil terakhir lebih lama dari ini (hari). */
    public const BATAS_HARI = 2;

    public static function kunci(InstansiPembina $p): string
    {
        return 'integrasi.bezetting.'.$p->kode;
    }

    public static function catatBerhasil(InstansiPembina $p, array $h): void
    {
        Pengaturan::simpan(self::kunci($p), [
            'berhasil' => now()->toIso8601String(), 'per' => $h['per'] ?? null, 'tanggal_data' => $h['tanggal_data'] ?? null,
            'baris' => $h['baris'] ?? 0, 'fakta_baru' => $h['fakta_baru'] ?? 0, 'dinolkan' => $h['dinolkan'] ?? 0,
            'tak_cocok' => array_sum($h['tak_cocok'] ?? []), 'selisih' => array_slice($h['selisih'] ?? [], 0, 50),
            'gagal' => null,
        ], 'json', null, 'Catatan tarikan bezetting dari Dashboard (otomatis)');
    }

    public static function catatGagal(InstansiPembina $p, string $pesan): void
    {
        $lama = (array) Pengaturan::nilai(self::kunci($p), []);
        Pengaturan::simpan(self::kunci($p), ['gagal' => ['waktu' => now()->toIso8601String(), 'pesan' => mb_substr($pesan, 0, 300)]] + $lama,
            'json', null, 'Catatan tarikan bezetting dari Dashboard (otomatis)');
    }

    /** Status salinan untuk satu pembina; null bila pembina tidak memakai sumber Dashboard yang aktif. */
    public static function status(?int $pembinaId): ?array
    {
        $p = $pembinaId ? InstansiPembina::find($pembinaId) : null;
        if (! $p || ! SumberData::where('pembina_id', $p->id)->where('adapter', 'dashboard')->where('is_active', true)->exists()) {
            return null;
        }
        $c = (array) Pengaturan::nilai(self::kunci($p), []);
        $berhasil = isset($c['berhasil']) ? Carbon::parse($c['berhasil']) : null;
        $umur = $berhasil ? (int) floor(abs($berhasil->diffInHours(now())) / 24) : null;

        return [
            'pembina' => $p->nama, 'berhasil' => $c['berhasil'] ?? null, 'per' => $c['per'] ?? null, 'tanggal_data' => $c['tanggal_data'] ?? null,
            'umur_hari' => $umur, 'usang' => $umur === null || $umur >= self::BATAS_HARI, 'gagal' => $c['gagal'] ?? null,
            'dinolkan' => $c['dinolkan'] ?? 0, 'tak_cocok' => $c['tak_cocok'] ?? 0, 'selisih' => $c['selisih'] ?? [],
        ];
    }

    /** Status untuk semua pembina yang memakai sumber Dashboard aktif (kartu menu Integrasi). */
    public static function semua(): array
    {
        return SumberData::where('adapter', 'dashboard')->where('is_active', true)->pluck('pembina_id')->unique()
            ->map(fn ($id) => self::status($id))->filter()->values()->all();
    }
}
