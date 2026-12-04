<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // daftar kolom pegawai JF yang sumbernya Dashboard, mis. "nama,instansi_id,jabatan_id"
        Schema::table('pegawais', fn (Blueprint $t) => $t->string('kunci_dashboard', 64)->nullable());
    }

    public function down(): void
    {
        Schema::table('pegawais', fn (Blueprint $t) => $t->dropColumn('kunci_dashboard'));
    }
};
