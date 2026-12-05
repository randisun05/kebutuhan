<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salinan agregat bezetting JF dari Dashboard (GET /api/v1/jf/bezetting). Hanya angka agregat, tanpa data per orang.
        // jumlah NULL = disamarkan Dashboard (kurang dari ambang): bukan nol.
        Schema::create('bezetting_dashboard', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64)->nullable()->index();
            $t->string('instansi_nama')->nullable();
            $t->string('kel_jabatan_siasn_id', 64)->nullable();
            $t->string('kel_jabatan_nama')->nullable();
            $t->string('jabatan_siasn_id', 64)->nullable();
            $t->string('jenjang_kode', 16)->nullable();
            $t->string('jenjang_nama', 64)->nullable();
            $t->string('jenis_asn', 16)->nullable();
            $t->unsignedInteger('jumlah')->nullable();
            $t->boolean('disamarkan')->default(false);
            $t->boolean('terpetakan')->default(true);
            $t->timestamp('disalin_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bezetting_dashboard');
    }
};
