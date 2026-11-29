<?php

use App\Integrasi\Sumber\KebutuhanJf;
use App\Integrasi\Sumber\RekomendasiJf;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KEB-04: SIMONKEB mengirim `rekomendasi-jf` dan `kebutuhan-jf` ke Dashboard lewat outbox Paket Integrasi.
 *  - sumber_data.kirim_ke_dashboard: sumber mana yang angkanya dikirim (diatur di menu Master JF & Sumber). Bawaan: sumber impor yang
 *    sudah punya kode sumber-kebutuhan. Sumber ber-adapter dashboard (berasal dari Dashboard) tidak pernah dikirim balik.
 *  - integrasi_dataset: dua dataset didaftarkan nonaktif; administrator mengaktifkannya di menu Integrasi setelah koneksi siap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumber_data', fn (Blueprint $t) => $t->boolean('kirim_ke_dashboard')->default(false));
        DB::table('sumber_data')->where('adapter', 'fakta')->whereNotNull('sumber_kebutuhan_kode')->update(['kirim_ke_dashboard' => true]);

        foreach (['rekomendasi-jf' => RekomendasiJf::class, 'kebutuhan-jf' => KebutuhanJf::class] as $kode => $kelas) {
            if (! DB::table('integrasi_dataset')->where('kode', $kode)->exists()) {
                DB::table('integrasi_dataset')->insert([
                    'kode' => $kode, 'kelas_sumber' => $kelas, 'aktif' => false, 'jadwal_cron' => '*/15 * * * *', 'ukuran_batch' => 500,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('integrasi_dataset')->whereIn('kode', ['rekomendasi-jf', 'kebutuhan-jf'])->delete();
        Schema::table('sumber_data', fn (Blueprint $t) => $t->dropColumn('kirim_ke_dashboard'));
    }
};
