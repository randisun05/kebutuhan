<?php

/**
 * Membuat berkas paket uji coba di docs/pengujian/uji-coba/:
 * berkas impor (benar dan sengaja salah), PDF contoh, dan lembar periksa Excel dari tabel di SKENARIO.md.
 *
 * Pemakaian: php scripts/buat-berkas-uji.php
 * Angka harapan di SKENARIO.md dijaga oleh tests/Feature/SkenarioUjiCobaTest.php.
 */

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require __DIR__.'/../vendor/autoload.php';

$dir = __DIR__.'/../docs/pengujian/uji-coba';
@mkdir("{$dir}/berkas/salah", 0775, true);

function isi(Worksheet $sheet, array $rows): void
{
    foreach ($rows as $r => $row) {
        foreach (array_values($row) as $k => $nilai) {
            if ($nilai !== null && $nilai !== '') {
                // teks ditulis eksplisit agar kode tidak berubah menjadi angka
                $sheet->setCellValueExplicit([$k + 1, $r + 1], $nilai, is_int($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
    }
}

function judul(Worksheet $sheet, int $baris, int $kolom): void
{
    $gaya = $sheet->getStyle([1, $baris, $kolom, $baris]);
    $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0D3B8C');
}

function simpan(string $path, array $kolom, array $rows): void
{
    $buku = new Spreadsheet;
    $sheet = $buku->getActiveSheet();
    isi($sheet, [$kolom, ...$rows]);
    judul($sheet, 1, count($kolom));
    foreach (range(1, count($kolom)) as $k) {
        $sheet->getColumnDimensionByColumn($k)->setAutoSize(true);
    }
    $sheet->freezePane('A2');
    (new Xlsx($buku))->save($path);
    echo '✓ '.basename($path).PHP_EOL;
}

$unit = ['kode', 'nama', 'kode_induk', 'eselon', 'nama_jabatan_pimpinan', 'siasn_unor_id'];
$abk = ['kode_unit', 'kode_jabatan', 'tahun', 'uraian_tugas', 'hasil_kerja', 'volume', 'satuan_periode', 'norma_waktu'];

// ---------------------------------------------------------------- berkas yang benar

// UC-012 sengaja ditulis sebelum induknya: urutan baris bebas
simpan("{$dir}/berkas/01-unit-kerja.xlsx", $unit, [
    ['UC-012', 'Bidang Pengadaan dan Informasi Kepegawaian', 'UC-010', 'III', 'Kepala Bidang'],
    ['UC-001', 'Sekretariat Daerah', '', 'II', 'Sekretaris Daerah'],
    ['UC-010', 'Badan Kepegawaian dan Pengembangan SDM', 'UC-001', 'II', 'Kepala Badan'],
    ['UC-011', 'Sekretariat BKPSDM', 'UC-010', 'III', 'Sekretaris Badan'],
    ['UC-020', 'Dinas Komunikasi dan Informatika', 'UC-001', 'II', 'Kepala Dinas'],
    ['UC-021', 'Bidang Aplikasi Informatika', 'UC-020', 'III', 'Kepala Bidang'],
]);

simpan("{$dir}/berkas/02-abk.xlsx", $abk, [
    ['UC-010', 'JPT-PRT-KADIS', 2027, 'Memimpin dan mengendalikan program badan', 'Dokumen', 240, 'tahun', 300],
    ['UC-010', 'JF-ASDM-1', 2027, 'Menyusun rencana kebutuhan pegawai', 'Dokumen', 300, 'tahun', 240],
    ['UC-010', 'JF-ASDM-1', 2027, 'Memverifikasi berkas layanan kepegawaian', 'Berkas', 40, 'bulan', 300],
    ['UC-010', 'JF-ASDM-1', 2027, 'Memberi konsultasi kepegawaian', 'Layanan', 2, 'hari', 150],
    ['UC-011', 'PGW-KASUBAG', 2027, 'Mengoordinasikan tata usaha dan kepegawaian', 'Laporan', 12, 'bulan', 500],
    ['UC-012', 'ADM-KABID', 2027, 'Mengendalikan kegiatan bidang', 'Laporan', 240, 'tahun', 300],
    ['UC-012', 'JF-ASDM-2', 2027, 'Menyusun rekomendasi kebijakan pengadaan', 'Rekomendasi', 24, 'tahun', 1200],
    ['UC-012', 'JF-ASDM-2', 2027, 'Menganalisis data kepegawaian', 'Laporan', 10, 'minggu', 240],
    ['UC-012', 'JF-PRAKOM-T', 2027, 'Mengolah data kepegawaian', 'Data', 25, 'bulan', 240],
    ['UC-021', 'JF-PRAKOM-1', 2027, 'Mengembangkan aplikasi', 'Modul', 12, 'tahun', 6000],
    ['UC-021', 'JF-PRAKOM-1', 2027, 'Memelihara server', 'Laporan', 20, 'bulan', 300],
    ['UC-021', 'JF-PRAKOM-1', 2027, 'Menangani gangguan', 'Tiket', 4, 'hari', 90],
    ['UC-021', 'JF-PRAKOM-1', 2027, 'Mencadangkan data', 'Salinan', 1, 'minggu', 300],
    ['UC-021', 'JF-PRAKOM-T', 2027, 'Memasang dan merawat perangkat', 'Perangkat', 400, 'tahun', 180],
]);

// ---------------------------------------------------------------- berkas yang sengaja salah

simpan("{$dir}/berkas/salah/unit-kerja-salah.xlsx", $unit, [
    ['UC-030', '', 'UC-001', 'II'],
    ['', 'Unit tanpa kode', 'UC-001', 'III'],
    ['UC-012', 'Bidang Pengadaan dan Informasi Kepegawaian', 'UC-010', 'V', 'Kepala Bidang'],
    ['UC-021', 'Bidang Aplikasi Informatika', 'UC-999', 'III', 'Kepala Bidang'],
]);

simpan("{$dir}/berkas/salah/abk-salah.xlsx", $abk, [
    ['UC-999', 'JF-ASDM-1', 2027, 'Kode unit salah', 'Dokumen', 10, 'tahun', 60],
    ['UC-010', 'JF-AK-1', 2027, 'Volume bukan angka', 'Dokumen', 'sepuluh', 'tahun', 60],
    ['UC-010', 'JF-AK-1', 2027, 'Periode salah', 'Dokumen', 10, 'triwulan', 60],
    ['UC-010', 'JF-ASDM-1', 2027, 'Menimpa ABK yang sudah final', 'Dokumen', 1, 'tahun', 60],
]);

file_put_contents("{$dir}/berkas/salah/bukan-excel.txt", "Berkas ini bukan Excel. Dipakai untuk menguji penolakan jenis berkas.\n");

// ---------------------------------------------------------------- PDF contoh

foreach (['surat-pengantar-contoh' => 'Surat Pengantar Usulan', 'berkas-sk-contoh' => 'Keputusan Penetapan Kebutuhan'] as $nama => $judul) {
    $pdf = new Dompdf;
    $pdf->loadHtml("<h2>{$judul}</h2><p>CONTOH untuk uji coba SIMONKEB. Bukan dokumen resmi dan tidak berlaku.</p>");
    $pdf->render();
    file_put_contents("{$dir}/berkas/{$nama}.pdf", $pdf->output());
    echo "✓ {$nama}.pdf\n";
}

// ---------------------------------------------------------------- lembar periksa dari SKENARIO.md

if (! is_file("{$dir}/SKENARIO.md")) {
    exit("! SKENARIO.md belum ada; lembar periksa dilewati.\n");
}
$polos = fn (string $t) => trim(preg_replace(['/\*+|`/', '/\[([^\]]+)\]\([^)]+\)/', '/<br>/'], ['', '$1', "\n"], $t));
$langkah = $akun = [];
$tahap = '';
foreach (file("{$dir}/SKENARIO.md", FILE_IGNORE_NEW_LINES) as $b) {
    if (preg_match('/^## (Tahap .+)/', $b, $m)) {
        $tahap = $m[1];
    } elseif (preg_match('/^\| (\d+\.\d+) \|/', $b)) {
        $langkah[] = [$tahap, ...array_map($polos, array_slice(explode('|', $b), 1, 4))];
    } elseif (preg_match('/^\| [^|]+ \| `[^`]+@/', $b)) {
        $akun[] = array_map($polos, array_slice(explode('|', $b), 1, 5));
    }
}

$buku = new Spreadsheet;
$s = $buku->getActiveSheet()->setTitle('Lembar Periksa');
isi($s, [['Lembar Periksa Uji Coba SIMONKEB'], ['Penguji:', '', '', 'Tanggal:'], ['Lulus:', '', '', 'Gagal:'],
    ['Tahap', 'No', 'Akun', 'Langkah', 'Hasil yang diharapkan', 'Hasil', 'Catatan'], ...array_map(fn ($l) => [...$l], $langkah)]);
$akhir = count($langkah) + 4;
$s->setCellValue('B3', "=COUNTIF(F5:F{$akhir},\"LULUS\")");
$s->setCellValue('E3', "=COUNTIF(F5:F{$akhir},\"GAGAL\")");
$s->getStyle('B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
$s->getStyle('E3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
$s->getStyle('A1')->getFont()->setBold(true)->setSize(14);
judul($s, 4, 7);
foreach ([24, 7, 14, 60, 60, 11, 34] as $k => $lebar) {
    $s->getColumnDimension(Coordinate::stringFromColumnIndex($k + 1))->setWidth($lebar);
}
$s->getStyle("A5:G{$akhir}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
$s->getStyle("A4:G{$akhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CFD6E2');
$s->getDataValidation("F5:F{$akhir}")->setType('list')->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)->setFormula1('"LULUS,GAGAL,DILEWATI"');
$s->freezePane('A5');
$s->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(4, 4);

$a = $buku->createSheet()->setTitle('Akun');
isi($a, [['Peran', 'Email', 'Password', 'Instansi', 'Tersedia'], ...$akun]);
judul($a, 1, 5);
foreach (range(1, 5) as $k) {
    $a->getColumnDimensionByColumn($k)->setAutoSize(true);
}
$buku->setActiveSheetIndex(0);
(new Xlsx($buku))->save("{$dir}/Lembar-Periksa.xlsx");
echo '✓ Lembar-Periksa.xlsx: '.count($langkah).' langkah, '.count($akun)." akun\n";
