<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Urutan patokan kebutuhan untuk monev posisi instansi (keputusan pengguna 25 Des 2026): 1 = patokan utama (penetapan KemenPANRB),
 * 2 = cadangan bila yang utama belum ada (rekomendasi BKN). Kosong = memakai urutan tampil, sesudah sumber yang berurutan patokan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumber_data', fn (Blueprint $t) => $t->unsignedTinyInteger('urutan_patokan')->nullable());
        foreach (['penetapan_menpan' => 1, 'rekom_bkn' => 2] as $kode => $urutan) {
            DB::table('sumber_data')->where('adapter', 'fakta')->where('jenis', 'kebutuhan')
                ->where(fn ($q) => $q->where('sumber_kebutuhan_kode', $kode)->orWhere('kode', $kode))->update(['urutan_patokan' => $urutan]);
        }
    }

    public function down(): void
    {
        Schema::table('sumber_data', fn (Blueprint $t) => $t->dropColumn('urutan_patokan'));
    }
};
