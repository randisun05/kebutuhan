<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salinan agregat proyeksi pensiun JF dari Dashboard (GET /api/v1/jf/pensiun). jumlah NULL = disamarkan, bukan nol.
        Schema::create('pensiun_dashboard', function (Blueprint $t) {
            $t->id();
            $t->string('instansi_siasn_id', 64)->nullable()->index();
            $t->string('kel_jabatan_siasn_id', 64)->nullable();
            $t->string('jenjang_kode', 16)->nullable();
            $t->unsignedSmallInteger('tahun_pensiun')->nullable();
            $t->unsignedInteger('jumlah')->nullable();
            $t->boolean('disamarkan')->default(false);
            $t->timestamp('disalin_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pensiun_dashboard');
    }
};
