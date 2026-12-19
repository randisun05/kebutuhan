<?php

namespace App\Services\Pusbin;

use App\Models\Pengaturan;

/**
 * Identitas paket klien (DSB-M2): nomor versi yang terbaca program, dan catatan rekonsiliasi terakhir.
 *
 * VERSI   semver paket ini. Naikkan bersama docs/klien-laravel/CHANGELOG.md setiap isi paket berubah:
 *         PATCH = perbaikan tanpa perubahan perilaku, MINOR = tambahan yang kompatibel, MAJOR = perubahan yang memaksa aplikasi menyesuaikan.
 * KONTRAK versi docs/openapi.yaml DSB yang dikodekan paket ini (diuji sama dengan openapi.yaml di DSB).
 *
 * Aplikasi yang punya perintah rekonsiliasi memanggil Paket::catatRekonsiliasi() di akhirnya, agar integrasi:cek bisa melaporkannya.
 */
class Paket
{
    public const VERSI = '2.1.0';

    public const KONTRAK = '1.6.0';

    public const KUNCI_REKONSILIASI = 'integrasi.rekonsiliasi_terakhir';

    /** Catat hasil rekonsiliasi. $ringkasan berbahasa biasa dan tanpa data pribadi (mis. "hasil-ukom 36 = 36"). */
    public static function catatRekonsiliasi(bool $cocok, string $ringkasan): void
    {
        Pengaturan::simpan(self::KUNCI_REKONSILIASI, [
            'waktu' => now()->toIso8601String(), 'cocok' => $cocok, 'ringkasan' => mb_substr($ringkasan, 0, 300),
        ], 'json');
    }

    /** @return array{waktu:string, cocok:bool, ringkasan:string}|null */
    public static function rekonsiliasiTerakhir(): ?array
    {
        $n = Pengaturan::nilai(self::KUNCI_REKONSILIASI);

        return is_array($n) && isset($n['waktu'], $n['cocok']) ? $n + ['ringkasan' => ''] : null;
    }
}
