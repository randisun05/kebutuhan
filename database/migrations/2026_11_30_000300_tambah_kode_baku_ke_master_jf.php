<?php

use App\Services\Referensi\TautanReferensiService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KEB-02: master lokal ditautkan ke kode referensi baku Dashboard (INTEGRASI.md A5). Master lokal tetap dipakai; kolom kode baku
 * ditambahkan dan diisi dari data awal (database/data/tautan-referensi-awal.json) serta ID SIASN referensi instansi yang sudah dipetakan.
 * ref_instansi_bkn dipertahankan sampai semua relasi dialihkan ke salinan referensi `instansi`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jf_jabatan_pokok', fn (Blueprint $t) => $t->string('kel_jabatan_siasn_id', 64)->nullable()->unique());
        Schema::table('jf_jenjang', fn (Blueprint $t) => $t->string('jenjang_kode', 8)->nullable()->unique());
        Schema::table('instansi_pembina', fn (Blueprint $t) => $t->string('kode_baku', 64)->nullable()->unique());
        Schema::table('sumber_data', fn (Blueprint $t) => $t->string('sumber_kebutuhan_kode', 64)->nullable());
        Schema::table('instansi_alias', fn (Blueprint $t) => $t->string('instansi_siasn_id', 64)->nullable()->index());
        // asal 'dashboard' (9 karakter) tidak muat di string(8) pada MySQL mode ketat
        Schema::table('instansi_alias', fn (Blueprint $t) => $t->string('asal', 16)->default('impor')->change());

        app(TautanReferensiService::class)->isiAwal();
    }

    public function down(): void
    {
        Schema::table('instansi_alias', function (Blueprint $t) {
            $t->dropIndex(['instansi_siasn_id']);
            $t->dropColumn('instansi_siasn_id');
        });
        Schema::table('sumber_data', fn (Blueprint $t) => $t->dropColumn('sumber_kebutuhan_kode'));
        foreach (['instansi_pembina' => 'kode_baku', 'jf_jenjang' => 'jenjang_kode', 'jf_jabatan_pokok' => 'kel_jabatan_siasn_id'] as $tabel => $kolom) {
            Schema::table($tabel, function (Blueprint $t) use ($kolom) {
                $t->dropUnique([$kolom]);
                $t->dropColumn($kolom);
            });
        }
    }
};
