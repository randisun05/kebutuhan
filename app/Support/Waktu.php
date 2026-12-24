<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Waktu untuk pengguna: basis data tetap menyimpan UTC (`app.timezone`), sedangkan tanggal di laporan, nama berkas, tahun/bulan
 * berjalan, dan jadwal memakai WIB (`app.zona_tampilan`).
 */
class Waktu
{
    public static function zona(): string
    {
        return config('app.zona_tampilan') ?: config('app.timezone');
    }

    /** Sekarang menurut WIB. Jangan dipakai untuk menyimpan ke atau membandingkan dengan kolom waktu: pakai now(). */
    public static function kini(): Carbon
    {
        return now()->setTimezone(self::zona());
    }

    /** Nilai mentah kolom waktu (UTC, tanpa zona) menjadi ISO berzona supaya peramban tidak menganggapnya waktu setempat. */
    public static function iso(mixed $mentah): ?string
    {
        return $mentah ? Carbon::parse($mentah)->toIso8601String() : null;
    }
}
