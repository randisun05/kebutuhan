<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paket klien 2.2.0 (DSB-M5): penanda "ditandai selesai" pada baris outbox `sebagian`/`gagal`, agar peringatan integrasi:cek dapat
 * ditutup dengan sengaja tanpa menghapus riwayat. Aditif dan aman diulang: kolom yang sudah ada dilewati, status baris tidak diubah.
 * Salin berkas ini ke database/migrations aplikasi lalu `php artisan migrate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('integrasi_outbox')) {
            return;                                  // tabel dibuat migrasi paket 2026_12_03_000100 yang harus berjalan lebih dulu
        }
        foreach (['diselesaikan_pada' => fn (Blueprint $t) => $t->timestamp('diselesaikan_pada')->nullable(),
            'diselesaikan_oleh' => fn (Blueprint $t) => $t->string('diselesaikan_oleh', 100)->nullable(),
            'catatan_selesai' => fn (Blueprint $t) => $t->text('catatan_selesai')->nullable()] as $kolom => $buat) {
            if (! Schema::hasColumn('integrasi_outbox', $kolom)) {
                Schema::table('integrasi_outbox', $buat);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('integrasi_outbox')) {
            foreach (['diselesaikan_pada', 'diselesaikan_oleh', 'catatan_selesai'] as $kolom) {
                if (Schema::hasColumn('integrasi_outbox', $kolom)) {
                    Schema::table('integrasi_outbox', fn (Blueprint $t) => $t->dropColumn($kolom));
                }
            }
        }
    }
};
