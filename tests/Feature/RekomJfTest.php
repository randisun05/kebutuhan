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

        // impor ulang mengganti, tidak menggandakan
        $this->post('/rekom-jf/impor', ['file' => $this->berkas(array_slice($this->contoh(), 0, 2))]);
        $this->assertSame(2, RekomJf::count());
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
            ->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 12)->where('datas.data.0.catatan', 'internal')->where('canImport', false));
        $this->get('/rekom-jf?pokja=POKJA 2')->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 7)->has('datas.data', 1));
        $this->get('/rekom-jf/unduh')->assertOk();
        $this->post('/rekom-jf/impor')->assertForbidden();

        // operator hanya melihat instansinya, tanpa catatan internal
        $this->actingAs($this->user(Role::OperatorInstansi, $instansi))->get('/rekom-jf')
            ->assertInertia(fn ($p) => $p->where('ringkasan.rekom', 5)->has('datas.data', 1)->missing('datas.data.0.catatan')->where('opsi.pokja', ['POKJA 1']));
    }
}
