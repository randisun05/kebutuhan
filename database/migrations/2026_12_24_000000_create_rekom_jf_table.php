<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data historis rekomendasi kebutuhan JF MASN dari rekap Excel tim data (satu baris = instansi × jabatan).
 * Berdiri sendiri: tidak ikut dihitung di ABK, usulan, monitoring, maupun proyeksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekom_jf', function (Blueprint $table) {
            $table->id();
            $table->string('instansi_nama', 191);
            // dicocokkan berdasarkan nama; null bila instansinya belum ada di master
            $table->foreignId('instansi_id')->nullable()->constrained('instansis')->nullOnDelete();
            $table->string('jabatan_nama', 100);
            $table->string('jenis_instansi', 10)->nullable()->index();
            $table->string('pokja', 20)->nullable()->index();
            $table->string('wilayah_kerja', 100)->nullable();

            $table->string('status_rekom', 50)->nullable()->index();
            $table->string('jenis_rekom', 50)->nullable();
            // satu sel dapat memuat beberapa surat (rekom baru + tambahan), jadi disimpan sebagai teks
            $table->text('nomor_rekom')->nullable();
            $table->text('tanggal_rekom')->nullable();
            $table->unsignedSmallInteger('tahun_rekom')->nullable()->index(); // surat terakhir
            $table->text('nomor_pengembalian')->nullable();
            $table->text('tanggal_pengembalian')->nullable();

            $table->string('status_menpan', 50)->nullable()->index();
            $table->text('nomor_menpan')->nullable();
            $table->text('tanggal_menpan')->nullable();
            $table->unsignedSmallInteger('tahun_menpan')->nullable();
            $table->text('penandatangan')->nullable();

            // jenjang 1 = pertama/terampil, 2 = muda/mahir, 3 = madya/penyelia, 4 = utama
            foreach (['bezetting', 'rekom', 'penetapan'] as $blok) {
                foreach ([1, 2, 3, 4] as $jenjang) {
                    $table->unsignedInteger("{$blok}_{$jenjang}")->nullable();
                }
                $table->unsignedInteger("{$blok}_total")->nullable();
            }

            $table->string('sesuai_bezetting', 10)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['instansi_nama', 'jabatan_nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekom_jf');
    }
};
