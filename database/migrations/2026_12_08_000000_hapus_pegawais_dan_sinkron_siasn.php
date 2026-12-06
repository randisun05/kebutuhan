<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KEB tidak menyimpan data pegawai (ADR-0002, keputusan pengguna 7 Des 2026): existing per unit dari agregat Dashboard.
 * Menghapus `pegawais` (NIP, nama per orang), riwayatnya, dan tabel pendukung sinkron SIASN per orang
 * (`siasn_sync_logs`, `siasn_jabatan_peta`, `siasn_unor_peta`). `users.nip` (akun login) tidak disentuh.
 *
 * JANGAN dijalankan sebelum cadangan DB dibuat dan ada aba-aba. down() hanya membuat ulang STRUKTUR kosong;
 * data pribadi tidak dipulihkan (pulihkan dari cadangan bila perlu).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pegawai_riwayats');
        Schema::dropIfExists('pegawais');
        Schema::dropIfExists('siasn_sync_logs');
        Schema::dropIfExists('siasn_jabatan_peta');
        Schema::dropIfExists('siasn_unor_peta');
    }

    public function down(): void
    {
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->constrained('instansis')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerjas')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatans')->restrictOnDelete();
            $table->string('nip')->unique();
            $table->string('nama');
            $table->string('status_kepegawaian')->default('pns');
            $table->string('golongan')->nullable();
            $table->string('pendidikan')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->date('tmt_jabatan')->nullable();
            $table->date('tmt_pensiun')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->string('siasn_id')->nullable();
            $table->string('sumber')->default('manual');
            $table->timestamp('siasn_synced_at')->nullable();
            $table->foreignId('usulan_detail_id')->nullable()->constrained('usulan_details')->nullOnDelete();
            $table->boolean('perlu_verifikasi')->default(false);
            $table->string('kunci_dashboard', 64)->nullable();

            $table->index(['instansi_id', 'is_active']);
            $table->index(['unit_kerja_id', 'jabatan_id', 'is_active']);
        });

        Schema::create('pegawai_riwayats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->string('jenis');
            $table->foreignId('dari_unit_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('ke_unit_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('dari_jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->foreignId('ke_jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->string('keterangan')->nullable();
            $table->string('sumber')->default('manual');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pegawai_id', 'created_at']);
        });

        Schema::create('siasn_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->nullable()->constrained('instansis')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis');
            $table->string('status')->default('berjalan');
            $table->integer('total')->default(0);
            $table->integer('berhasil')->default(0);
            $table->integer('gagal')->default(0);
            $table->text('pesan')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('siasn_jabatan_peta', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->string('siasn_jabatan_id')->nullable();
            $table->string('nama_siasn')->nullable();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->foreignId('instansi_id')->nullable()->constrained('instansis')->nullOnDelete();
            $table->integer('jumlah_pegawai')->default(0);
            $table->string('contoh_nip')->nullable();
            $table->timestamp('terakhir_terlihat')->nullable();
            $table->timestamps();
        });

        Schema::create('siasn_unor_peta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->constrained('instansis')->cascadeOnDelete();
            $table->string('siasn_unor_id');
            $table->string('nama_siasn')->nullable();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->integer('jumlah_pegawai')->default(0);
            $table->string('contoh_nip')->nullable();
            $table->timestamp('terakhir_terlihat')->nullable();
            $table->timestamps();

            $table->unique(['instansi_id', 'siasn_unor_id']);
        });
    }
};
