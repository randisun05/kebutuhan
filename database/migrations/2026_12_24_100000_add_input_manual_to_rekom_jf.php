<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Rekomendasi JF MASN dapat diisi manual; baris yang diubah manual tidak ditimpa impor berikutnya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekom_jf', function (Blueprint $table) {
            $table->timestamp('diimpor_at')->nullable();
            $table->timestamp('diubah_manual_at')->nullable()->index();
        });

        DB::table('rekom_jf')->update(['diimpor_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('rekom_jf', function (Blueprint $table) {
            $table->dropIndex(['diubah_manual_at']);
            $table->dropColumn(['diimpor_at', 'diubah_manual_at']);
        });
    }
};
