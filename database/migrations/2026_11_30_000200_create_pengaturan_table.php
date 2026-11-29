<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan sistem yang diatur dari konsol (INTEGRASI.md A4). Bentuknya sama dengan tabel `pengaturan` Dashboard (DSB-04)
 * dan paket integrasi v2. Kunci awal: integrasi.log_retensi_hari (dipakai perintah integrasi:pangkas-log).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('tipe', 20)->default('teks');
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();
        });

        DB::table('pengaturan')->insert([
            'kunci' => 'integrasi.log_retensi_hari', 'nilai' => '90', 'tipe' => 'angka',
            'keterangan' => 'Lama log panggilan API (api_request_logs) disimpan, dalam hari.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
