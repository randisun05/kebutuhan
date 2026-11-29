<?php

namespace App\Support;

use App\Models\Pengaturan;
use Throwable;

/**
 * KEB-05 (tahap saklar): jalur JF lama milik SIMONKEB, yaitu `jf:sync` (API pembina BKN lewat JfAsnSyncService) dan `jf:impor-ujikom`
 * (membaca database ujikom). Sesuai INTEGRASI.md A3, data JF diambil dari Dashboard; saklar ini mematikan jalur lama tanpa menghapus
 * kodenya. Bawaan: aktif (perilaku lama tetap) sampai administrator mematikannya di menu Integrasi.
 */
class SinkronJfLama
{
    public const KUNCI = 'integrasi.sinkron_jf_lama_aktif';

    public static function aktif(): bool
    {
        try {
            return (bool) Pengaturan::nilai(self::KUNCI, true);
        } catch (Throwable) {
            return true;
        }
    }

    public static function pesanMati(): string
    {
        return 'Sinkron JF lama dimatikan di menu Integrasi (data JF kini diambil dari Dashboard). Nyalakan lagi di sana bila memang diperlukan.';
    }
}
