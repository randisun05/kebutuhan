<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\RekomJf;
use App\Services\RekomJfImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Feature\Concerns\BuildsKebutuhanData;
use Tests\TestCase;

class RekomJfTest extends TestCase
{
    use BuildsKebutuhanData, RefreshDatabase;

    private const JUDUL = [
        4 => 'NAMA INSTANSI', 5 => 'JABATAN', 6 => 'JENIS INSTANSI', 7 => 'POKJA', 8 => 'STATUS REKOMENDASI', 10 => "NO SURAT\nREKOM KEBUTUHAN",
        11 => "TGL SURAT\nREKOM KEBUTUHAN", 13 => 'NO SURAT PENGEMBALIAN', 15 => 'JENIS REKOMENDASI', 18 => "1. PERTAMA/\nTERAMPIL", 21 => '4. UTAMA',
        22 => 'TOTAL BEZ', 23 => '5. PERTAMA', 26 => '8. UTAMA', 27 => 'TOTAL PERHITUNGAN', 32 => 'DITETAPKAN SESUAI BAZETTING', 38 => '17. PERTAMA',
        41 => '20. UTAMA', 42 => "NO SURAT\nPENETAPAN MENPAN", 43 => "TGL SURAT\nPENETAPAN MENPAN", 48 => 'STATUS PERSETUJUAN MENPAN',
        49 => 'Jumlah Penetapan', 50 => 'WILAYAH KERJA', 51 => 'Catatan',
    ];

    /** @param array<int, array<int, mixed>> $baris */
    private function berkas(array $baris, array $judul = self::JUDUL, string $nama = RekomJfImporter::SHEET): UploadedFile
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet()->setTitle($nama);
        // baris 2 = judul, baris 3 = nomor kolom, data mulai baris 4 (seperti berkas asli)
        foreach ([$judul, [4 => 2, 5 => 3], ...$baris] as $i => $sel) {
            $n = $i + 2;
            foreach ($sel as $kolom => $nilai) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($kolom).$n, $nilai);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'rekom').'.xlsx';
        (new Xlsx($buku))->save($path);

        return new UploadedFile($path, 'rekap.xlsx', null, null, true);
    }

    private function contoh(): array
    {
        return [
            [4 => 'Pemerintah Kab. Kep. Contoh', 5 => 'Analis SDM Aparatur', 6 => 'KAB', 7 => 'POKJA 1', 8 => 'DONE', 10 => "- S/1/2023\n- S/2/2025", 11 => "- 27 Juni 2023\n- 15 Oktober 2025",
                18 => 2, 19 => 3, 20 => 1, 21 => 0, 23 => 16, 24 => 12, 25 => 9, 26 => 1, 38 => 16, 39 => 12, 40 => 9, 42 => 'B/1', 43 => 45875,
                48 => '=IF(1=1,"Ditetapkan","-")', 50 => '#N/A', 51 => 'internal'],
            [4 => 'Pemerintah Kab. Kep. Contoh', 5 => 'Asesor SDM Aparatur', 6 => 'KAB', 7 => 'POKJA 1', 8 => 'Belum Usul', 23 => 0, 24 => 0, 38 => 0, 49 => 0],
            [4 => 'Kementerian Lain', 5 => 'Analis SDM Aparatur', 6 => 'KEMENT', 7 => 'POKJA 2', 8 => 'DONE', 10 => 'S/3', 11 => '06/08/2024', 23 => 4],
        ];
    }

    public function test_impor_membersihkan_data_dan_mencocokkan_instansi(): void
    {
        $instansi = $this->instansi('KAB');
        $instansi->update(['nama' => 'Pemerintah Kabupaten Kepulauan Contoh']);

        $this->actingAs($this->user(Role::Admin))->post('/rekom-jf/impor', ['file' => $this->berkas($this->contoh())])
            ->assertSessionHasNoErrors()->assertRedirect('/rekom-jf');

        $this->assertSame(3, RekomJf::count());
        $a = RekomJf::orderBy('id')->first();
        $this->assertSame($instansi->id, (int) $a->instansi_id);
        $this->assertSame("S/1/2023\nS/2/2025", $a->nomor_rekom);
        $this->assertSame([6, 38, 37], [(int) $a->bezetting_total, (int) $a->rekom_total, (int) $a->penetapan_total]);
        $this->assertSame([2025, 2025, '06/08/2025'], [(int) $a->tahun_rekom, (int) $a->tahun_menpan, $a->tanggal_menpan]);
        $this->assertSame('Ditetapkan', $a->status_menpan); // hasil rumus
        $this->assertNull($a->wilayah_kerja); // #N/A

        // nol tanpa surat = belum ada, bukan nol
        $b = RekomJf::where('status_rekom', 'Belum Usul')->sole();
        $this->assertNull($b->rekom_total);
        $this->assertNull($b->penetapan_total);
        $this->assertNull(RekomJf::where('instansi_nama', 'Kementerian Lain')->sole()->instansi_id);

        // impor ulang tidak menggandakan dan tidak menghapus baris yang tidak ada di berkas
        $this->post('/rekom-jf/impor', ['file' => $this->berkas(array_slice($this->contoh(), 0, 2))])->assertSessionHas('success');
        $this->assertSame(3, RekomJf::count());
    }

    public function test_impor_ulang_memperbarui_tetapi_tidak_menimpa_yang_diubah_manual(): void
    {
        $importer = app(RekomJfImporter::class);
        $importer->impor($this->berkas($this->contoh())->getRealPath());
        [$a, , $c] = RekomJf::orderBy('id')->get()->all();

        $data = collect($a->getAttributes())->only(['instansi_nama', 'jabatan_nama', 'status_rekom', 'nomor_rekom', 'tanggal_rekom', 'nomor_menpan', 'tanggal_menpan',
            ...collect(['bezetting', 'rekom', 'penetapan'])->crossJoin([1, 2, 3, 4])->map(fn ($p) => implode('_', $p))])->all();
        $this->actingAs($this->user(Role::VerifikatorBkn));

        // simpan tanpa perubahan tidak mengunci baris
        $this->put("/rekom-jf/{$a->id}", $data)->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->diubah_manual_at);
        $this->put("/rekom-jf/{$a->id}", ['rekom_1' => 20] + $data)->assertSessionHasNoErrors();
        $this->assertSame(42, (int) $a->fresh()->rekom_total);

        $baris = $this->contoh();
        $baris[2][23] = 9;
        $hasil = $importer->impor($this->berkas($baris)->getRealPath());

        $this->assertSame([0, 1, 1, 1], [$hasil['baru'], $hasil['diperbarui'], $hasil['tetap'], $hasil['manual']]);
        $this->assertStringContainsString('tidak ditimpa (berbeda: rekom 1, rekom total)', $hasil['peringatan'][0]);
        $this->assertSame(42, (int) $a->fresh()->rekom_total);
        $this->assertSame(9, (int) $c->fresh()->rekom_total);
    }

    public function test_impor_template_menambah_dan_melengkapi(): void
    {
        RekomJf::create(['instansi_nama' => 'Pemerintah Kab. Contoh', 'jabatan_nama' => 'Analis SDM Aparatur', 'bezetting_1' => 3, 'bezetting_total' => 3, 'pokja' => 'POKJA 1']);
        $kolom = RekomJfImporter::kolomTemplate();
        $baris = fn (array $isi) => collect($kolom)->mapWithKeys(fn ($k, $i) => [$i + 1 => $isi[$k] ?? null])->filter(fn ($v) => $v !== null)->all();

        $buku = new Spreadsheet;
        foreach ([array_combine(range(1, count($kolom)), $kolom),
            $baris(['instansi' => 'Pemerintah Kabupaten Contoh', 'jabatan' => 'Analis SDM Aparatur', 'status_rekom' => 'selesai', 'nomor_rekom' => 'S/1', 'tanggal_rekom' => '05/01/2026', 'rekom_pertama' => 8, 'rekom_muda' => 'x']),
            $baris(['instansi' => 'Kota Baru', 'jabatan' => 'Asesor SDM Aparatur', 'bezetting_muda' => 2])] as $n => $sel) {
            foreach ($sel as $k => $v) {
                $buku->getActiveSheet()->setCellValue([$k, $n + 1], $v);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'rekom').'.xlsx';
        (new Xlsx($buku))->save($path);
        $hasil = app(RekomJfImporter::class)->impor($path);

        $this->assertSame([1, 1], [$hasil['baru'], $hasil['diperbarui']]);
        $this->assertCount(1, $hasil['peringatan']); // rekom_muda bukan angka
        $a = RekomJf::where('jabatan_nama', 'Analis SDM Aparatur')->sole();
        // sel kosong tidak menghapus nilai lama
        $this->assertSame([3, 8, 'POKJA 1', 'DONE', 'On Progress', 2026], [(int) $a->bezetting_total, (int) $a->rekom_total, $a->pokja, $a->status_rekom, $a->status_menpan, (int) $a->tahun_rekom]);
    }

    public function test_input_manual_dan_validasinya(): void
    {
        $instansi = $this->instansi('KAB');
        $this->actingAs($this->user(Role::VerifikatorBkn))->get('/rekom-jf/create')->assertOk();
        $data = ['instansi_nama' => 'Instansi KAB', 'jabatan_nama' => 'Analis SDM Aparatur', 'status_rekom' => 'DONE', 'nomor_rekom' => 'S/1', 'tanggal_rekom' => "05/01/2025\n06/02/2026", 'rekom_1' => 4, 'rekom_2' => 2];

        $this->post('/rekom-jf', ['nomor_rekom' => null] + $data)->assertSessionHasErrors('nomor_rekom');
        $this->post('/rekom-jf', ['tanggal_rekom' => 'kemarin'] + $data)->assertSessionHasErrors('tanggal_rekom');
        $this->post('/rekom-jf', ['penetapan_1' => 4] + $data)->assertSessionHasErrors('nomor_menpan');
        $this->post('/rekom-jf', $data)->assertSessionHasNoErrors();
        $this->post('/rekom-jf', $data)->assertSessionHasErrors('jabatan_nama'); // ganda

        $r = RekomJf::sole();
        $this->assertSame([$instansi->id, 6, 2026, 'On Progress'], [(int) $r->instansi_id, (int) $r->rekom_total, (int) $r->tahun_rekom, $r->status_menpan]);
        $this->assertNotNull($r->diubah_manual_at);

        // KemenPANRB hanya bagian penetapan
        $this->actingAs($this->user(Role::ValidatorKemenpan))->get("/rekom-jf/{$r->id}/edit")->assertOk();
        $this->put("/rekom-jf/{$r->id}", ['rekom_1' => 99, 'instansi_nama' => 'Z', 'penetapan_1' => 4, 'penetapan_2' => 1, 'nomor_menpan' => 'B/1', 'tanggal_menpan' => '01/03/2026'])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame([6, 5, 'Ditetapkan', 'Instansi KAB'], [(int) $r->rekom_total, (int) $r->penetapan_total, $r->status_menpan, $r->instansi_nama]);
        $this->post('/rekom-jf', $data)->assertForbidden();
        $this->delete("/rekom-jf/{$r->id}")->assertForbidden();

        foreach ([$this->user(Role::OperatorInstansi, $instansi), $this->user(Role::Pimpinan)] as $user) {
            $this->actingAs($user)->get("/rekom-jf/{$r->id}/edit")->assertForbidden();
            $this->put("/rekom-jf/{$r->id}", ['penetapan_1' => 1])->assertForbidden();
            $this->post('/rekom-jf/impor')->assertForbidden();
        }

        $this->actingAs($this->user(Role::Admin))->get('/rekom-jf/template')->assertOk();
        $this->delete("/rekom-jf/{$r->id}")->assertRedirect();
        $this->assertSame(0, RekomJf::count());
    }

    public function test_berkas_tidak_sesuai_ditolak_dan_data_lama_utuh(): void
    {
        RekomJf::create(['instansi_nama' => 'Lama', 'jabatan_nama' => 'X']);
        $this->actingAs($this->user(Role::Admin));

        $geser = self::JUDUL;
        $geser[23] = 'KOLOM BARU';
        foreach ([$this->berkas($this->contoh(), $geser), $this->berkas([]), $this->berkas($this->contoh(), self::JUDUL, 'Lain')] as $berkas) {
            $this->post('/rekom-jf/impor', ['file' => $berkas])->assertSessionHasErrors('file');
        }
        $this->assertSame('Lama', RekomJf::sole()->instansi_nama);
    }

    public function test_akses_dan_penyaring(): void
    {
        $instansi = $this->instansi('A');
        RekomJf::create(['instansi_nama' => 'A', 'instansi_id' => $instansi->id, 'jabatan_nama' => 'Analis', 'pokja' => 'POKJA 1', 'rekom_total' => 5, 'catatan' => 'internal']);
        RekomJf::create(['instansi_nama' => 'B', 'jabatan_nama' => 'Analis', 'pokja' => 'POKJA 2', 'rekom_total' => 7]);

        $this->actingAs($this->user(Role::VerifikatorBkn))->get('/rekom-jf')
            ->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 12)->where('datas.data.0.catatan', 'internal')->where('canManage', true));
        $this->get('/rekom-jf?pokja=POKJA 2')->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 7)->has('datas.data', 1));
        $this->get('/rekom-jf/unduh')->assertOk();

        // operator hanya melihat instansinya, tanpa catatan internal
        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))->get('/rekom-jf')
            ->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 5)->has('datas.data', 1)->missing('datas.data.0.catatan')->where('opsi.pokja', ['POKJA 1']));
    }
}
