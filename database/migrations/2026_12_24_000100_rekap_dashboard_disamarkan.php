<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KEB-M7: angka rekap yang disamarkan Dashboard harus tersimpan null, bukan 0. Salinan lama tidak bisa dibedakan antara 0 sungguhan dan
 * angka yang disamarkan, jadi dikosongkan; terisi lagi pada penarikan berikutnya (integrasi:tarik-rekap).
 */
return new class extends Migration
{
    private const KOLOM = [
        'rekap_ukom' => ['daftar', 'batal', 'hadir', 'lulus', 'tidak_lulus'],
        'rekap_pembinaan' => ['kegiatan_diikuti', 'peserta_hadir', 'peserta_terdaftar', 'konsultasi'],
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            DB::table($tabel)->delete();
            Schema::table($tabel, function (Blueprint $t) use ($kolom) {
                foreach ($kolom as $k) {
                    $t->unsignedInteger($k)->nullable()->default(null)->change();
                }
                $t->boolean('disamarkan')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            DB::table($tabel)->delete();
            Schema::table($tabel, function (Blueprint $t) use ($kolom) {
                foreach ($kolom as $k) {
                    $t->unsignedInteger($k)->nullable(false)->default(0)->change();
                }
                $t->dropColumn('disamarkan');
            });
        }
    }
};
