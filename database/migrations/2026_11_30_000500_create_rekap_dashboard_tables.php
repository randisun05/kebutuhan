<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KEB-06: salinan berkala rekap dari Dashboard (DSB-07, docs/integrasi/draf-dsb07.md di pusbin-laravel). Rekap adalah agregat yang
 * dihitung ulang Dashboard, jadi salinan diganti utuh setiap penarikan (perintah integrasi:tarik-rekap). Hanya untuk konteks di halaman
 * Perbandingan Kebutuhan JF; tidak dipakai dalam rumus kebutuhan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_ukom', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64)->nullable()->index();
            $t->string('instansi_nama', 255)->nullable();
            $t->string('periode_ref', 60);
            $t->string('jenis_ujian_kode', 16)->nullable();
            $t->unsignedInteger('daftar')->default(0);
            $t->unsignedInteger('batal')->default(0);
            $t->unsignedInteger('hadir')->default(0);
            $t->unsignedInteger('lulus')->default(0);
            $t->unsignedInteger('tidak_lulus')->default(0);
            $t->decimal('tingkat_lulus', 6, 4)->nullable();
            $t->boolean('terpetakan')->default(true);
            $t->timestamp('disalin_pada');
        });

        Schema::create('rekap_pembinaan', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64)->nullable()->index();
            $t->string('instansi_nama', 255)->nullable();
            $t->unsignedInteger('kegiatan_diikuti')->default(0);
            $t->unsignedInteger('peserta_hadir')->default(0);
            $t->unsignedInteger('peserta_terdaftar')->default(0);
            $t->unsignedInteger('konsultasi')->default(0);
            $t->date('terakhir_dibina')->nullable();
            $t->boolean('terpetakan')->default(true);
            $t->timestamp('disalin_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_pembinaan');
        Schema::dropIfExists('rekap_ukom');
    }
};
