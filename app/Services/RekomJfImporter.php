<?php

namespace App\Services;

use App\Models\Instansi;
use App\Models\RekomJf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Impor "Rekap Kebutuhan JFMASN.xlsx" (sheet Input Data) ke tabel rekom_jf.
 *
 * Berkas dianggap sumber lengkap: seluruh isi tabel diganti dalam satu transaksi. Bila susunan kolom
 * tidak dikenali atau tidak ada baris yang sah, impor dibatalkan dan data lama tetap utuh.
 */
class RekomJfImporter
{
    public const SHEET = 'Input Data (Instansi Baru)';

    /** Kolom (1 = A) => potongan judul yang harus ada, untuk mendeteksi susunan yang bergeser. */
    private const JUDUL = [
        4 => 'NAMA INSTANSI', 5 => 'JABATAN', 6 => 'JENIS INSTANSI', 7 => 'POKJA', 8 => 'STATUS REKOMENDASI',
        10 => 'NO SURAT REKOM', 11 => 'TGL SURAT REKOM', 13 => 'PENGEMBALIAN', 15 => 'JENIS REKOMENDASI',
        18 => 'PERTAMA', 21 => 'UTAMA', 22 => 'TOTAL BEZ', 23 => 'PERTAMA', 26 => 'UTAMA', 27 => 'TOTAL PERHITUNGAN',
        32 => 'DITETAPKAN SESUAI', 38 => 'PERTAMA', 41 => 'UTAMA', 42 => 'PENETAPAN MENPAN', 43 => 'PENETAPAN MENPAN',
        48 => 'STATUS PERSETUJUAN MENPAN', 49 => 'JUMLAH PENETAPAN', 50 => 'WILAYAH KERJA', 51 => 'CATATAN',
    ];

    private const KOLOM_TERAKHIR = 51;

    /** @return array{baris: int, terpetakan: int, instansi: int, instansi_terpetakan: int, peringatan: string[]} */
    public function impor(string $path): array
    {
        $sheet = $this->baca($path);
        $peta = $this->petaInstansi();
        $peringatan = [];
        $rows = [];

        $awal = $this->barisJudul($sheet) + 1;
        $akhir = $sheet->getHighestDataRow(); // mahal, jangan dipanggil di dalam perulangan
        for ($n = $awal; $n <= $akhir; $n++) {
            $nama = $this->teks($sheet, 4, $n);
            $jabatan = $this->teks($sheet, 5, $n);
            // baris nomor kolom ("1.", "2.", ...) dan baris kosong di bawah judul
            if ((! $nama && ! $jabatan) || (is_numeric($nama) && is_numeric($jabatan))) {
                continue;
            }
            if (! $nama || ! $jabatan) {
                $peringatan[] = "Baris {$n}: nama instansi atau jabatan kosong, dilewati.";

                continue;
            }

            $kunci = Str::lower($nama.'|'.$jabatan);
            if (isset($rows[$kunci])) {
                $peringatan[] = "Baris {$n}: {$nama} – {$jabatan} muncul lebih dari sekali, yang dipakai baris pertama.";

                continue;
            }
            $rows[$kunci] = $this->baris($sheet, $n, $nama, $jabatan, $peta, $peringatan);
        }

        $sheet->getParent()->disconnectWorksheets();

        if (! $rows) {
            throw new RuntimeException('Tidak ada baris data yang dapat dibaca. Data lama tidak diubah.');
        }

        DB::transaction(function () use ($rows) {
            RekomJf::query()->delete();
            foreach (array_chunk(array_values($rows), 20) as $chunk) { // kecil agar tidak melewati batas parameter SQLite
                RekomJf::insert($chunk);
            }
        });

        $semua = collect($rows);

        return [
            'baris' => $semua->count(),
            'terpetakan' => $semua->whereNotNull('instansi_id')->count(),
            'instansi' => $semua->pluck('instansi_nama')->unique()->count(),
            'instansi_terpetakan' => $semua->pluck('instansi_id')->filter()->unique()->count(),
            'peringatan' => $peringatan,
        ];
    }

    private function baca(string $path): Worksheet
    {
        // berkas asli berisi 39 sheet; sekitar 90 MB saat dibaca
        $batas = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($batas > 0 && $batas < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $reader = new Xlsx;
        if (! is_file($path) || ! $reader->canRead($path)) {
            throw new RuntimeException('Berkas tidak dapat dibaca sebagai Excel (.xlsx).');
        }
        if (! in_array(self::SHEET, $reader->listWorksheetNames($path), true)) {
            throw new RuntimeException('Sheet "'.self::SHEET.'" tidak ditemukan di berkas.');
        }

        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(self::SHEET);
        $reader->setReadFilter(new class(self::KOLOM_TERAKHIR) implements IReadFilter
        {
            public function __construct(private int $maks) {}

            public function readCell($columnAddress, $row, $worksheetName = ''): bool
            {
                return Coordinate::columnIndexFromString($columnAddress) <= $this->maks;
            }
        });

        return $reader->load($path)->getSheetByName(self::SHEET);
    }

    private function barisJudul(Worksheet $sheet): int
    {
        for ($n = 1; $n <= 10; $n++) {
            if (! str_contains($this->judul($sheet, 4, $n), 'NAMA INSTANSI')) {
                continue;
            }
            foreach (self::JUDUL as $kolom => $harus) {
                if (! str_contains($this->judul($sheet, $kolom, $n), $harus)) {
                    throw new RuntimeException('Susunan kolom berubah: kolom '.Coordinate::stringFromColumnIndex($kolom)
                        ." seharusnya \"{$harus}\". Data lama tidak diubah.");
                }
            }

            return $n;
        }

        throw new RuntimeException('Baris judul kolom tidak ditemukan. Data lama tidak diubah.');
    }

    private function judul(Worksheet $sheet, int $kolom, int $n): string
    {
        return Str::upper(Str::squish((string) $this->nilai($sheet, $kolom, $n)));
    }

    private function baris(Worksheet $sheet, int $n, string $nama, string $jabatan, array $peta, array &$peringatan): array
    {
        $nomorRekom = $this->teks($sheet, 10, $n);
        $tanggalRekom = $this->tanggal($sheet, 11, $n);
        $nomorMenpan = $this->teks($sheet, 42, $n);
        $tanggalMenpan = $this->tanggal($sheet, 43, $n);

        $bezetting = $this->jenjang($sheet, 18, $n);
        $rekom = $this->jenjang($sheet, 23, $n);
        $penetapan = $this->jenjang($sheet, 38, $n);

        // angka 0 tanpa surat berarti belum ada rekomendasi/penetapan, bukan "ditetapkan nol"
        if (! $nomorRekom && ! array_sum($rekom)) {
            $rekom = array_fill(0, 5, null);
        }
        if (! $nomorMenpan && ! array_sum($penetapan)) {
            $penetapan = array_fill(0, 5, null);
        }
        $jumlahPenetapan = $this->angka($this->nilai($sheet, 49, $n));
        if ($penetapan[4] === null && $jumlahPenetapan) {
            $penetapan[4] = $jumlahPenetapan;
            $peringatan[] = "Baris {$n}: {$nama} – {$jabatan}, penetapan {$jumlahPenetapan} tanpa rincian jenjang.";
        }

        $kolom = [];
        foreach (compact('bezetting', 'rekom', 'penetapan') as $blok => $nilai) {
            foreach ([1, 2, 3, 4, 'total'] as $i => $akhiran) {
                $kolom["{$blok}_{$akhiran}"] = $nilai[$i];
            }
        }

        $catatan = array_unique(array_filter([$this->teks($sheet, 33, $n), $this->teks($sheet, 51, $n)]));
        $sesuai = Str::ucfirst(Str::lower((string) $this->teks($sheet, 32, $n)));

        return [
            'instansi_nama' => $nama,
            'instansi_id' => $peta[$this->kunciInstansi($nama)] ?? null,
            'jabatan_nama' => $jabatan,
            'jenis_instansi' => $this->teks($sheet, 6, $n),
            'pokja' => $this->teks($sheet, 7, $n),
            'wilayah_kerja' => $this->teks($sheet, 50, $n),
            'status_rekom' => $this->teks($sheet, 8, $n),
            'jenis_rekom' => $this->teks($sheet, 15, $n),
            'nomor_rekom' => $nomorRekom,
            'tanggal_rekom' => $tanggalRekom,
            'tahun_rekom' => $this->tahun($tanggalRekom),
            'nomor_pengembalian' => $this->teks($sheet, 13, $n),
            'tanggal_pengembalian' => $this->tanggal($sheet, 14, $n),
            'status_menpan' => $this->teks($sheet, 48, $n),
            'nomor_menpan' => $nomorMenpan,
            'tanggal_menpan' => $tanggalMenpan,
            'tahun_menpan' => $this->tahun($tanggalMenpan),
            'penandatangan' => $this->teks($sheet, 45, $n),
            ...$kolom,
            'sesuai_bezetting' => in_array($sesuai, ['Ya', 'Tidak'], true) ? $sesuai : null,
            'catatan' => $catatan ? implode("\n", $catatan) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /** Nilai empat jenjang mulai dari $kolom, ditambah total. Semuanya null bila tidak ada yang diisi. */
    private function jenjang(Worksheet $sheet, int $kolom, int $n): array
    {
        $nilai = array_map(fn ($i) => $this->angka($this->nilai($sheet, $kolom + $i, $n)), range(0, 3));
        $terisi = array_filter($nilai, fn ($v) => $v !== null);

        return [...$nilai, $terisi ? array_sum($terisi) : null];
    }

    private function angka(mixed $nilai): ?int
    {
        return is_numeric($nilai) ? max(0, (int) round((float) $nilai)) : null;
    }

    /** Nilai sel; untuk rumus dipakai hasil terakhir yang tersimpan di berkas. Galat (#N/A dst.) dan TRUE/FALSE = kosong. */
    private function nilai(Worksheet $sheet, int $kolom, int $n): mixed
    {
        /** @var Cell|null $cell */
        $cell = $sheet->cellExists([$kolom, $n]) ? $sheet->getCell([$kolom, $n]) : null;
        $nilai = $cell?->isFormula() ? $cell->getOldCalculatedValue() : $cell?->getValue();

        if (is_bool($nilai) || (is_string($nilai) && preg_match('/^#(N\/A|REF!|VALUE!|NAME\?|DIV\/0!|NUM!|NULL!)$/', trim($nilai)))) {
            return null;
        }

        return $nilai;
    }

    /** Teks rapi; baris baru dipertahankan karena satu sel dapat berisi beberapa surat. */
    private function teks(Worksheet $sheet, int $kolom, int $n): ?string
    {
        return $this->rapikan((string) $this->nilai($sheet, $kolom, $n));
    }

    private function rapikan(string $teks): ?string
    {
        $baris = array_map(fn ($b) => trim(preg_replace('/^-\s*/', '', Str::squish($b))), preg_split('/\R/u', $teks));

        return implode("\n", array_filter($baris, fn ($b) => $b !== '')) ?: null;
    }

    private function tanggal(Worksheet $sheet, int $kolom, int $n): ?string
    {
        $nilai = $this->nilai($sheet, $kolom, $n);

        return is_numeric($nilai)
            ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nilai))->format('d/m/Y')
            : $this->rapikan((string) $nilai);
    }

    /** Tahun surat terakhir dari teks tanggal. */
    private function tahun(?string $tanggal): ?int
    {
        preg_match_all('/(?<!\d)20\d{2}(?!\d)/', (string) $tanggal, $m);

        return $m[0] ? (int) max($m[0]) : null;
    }

    /** Peta nama instansi (dinormalkan) => id. Nama yang ambigu tidak dipetakan. */
    private function petaInstansi(): array
    {
        return Instansi::query()->get(['id', 'nama'])
            ->groupBy(fn ($i) => $this->kunciInstansi($i->nama))
            ->filter(fn ($grup) => $grup->count() === 1)
            ->map(fn ($grup) => $grup->first()->id)->all();
    }

    /** "Pemerintah Kab. Kep. Mentawai" dan "Pemerintah Kabupaten Kepulauan Mentawai" menghasilkan kunci yang sama. */
    private function kunciInstansi(string $nama): string
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($nama)), -1, PREG_SPLIT_NO_EMPTY);
        $singkatan = ['kab' => 'kabupaten', 'kep' => 'kepulauan', 'prov' => 'provinsi'];
        $kata = array_map(fn ($k) => $singkatan[$k] ?? $k, $kata);

        return implode(' ', array_diff($kata, ['pemerintah']));
    }
}
