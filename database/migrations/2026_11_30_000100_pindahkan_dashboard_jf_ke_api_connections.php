<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Migrasi satu kali (KEB-01): pengaturan API Dashboard lama dari .env (DASHBOARD_JF_*) disalin ke api_connections kunci `pusbin`.
 * Setelah ini .env tidak dibaca lagi; pengaturan diubah di menu Integrasi. base_url disimpan tanpa akhiran /api atau /api/v1
 * (jalur /api/v1 ditambahkan klien sesuai kontrak Dashboard).
 */
return new class extends Migration
{
    public function up(): void
    {
        $base = trim((string) env('DASHBOARD_JF_BASE_URL', ''));
        if ($base !== '' && ! DB::table('api_connections')->where('key', 'pusbin')->exists()) {
            $base = preg_replace('#/api(/v1)?/*$#i', '', rtrim($base, '/'));
            $token = trim((string) env('DASHBOARD_JF_TOKEN', ''));
            DB::table('api_connections')->insert([
                'key' => 'pusbin',
                'base_url' => $base,
                'token' => $token !== '' ? Crypt::encryptString($token) : null,
                'timeout' => max(1, min(120, (int) env('DASHBOARD_JF_TIMEOUT', 30))),
                'is_active' => filter_var(env('DASHBOARD_JF_ENABLED', false), FILTER_VALIDATE_BOOL),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('sumber_data')->where('kode', 'bezetting_dashboard')->where('keterangan', 'like', '%DASHBOARD_JF_%')
            ->update(['keterangan' => 'Data JF dari API Dashboard (kondisi kini). Aktifkan setelah koneksi Dashboard diatur di menu Integrasi.']);
    }

    public function down(): void
    {
        // data yang sudah dipindahkan tidak dikembalikan ke .env
    }
};
