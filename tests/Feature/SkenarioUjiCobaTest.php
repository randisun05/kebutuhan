<?php

namespace Tests\Feature;

use App\Models\AnjabAbk;
use App\Models\Instansi;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\Usulan;
use App\Services\MonitoringService;
use App\Services\RedistribusiService;
use Database\Seeders\ExistingUjiCoba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menjalankan docs/pengujian/uji-coba/SKENARIO.md dengan berkas aslinya, sehingga angka harapan
 * di dokumen itu selalu sesuai aplikasi. Bila test ini gagal, perbaiki dokumennya juga.
 */
class SkenarioUjiCobaTest extends TestCase
{
    use RefreshDatabase;

    private Instansi $instansi;

    private function berkas(string $nama): UploadedFile
    {
        return new UploadedFile(base_path("docs/pengujian/uji-coba/berkas/{$nama}"), basename($nama), null, null, true);
    }

    private function sebagai(string $akun): self
    {
        return $this->actingAs(User::where('email', "{$akun}@simonkeb.test")->sole());
    }

    /** Unggah berkas impor dan periksa pesan serta jumlah baris gagalnya. */
    private function impor(string $url, string $berkas, string $jenis, string $pesan, int $gagal = 0): array
    {
        $r = $this->post($url, ['instansi_id' => $this->instansi->id, 'file' => $this->berkas($berkas)])->assertSessionHasNoErrors();
        $r->assertSessionHas($jenis, fn ($p) => str_contains($p, $pesan) ?: $this->fail("Pesan {$berkas}: {$p}"));
        $galat = session('importErrors') ?? [];
        $this->assertCount($gagal, $galat, implode("\n", $galat));

        return $galat;
    }

    private function pantau(array $harapan): void
    {
        $hasil = app(MonitoringService::class)->summary(['instansi_id' => $this->instansi->id]);
        $this->assertEquals($harapan, array_intersect_key($hasil, $harapan));
    }

    private function aksi(string $akun, Usulan $usulan, string $aksi, array $isi = [])
    {
        return $this->sebagai($akun)->post("/usulan/{$usulan->id}/aksi", ['aksi' => $aksi] + $isi);
    }

    /** Rincian usulan sebagai "kode unit / kode jabatan" => nilai. */
    private function rincian(Usulan $usulan, string $kolom): array
    {
        return $usulan->details()->with(['unitKerja', 'jabatan'])->get()
            ->mapWithKeys(fn ($d) => ["{$d->unitKerja->kode}/{$d->jabatan->kode}" => $d->{$kolom}])->sortKeys()->all();
    }

    public function test_skenario_lengkap_dari_awal_sampai_akhir(): void
    {
        Storage::fake();
        $this->seed();

        // Tahap 1: administrator
        ExistingUjiCoba::referensi();
        $this->sebagai('admin');
        $this->post('/instansi', ['kode' => 'UJI-KAB', 'nama' => 'Pemerintah Kabupaten Uji Coba', 'jenis' => 'kabupaten', 'siasn_instansi_id' => 'UJI-INSTANSI-01', 'jalur_kebutuhan' => 'abk', 'is_active' => true])->assertSessionHasNoErrors();
        $this->instansi = Instansi::where('kode', 'UJI-KAB')->sole();
        $this->post('/instansi', ['kode' => 'UJI-KAB', 'nama' => 'X', 'jenis' => 'kabupaten'])->assertSessionHasErrors('kode');
        $this->post('/jabatan', ['kode' => 'JF-STAT-1', 'nama' => 'Statistisi Ahli Pertama', 'jenis' => 'fungsional', 'kategori' => 'keahlian',
            'jenjang' => 'Ahli Pertama', 'kelas_jabatan' => 8, 'bup' => 58, 'siasn_jabatan_id' => 'UJI-JF-STAT-1', 'is_active' => true])->assertSessionHasNoErrors();
        foreach (['ASDM-1', 'ASDM-2', 'PRAKOM-1', 'PRAKOM-T'] as $kode) {
            $jabatan = Jabatan::where('kode', "JF-{$kode}")->sole();
            $this->put("/jabatan/{$jabatan->id}", ['siasn_jabatan_id' => "UJI-JF-{$kode}"] + $jabatan->toArray())->assertSessionHasNoErrors();
        }
        $kembar = Jabatan::where('kode', 'JF-AK-1')->sole();
        $this->put("/jabatan/{$kembar->id}", ['siasn_jabatan_id' => 'UJI-JF-STAT-1'] + $kembar->toArray())->assertSessionHasErrors('siasn_jabatan_id');
        $this->post('/users', ['name' => 'Operator Uji Coba', 'email' => 'operator-uji@simonkeb.test', 'password' => 'UjiCoba2027',
            'role' => 'operator_instansi', 'instansi_id' => $this->instansi->id, 'is_active' => true])->assertSessionHasNoErrors();

        // Tahap 2: unit kerja
        $this->post('/logout');
        $this->post('/login', ['email' => 'operator-uji@simonkeb.test', 'password' => 'UjiCoba2027'])->assertSessionHasNoErrors();
        $this->impor('/unit-kerja/import', '01-unit-kerja.xlsx', 'success', '6 ditambahkan, 0 diperbarui');
        $this->impor('/unit-kerja/import', 'salah/unit-kerja-salah.xlsx', 'warning', '0 ditambahkan, 2 diperbarui. 4 baris gagal', 4);
        $this->impor('/unit-kerja/import', '01-unit-kerja.xlsx', 'success', '0 ditambahkan, 6 diperbarui');
        $unit = UnitKerja::where('instansi_id', $this->instansi->id)->get()->keyBy('kode');
        $this->assertSame('III', $unit['UC-012']->eselon);
        $this->assertSame($unit['UC-010']->id, $unit['UC-012']->parent_id);

        $this->post('/unit-kerja/import', ['instansi_id' => $this->instansi->id, 'file' => $this->berkas('salah/bukan-excel.txt')])->assertSessionHasErrors('file');

        // Tahap 3: existing dari Dashboard (tiruan) dan padanan unit
        $jab = Jabatan::pluck('id', 'kode');
        ExistingUjiCoba::tarik('awal');
        $this->get('/padanan-unit')->assertInertia(fn ($p) => $p->where('ringkas.unit_dashboard', 3)->where('ringkas.belum_dipadankan', 3)->where('ringkas.jumlah_belum', 8)
            ->where('unorList', fn ($l) => collect($l)->pluck('usulan', 'unor_id')->sortKeys()->all()
                === ['UJI-UNOR-A' => $unit['UC-010']->id, 'UJI-UNOR-B' => $unit['UC-012']->id, 'UJI-UNOR-C' => null]));
        foreach (['A' => 'UC-010', 'B' => 'UC-012', 'C' => 'UC-021'] as $unor => $kode) {
            $this->put('/padanan-unit', ['instansi_id' => $this->instansi->id, 'unor_id' => "UJI-UNOR-{$unor}", 'unit_kerja_id' => $unit[$kode]->id])->assertSessionHasNoErrors();
        }
        $this->pantau(['kebutuhan' => 0, 'existing' => 8]);

        // Tahap 4: ABK
        $this->impor('/anjab-import', '02-abk.xlsx', 'success', '8 ABK baru, 0 diperbarui, 14 uraian tugas');
        $this->post('/anjab', ['instansi_id' => $this->instansi->id, 'unit_kerja_id' => $unit['UC-021']->id, 'jabatan_id' => $jab['JF-STAT-1'], 'tahun' => 2027,
            'waktu_kerja_efektif' => 75000, 'status' => 'draft', 'uraian' => [
                ['uraian_tugas' => 'Menyusun publikasi statistik', 'hasil_kerja' => 'Publikasi', 'volume' => 12, 'satuan_periode' => 'bulan', 'norma_waktu' => 600],
                ['uraian_tugas' => 'Menganalisis data sektoral', 'hasil_kerja' => 'Laporan', 'volume' => 100, 'satuan_periode' => 'tahun', 'norma_waktu' => 600],
            ]])->assertSessionHasNoErrors();
        $this->pantau(['kebutuhan' => 0]);
        $abk = AnjabAbk::where('instansi_id', $this->instansi->id)->get();
        $this->assertCount(9, $abk);
        $abk->each(fn ($a) => $this->post("/anjab/{$a->id}/status")->assertSessionHasNoErrors());
        $this->impor('/anjab-import', 'salah/abk-salah.xlsx', 'warning', '0 ABK baru, 0 diperbarui, 0 uraian tugas. 4 baris gagal', 4);
        $this->assertSame(
            ['UC-010/JF-ASDM-1' => '4 (3.88)', 'UC-010/JPT-PRT-KADIS' => '1 (0.96)', 'UC-011/PGW-KASUBAG' => '1 (0.96)', 'UC-012/ADM-KABID' => '1 (0.96)', 'UC-012/JF-ASDM-2' => '2 (1.98)',
                'UC-012/JF-PRAKOM-T' => '1 (0.96)', 'UC-021/JF-PRAKOM-1' => '3 (3.32)', 'UC-021/JF-PRAKOM-T' => '1 (0.96)', 'UC-021/JF-STAT-1' => '2 (1.95)'],
            AnjabAbk::where('instansi_id', $this->instansi->id)->with(['unitKerja', 'jabatan'])->get()
                ->mapWithKeys(fn ($a) => ["{$a->unitKerja->kode}/{$a->jabatan->kode}" => $a->kebutuhan.' ('.(float) $a->kebutuhan_hitung.')'])->sortKeys()->all());

        // Tahap 5: monitoring, redistribusi, lalu pegawai pindah unit di SIASN
        $this->pantau(['kebutuhan' => 13, 'existing' => 8, 'kurang' => 7, 'lebih' => 2, 'jabatan_kosong' => 2, 'belum_ada_data_posisi' => 3, 'formasi' => 0]);
        $saran = app(RedistribusiService::class)->saran($this->instansi->id)['saran'];
        $this->assertCount(1, $saran);
        $this->assertSame([$jab['JF-PRAKOM-T'], $unit['UC-021']->id, $unit['UC-012']->id, 1],
            [(int) $saran[0]['jabatan_id'], (int) $saran[0]['dari_unit_id'], (int) $saran[0]['ke_unit_id'], (int) $saran[0]['jumlah']]);
        ExistingUjiCoba::tarik('mutasi');
        $this->pantau(['existing' => 8, 'kurang' => 6, 'lebih' => 1, 'jabatan_kosong' => 1]);

        // Tahap 6: usulan pertama
        $this->post('/usulan', ['instansi_id' => $this->instansi->id, 'tahun' => 2027, 'jenis_asn' => 'pns', 'perihal' => 'Usulan Kebutuhan ASN 2027 Uji Coba',
            'surat_pengantar' => $this->berkas('surat-pengantar-contoh.pdf')])->assertSessionHasNoErrors();
        $satu = Usulan::where('instansi_id', $this->instansi->id)->sole();
        $this->post("/usulan/{$satu->id}/aksi", ['aksi' => 'ajukan'])->assertSessionHasErrors();
        $this->post("/usulan/{$satu->id}/tarik-abk")->assertSessionHas('success', fn ($p) => str_starts_with($p, '6 rincian jabatan ditarik'));
        $this->assertSame(['UC-010/JF-ASDM-1' => 2, 'UC-010/JPT-PRT-KADIS' => 1, 'UC-011/PGW-KASUBAG' => 1, 'UC-012/ADM-KABID' => 1, 'UC-021/JF-PRAKOM-1' => 2, 'UC-021/JF-STAT-1' => 2], $this->rincian($satu, 'jumlah_usul'));
        // jabatan pimpinan ikut tersaran karena Dashboard hanya mengirim existing JF; penguji menghapusnya
        foreach (['JPT-PRT-KADIS', 'PGW-KASUBAG', 'ADM-KABID'] as $kode) {
            $this->delete("/usulan/{$satu->id}/details/".$satu->details()->where('jabatan_id', $jab[$kode])->value('id'));
        }
        $this->post("/usulan/{$satu->id}/aksi", ['aksi' => 'ajukan'])->assertSessionHasNoErrors();

        // Tahap 7: BKN mengembalikan, operator memperbaiki, BKN memberi pertimbangan teknis
        $id = $satu->details()->with('jabatan')->get()->pluck('id', 'jabatan.kode');
        $this->aksi('bkn', $satu, 'tetapkan')->assertSessionHasErrors('aksi');
        $this->aksi('bkn', $satu, 'mulai_verifikasi')->assertSessionHasNoErrors();
        $this->aksi('bkn', $satu, 'kembalikan')->assertSessionHasErrors('catatan');
        $this->aksi('bkn', $satu, 'kembalikan', ['catatan' => 'Lengkapi keterangan.'])->assertSessionHasNoErrors();
        $this->aksi('operator-uji', $satu, 'ajukan')->assertSessionHasNoErrors();
        $this->aksi('bkn', $satu, 'mulai_verifikasi');
        $this->aksi('bkn', $satu, 'rekomendasi', ['details' => [$id['JF-ASDM-1'] => 3]])->assertSessionHasErrors("details.{$id['JF-ASDM-1']}");
        $this->aksi('bkn', $satu, 'rekomendasi', ['details' => [$id['JF-STAT-1'] => 1]])->assertSessionHasNoErrors();
        $this->assertSame(5, (int) $satu->details()->sum('jumlah_rekomendasi'));

        // Tahap 8: KemenPANRB menetapkan
        $this->aksi('kemenpan', $satu, 'mulai_validasi')->assertSessionHasNoErrors();
        $this->aksi('kemenpan', $satu, 'tetapkan')->assertSessionHasErrors('nomor_sk');
        $this->aksi('kemenpan', $satu, 'tetapkan', ['details' => [$id['JF-ASDM-1'] => 1], 'nomor_sk' => 'UJI/SK/001/2027', 'tanggal_sk' => '2027-01-15',
            'file_sk' => $this->berkas('berkas-sk-contoh.pdf')])->assertSessionHasNoErrors();
        $this->assertSame(['UC-010/JF-ASDM-1' => 1, 'UC-021/JF-PRAKOM-1' => 2, 'UC-021/JF-STAT-1' => 1], $this->rincian($satu, 'jumlah_ditetapkan'));
        $this->pantau(['formasi' => 4]);

        // Tahap 9: usulan kedua tidak mengulang formasi yang sudah ditetapkan
        $this->sebagai('operator-uji')->post('/usulan', ['instansi_id' => $this->instansi->id, 'tahun' => 2028, 'jenis_asn' => 'pns', 'perihal' => 'Usulan Kebutuhan ASN 2028 Uji Coba']);
        $dua = Usulan::where('instansi_id', $this->instansi->id)->where('tahun', 2028)->sole();
        $this->post("/usulan/{$dua->id}/tarik-abk")->assertSessionHas('success', fn ($p) => str_starts_with($p, '5 rincian jabatan ditarik'));
        $this->assertSame(['UC-010/JF-ASDM-1' => 1, 'UC-010/JPT-PRT-KADIS' => 1, 'UC-011/PGW-KASUBAG' => 1, 'UC-012/ADM-KABID' => 1, 'UC-021/JF-STAT-1' => 1], $this->rincian($dua, 'jumlah_usul'));
        $this->post("/usulan/{$dua->id}/aksi", ['aksi' => 'ajukan'])->assertSessionHasNoErrors();
        $this->aksi('bkn', $dua, 'tolak', ['catatan' => 'Tunggu formasi 2027 terisi.'])->assertSessionHasNoErrors();
        $this->aksi('operator-uji', $dua, 'ajukan')->assertSessionHasErrors('aksi');

        // Tahap 10: hasil seleksi
        $this->put('/formasi', ['items' => [['id' => $id['JF-ASDM-1'], 'jumlah_terisi' => 2]]])->assertSessionHasErrors('items');
        $this->put('/formasi', ['items' => [['id' => $id['JF-ASDM-1'], 'jumlah_terisi' => 1], ['id' => $id['JF-PRAKOM-1'], 'jumlah_terisi' => 2]]])->assertSessionHasNoErrors();
        $this->pantau(['formasi' => 1, 'existing' => 8]);
        ExistingUjiCoba::tarik('seleksi');
        $this->pantau(['kebutuhan' => 13, 'existing' => 11, 'kurang' => 3, 'lebih' => 1, 'jabatan_kosong' => 1, 'belum_ada_data_posisi' => 3, 'formasi' => 1]);

        // Tahap 11: hak akses
        $this->sebagai('kab-sjt')->get("/usulan/{$satu->id}")->assertForbidden();
        $this->get("/monitoring/instansi/{$this->instansi->id}")->assertForbidden();
        $this->sebagai('pimpinan')->get("/monitoring/instansi/{$this->instansi->id}")->assertOk();
        $this->get('/usulan/create')->assertForbidden();
        $this->get('/pegawai-jf')->assertForbidden();
        $this->sebagai('operator-uji')->get('/users')->assertForbidden();
        $this->sebagai('admin')->delete("/instansi/{$this->instansi->id}");
        $this->assertModelExists($this->instansi);
    }
}
