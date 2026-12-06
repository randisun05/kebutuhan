<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KEB-05 final (ADR-0002): KEB tidak menyimpan data pribadi ASN dari jalur JF lama. Tabel `jf_asn` (NIP, nama, jabatan per orang) beserta
 * catatan putaran sinkronnya dihapus, juga kolom hitungan sinkron pada `ref_instansi_bkn` (referensi instansi tetap dipakai) dan saklar
 * jalur lama di `pengaturan`. Data JF kini hanya dari Dashboard (agregat bezetting/pensiun dan baca-tembus /jf/daftar).
 *
 * down() hanya membuat ulang STRUKTUR kosong; data pribadi tidak dipulihkan (pulihkan dari cadangan bila perlu).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('jf_asn_sync_items');
        Schema::dropIfExists('jf_asn_sync_runs');
        Schema::dropIfExists('jf_asn');

        if (Schema::hasColumn('ref_instansi_bkn', 'jf_asn_total')) {
            Schema::table('ref_instansi_bkn', fn (Blueprint $t) => $t->dropColumn(['jf_asn_total', 'jf_synced_at']));
        }

        DB::table('pengaturan')->where('kunci', 'integrasi.sinkron_jf_lama_aktif')->delete();
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ref_instansi_bkn', 'jf_asn_total')) {
            Schema::table('ref_instansi_bkn', function (Blueprint $t) {
                $t->unsignedInteger('jf_asn_total')->nullable();
                $t->timestamp('jf_synced_at')->nullable();
            });
        }

        Schema::create('jf_asn', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 32)->unique();
            $table->string('siasn_id', 64)->nullable();
            $table->string('nama');
            $table->foreignId('ref_instansi_id')->constrained('ref_instansi_bkn')->cascadeOnDelete();
            $table->foreignId('instansi_id')->nullable()->constrained('instansis')->nullOnDelete();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->string('jabatan_fungsional_id', 64)->nullable()->index();
            $table->string('jabatan_fungsional_nama')->nullable();
            $table->string('jabatan_pokok')->nullable()->index();
            $table->string('jenjang', 24)->nullable()->index();
            $table->string('unor_nama')->nullable();
            $table->string('gol_ruang', 16)->nullable();
            $table->date('tmt_jabatan')->nullable();
            $table->string('kedudukan', 64)->nullable();
            $table->timestamp('detail_synced_at')->nullable();
            $table->unsignedTinyInteger('detail_attempts')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->string('source', 10)->default('bkn')->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['instansi_id', 'jabatan_id', 'is_active']);
            $table->index(['ref_instansi_id', 'is_active']);
        });

        Schema::create('jf_asn_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->default('running')->index();
            $table->boolean('with_detail')->default(true);
            $table->unsignedInteger('instansi_total')->default(0);
            $table->unsignedInteger('instansi_done')->default(0);
            $table->unsignedInteger('asn_seen')->default(0);
            $table->unsignedInteger('asn_new')->default(0);
            $table->unsignedInteger('asn_deactivated')->default(0);
            $table->unsignedInteger('detail_fetched')->default(0);
            $table->unsignedInteger('detail_failed')->default(0);
            $table->json('failed_instansi')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('jf_asn_sync_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('jf_asn_sync_runs')->cascadeOnDelete();
            $table->foreignId('ref_instansi_id')->constrained('ref_instansi_bkn')->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('chunks_total')->default(0);
            $table->unsignedSmallInteger('chunks_done')->default(0);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['run_id', 'ref_instansi_id']);
            $table->index(['run_id', 'status']);
        });
    }
};
