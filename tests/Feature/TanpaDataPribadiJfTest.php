<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** KEB-05 final / ADR-0002: jalur JF lama dan tabel jf_asn (NIP, nama ASN) sudah tiada; data pribadi hanya di tabel yang dikenal. */
class TanpaDataPribadiJfTest extends TestCase
{
    use RefreshDatabase;

    /** Satu-satunya tabel yang sah memuat NIP: akun login pengguna (users.nip). */
    private const TABEL_NIP_DIKENAL = ['users'];

    public function test_tabel_jalur_jf_lama_dan_pegawai_tidak_ada(): void
    {
        foreach (['jf_asn', 'jf_asn_sync_runs', 'jf_asn_sync_items', 'pegawais', 'pegawai_riwayats', 'siasn_sync_logs', 'siasn_jabatan_peta', 'siasn_unor_peta'] as $t) {
            $this->assertFalse(Schema::hasTable($t), "tabel {$t} harus sudah dihapus");
        }
        $this->assertFalse(Schema::hasColumn('ref_instansi_bkn', 'jf_asn_total'));
        $this->assertFalse(Schema::hasColumn('ref_instansi_bkn', 'jf_synced_at'));
    }

    public function test_tidak_ada_tabel_lain_menyimpan_nip_atau_nama_asn(): void
    {
        $liar = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $t) {
            if (in_array($t, self::TABEL_NIP_DIKENAL, true)) {
                continue;
            }
            foreach (Schema::getColumnListing($t) as $c) {
                if (preg_match('/(^|_)nip($|_)|^nama_(asn|pegawai)$/', $c)) {
                    $liar[] = "{$t}.{$c}";
                }
            }
        }
        $this->assertSame([], $liar, 'kolom NIP/nama ASN di luar tabel yang dikenal: '.implode(', ', $liar));
    }

    public function test_perintah_jalur_lama_tidak_terdaftar(): void
    {
        foreach (['jf:sync', 'jf:impor-ujikom', 'siasn:sync'] as $perintah) {
            $this->assertArrayNotHasKey($perintah, Artisan::all());
        }
        $this->assertNull(config('jfpembina'));
        $this->assertNull(config('database.connections.ujikom'));
    }
}
