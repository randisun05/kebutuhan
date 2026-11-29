<?php

namespace App\Support;

use App\Models\Pengaturan;
use Cron\CronExpression;
use Throwable;

/** Jadwal tugas integrasi yang diatur dari menu Integrasi (tabel pengaturan), dengan cadangan bila DB belum siap atau isinya rusak. */
class JadwalIntegrasi
{
    public static function cron(string $kunci, string $bawaan): string
    {
        try {
            $cron = (string) Pengaturan::nilai($kunci, $bawaan);
        } catch (Throwable) {
            // tabel belum ada (instalasi baru, migrate belum jalan)
            return $bawaan;
        }

        return CronExpression::isValidExpression($cron) ? $cron : $bawaan;
    }

    /** "HH:MM" dari cron harian "M H * * *", atau null bila bukan jadwal harian sederhana. */
    public static function jamHarian(string $cron): ?string
    {
        return preg_match('/^(\d{1,2}) (\d{1,2}) \* \* \*$/', trim($cron), $m) ? sprintf('%02d:%02d', $m[2], $m[1]) : null;
    }
}
