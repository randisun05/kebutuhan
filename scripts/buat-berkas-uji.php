<?php

/**
 * Membuat berkas paket uji coba di docs/pengujian/uji-coba/:
 * berkas impor (benar dan sengaja salah), PDF contoh, dan lembar periksa Excel dari tabel di SKENARIO.md.
 *
 * Pemakaian: php scripts/buat-berkas-uji.php
 * Angka harapan di SKENARIO.md dijaga oleh tests/Feature/SkenarioUjiCobaTest.php.
 */

use App\Services\RekomJfImporter;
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
                // teks ditulis eksplisit agar NIP 18 digit tidak berubah menjadi angka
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
$pegawai = ['nip', 'nama', 'kode_unit', 'kode_jabatan', 'status_kepegawaian', 'golongan', 'pendidikan', 'tanggal_lahir', 'tmt_jabatan'];
$abk = ['kode_unit', 'kode_jabatan', 'tahun', 'uraian_tugas', 'hasil_kerja', 'volume', 'satuan_periode', 'norma_waktu'];
$jf = RekomJfImporter::kolomTemplate();
$barisJf = fn (array $data) => array_map(fn ($k) => $data[$k] ?? null, $jf);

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

// Budi (BUP 60) dan Citra (BUP 58) mencapai batas usia pensiun tahun 2029
simpan("{$dir}/berkas/02-pegawai.xlsx", $pegawai, [
    ['196903101995031001', 'Budi Percobaan', 'UC-010', 'JPT-PRT-KADIS', 'pns', 'IV/c', 'S-2', '1969-03-10', '2021-01-04'],
    ['197106151998032001', 'Citra Percobaan', 'UC-010', 'JF-ASDM-1', 'pns', 'III/d', 'S-1', '1971-06-15', '2019-03-01'],
    ['199304202019031002', 'Dedi Percobaan', 'UC-010', 'JF-ASDM-1', 'pns', 'III/b', 'S-1', '1993-04-20', '2019-03-01'],
    ['198808082012012003', 'Endah Percobaan', 'UC-012', 'JF-ASDM-2', 'pns', 'III/c', 'S-1', '1988-08-08', '2020-07-01'],
    ['198202142008011004', 'Fajar Percobaan', 'UC-012', 'ADM-KABID', 'pns', 'IV/a', 'S-2', '1982-02-14', '2022-02-01'],
    ['198511302010012005', 'Gita Percobaan', 'UC-011', 'PGW-KASUBAG', 'pns', 'III/d', 'S-1', '1985-11-30', '2021-08-02'],
    ['199507072020121006', 'Hadi Percobaan', 'UC-021', 'JF-PRAKOM-1', 'pns', 'III/a', 'S-1', '1995-07-07', '2020-12-01'],
    ['199001012014021007', 'Indah Percobaan', 'UC-021', 'JF-PRAKOM-T', 'pns', 'II/d', 'D-III', '1990-01-01', '2016-02-01'],
    ['199112122015031008', 'Joko Percobaan', 'UC-021', 'JF-PRAKOM-T', 'pns', 'II/d', 'D-III', '1991-12-12', '2017-03-01'],
    ['199205052021212009', 'Kartika Percobaan', 'UC-021', 'JF-PRAKOM-T', 'pppk', 'VII', 'D-III', '1992-05-05', '2021-02-01'],
    ['198706062011011010', 'Lukman Percobaan', 'UC-020', 'PLK-ADMIN', 'pns', 'II/c', 'SMA', '1987-06-06', '2011-01-03'],
    ['199409092022212011', 'Maya Percobaan', 'UC-020', 'PLK-ADMIN', 'pppk', 'V', 'SMA', '1994-09-09', '2022-03-01'],
]);

simpan("{$dir}/berkas/03-abk.xlsx", $abk, [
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

simpan("{$dir}/berkas/04-pegawai-hasil-seleksi.xlsx", $pegawai, [
    ['200001152027031001', 'Nadia Percobaan', 'UC-010', 'JF-ASDM-1', 'pns', 'III/a', 'S-1', '2000-01-15', '2027-03-01'],
    ['199910102027031002', 'Oscar Percobaan', 'UC-021', 'JF-PRAKOM-1', 'pns', 'III/a', 'S-1', '1999-10-10', '2027-03-01'],
    ['200105202027032003', 'Putri Percobaan', 'UC-021', 'JF-PRAKOM-1', 'pns', 'III/a', 'S-1', '2001-05-20', '2027-03-01'],
]);

$kab = ['instansi' => 'Pemerintah Kab. Uji Coba', 'jenis_instansi' => 'KAB', 'pokja' => 'POKJA UJI'];
$kota = ['instansi' => 'Pemerintah Kota Percobaan', 'jenis_instansi' => 'KOT', 'pokja' => 'POKJA UJI'];
$analis = ['jabatan' => 'Analis SDM Aparatur'];
simpan("{$dir}/berkas/05-rekom-jf.xlsx", $jf, array_map($barisJf, [
    $kab + $analis + ['status_rekom' => 'Selesai', 'jenis_rekom' => 'Rekom baru', 'nomor_rekom' => 'UJI/001/REKOM/2026', 'tanggal_rekom' => '05/11/2026',
        'bezetting_pertama' => 2, 'bezetting_muda' => 2, 'bezetting_madya' => 0, 'bezetting_utama' => 0,
        'rekom_pertama' => 4, 'rekom_muda' => 3, 'rekom_madya' => 1, 'rekom_utama' => 0],
    $kab + ['jabatan' => 'Pranata SDM Aparatur', 'status_rekom' => 'Belum Usul', 'bezetting_pertama' => 1],
    $kota + $analis + ['status_rekom' => 'Dikembalikan', 'nomor_pengembalian' => 'UJI/002/KEMBALI/2026', 'tanggal_pengembalian' => '10/11/2026', 'bezetting_pertama' => 3],
    $kota + ['jabatan' => 'Asesor SDM Aparatur', 'status_rekom' => 'Selesai', 'jenis_rekom' => 'Rekom baru', 'nomor_rekom' => 'UJI/003/REKOM/2026', 'tanggal_rekom' => '12/11/2026',
        'bezetting_pertama' => 1, 'rekom_pertama' => 2, 'rekom_muda' => 1],
]));

simpan("{$dir}/berkas/06-rekom-jf-pembaruan.xlsx", $jf, array_map($barisJf, [
    $kab + $analis + ['rekom_pertama' => 5],
    $kab + ['jabatan' => 'Pranata SDM Aparatur', 'status_rekom' => 'Selesai', 'jenis_rekom' => 'Rekom baru', 'nomor_rekom' => 'UJI/004/REKOM/2026', 'tanggal_rekom' => '01/12/2026',
        'rekom_pertama' => 2, 'rekom_muda' => 1],
    $kota + $analis,
    $kab + ['jabatan' => 'Auditor Manajemen ASN', 'status_rekom' => 'Belum Usul', 'bezetting_pertama' => 0],
]));

// ---------------------------------------------------------------- berkas yang sengaja salah

simpan("{$dir}/berkas/salah/unit-kerja-salah.xlsx", $unit, [
    ['UC-030', '', 'UC-001', 'II'],
    ['', 'Unit tanpa kode', 'UC-001', 'III'],
    ['UC-012', 'Bidang Pengadaan dan Informasi Kepegawaian', 'UC-010', 'V', 'Kepala Bidang'],
    ['UC-021', 'Bidang Aplikasi Informatika', 'UC-999', 'III', 'Kepala Bidang'],
]);

simpan("{$dir}/berkas/salah/pegawai-salah.xlsx", $pegawai, [
    ['19900101201503100', 'Salah NIP 17 digit', 'UC-010', 'JF-ASDM-1', 'pns'],
    ['199001012015031901', 'Salah Kode Unit', 'UC-999', 'JF-ASDM-1', 'pns'],
    ['199001012015031902', 'Salah Kode Jabatan', 'UC-010', 'JF-TIDAK-ADA', 'pns'],
    ['199001012015031903', '', 'UC-010', 'JF-ASDM-1', 'pns'],
]);

simpan("{$dir}/berkas/salah/abk-salah.xlsx", $abk, [
    ['UC-999', 'JF-ASDM-1', 2027, 'Kode unit salah', 'Dokumen', 10, 'tahun', 60],
    ['UC-010', 'JF-AK-1', 2027, 'Volume bukan angka', 'Dokumen', 'sepuluh', 'tahun', 60],
    ['UC-010', 'JF-AK-1', 2027, 'Periode salah', 'Dokumen', 10, 'triwulan', 60],
    ['UC-010', 'JF-ASDM-1', 2027, 'Menimpa ABK yang sudah final', 'Dokumen', 1, 'tahun', 60],
]);

simpan("{$dir}/berkas/salah/rekom-jf-tanpa-kolom-instansi.xlsx", ['nama', 'jabatan', 'rekom_pertama'], [['Pemerintah Kab. Uji Coba', 'Analis SDM Aparatur', 9]]);
simpan("{$dir}/berkas/salah/rekom-jf-isi-salah.xlsx", $jf, array_map($barisJf, [
    $kota + ['jabatan' => 'Pranata SDM Aparatur', 'status_rekom' => 'Sudah Beres', 'bezetting_pertama' => 'dua', 'bezetting_muda' => 1],
]));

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
