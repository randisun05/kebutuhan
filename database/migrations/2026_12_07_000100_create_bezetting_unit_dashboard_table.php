<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agregat bezetting JF per unit kerja SIASN dari Dashboard (GET /api/v1/jf/bezetting-unit, scope jf-agregat-unit).
        // Diizinkan oleh KEB-05 final (ADR-0005): hanya angka agregat, tanpa NIP/nama. Kunci unit = instansi_siasn_id + unor_id (nama tidak unik).
        Schema::create('bezetting_unit_dashboard', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64)->index();
            $t->string('unor_id', 64)->nullable();
            $t->string('unor_nama')->nullable();
            $t->boolean('tanpa_unit_kerja')->default(false);
            $t->string('kel_jabatan_siasn_id', 64)->nullable();
            $t->string('jabatan_siasn_id', 64)->nullable()->index();
            $t->string('jenjang_kode', 16)->nullable();
            $t->unsignedInteger('jumlah')->default(0);
            $t->timestamp('disalin_pada')->nullable();

            $t->index(['instansi_siasn_id', 'unor_id']);
        });

        // Padanan unit SIASN -> unit kerja KEB. Berkunci instansi_siasn_id + unor_id, bukan nama. Tanpa baris = belum dipadankan.
        Schema::create('padanan_unit_siasn', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64);
            $t->string('unor_id', 64);
            $t->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $t->foreignId('dipadankan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();

            $t->unique(['instansi_siasn_id', 'unor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('padanan_unit_siasn');
        Schema::dropIfExists('bezetting_unit_dashboard');
    }
};
