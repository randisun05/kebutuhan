<?php

namespace App\Support;

use App\Models\Pengaturan;

/**
 * Saklar menu untuk SEMUA pegawai (ABK, usulan, formasi, monitoring unit, ...). Bawaan mati: aplikasi ini dipakai untuk JF Manajemen ASN
 * (keputusan pengguna 25 Des 2026). Hanya menyembunyikan menu, panduan, dan peringatannya; data, rute, dan hak akses tidak berubah.
 * Menu yang termasuk ditandai `umum: true` di Sidebar.vue.
 */
class MenuUmum
{
    private const KUNCI = 'tampilan.menu_umum';

    public static function tampil(): bool
    {
        return (bool) Pengaturan::nilai(self::KUNCI, (bool) config('simonkeb.menu_umum'));
    }

    public static function atur(bool $tampil, ?int $oleh = null): void
    {
        Pengaturan::simpan(self::KUNCI, $tampil, 'boolean', $oleh, 'Tampilkan menu untuk semua pegawai (bukan hanya JF Manajemen ASN)');
    }
}
