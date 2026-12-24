<?php

namespace App\Services;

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
 * Impor rekomendasi JF MASN ke tabel rekom_jf, dari rekap Excel tim data (sheet Input Data) atau template sederhana.
 *
 * Impor adalah salah satu cara input, jadi tidak pernah menghapus: baris dicocokkan lewat instansi + jabatan,
 * yang baru ditambahkan dan yang ada diperbarui. Baris yang sudah diubah manual tidak ditimpa, tetapi dilaporkan
 * bila isinya berbeda. Pada rekap sel kosong mengosongkan nilai; pada template sel kosong tidak mengubah nilai lama.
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

    /** Kolom teks pada template (nama kolom sama dengan kolom tabel) => panjang maksimal. */
    private const TEMPLATE_TEKS = [
        'jenis_instansi' => 10, 'pokja' => 20, 'wilayah_kerja' => 100, 'status_rekom' => 50, 'jenis_rekom' => 50,
        'nomor_rekom' => null, 'tanggal_rekom' => null, 'nomor_pengembalian' => null, 'tanggal_pengembalian' => null,
        'nomor_menpan' => null, 'tanggal_menpan' => null, 'penandatangan' => null, 'sesuai_bezetting' => 10, 'catatan' => null,
    ];

    private const TEMPLATE_JENJANG = [1 => 'pertama', 2 => 'muda', 3 => 'madya', 4 => 'utama'];

    /** @return string[] judul kolom template */
    public static function kolomTemplate(): array
    {
        $angka = [];
        foreach (array_keys(RekomJf::BLOK) as $blok) {
            foreach (self::TEMPLATE_JENJANG as $jenjang) {
                $angka[] = "{$blok}_{$jenjang}";
            }
        }

        return ['instansi', 'jabatan', ...array_keys(self::TEMPLATE_TEKS), ...$angka];
    }

    /** @return array{baris: int, baru: int, diperbarui: int, tetap: int, manual: int, instansi: int, terpetakan: int, peringatan: string[]} */
    public function impor(string $path): array
    {
        [$sheet, $rekap] = $this->baca($path);
        $peringatan = [];
        $rows = $rekap ? $this->barisRekap($sheet, $peringatan) : $this->barisTemplate($sheet, $peringatan);
        $sheet->getParent()->disconnectWorksheets();

        if (! $rows) {
            throw new RuntimeException('Tidak ada baris data yang dapat dibaca. Data tidak diubah.'.($peringatan ? ' '.$peringatan[0] : ''));
        }

        return DB::transaction(fn () => $this->simpan($rows, $rekap, $peringatan));
    }

    /** Baris rekap tim data, sudah lengkap dengan total. */
    private function barisRekap(Worksheet $sheet, array &$peringatan): array
    {
        $rows = [];
        $awal = $this->barisJudul($sheet) + 1;
        $akhir = $sheet->getHighestDataRow(); // mahal, jangan dipanggil di dalam perulangan
        for ($n = $awal; $n <= $akhir; $n++) {
            $nama = $this->teks($sheet, 4, $n);
            $jabatan = $this->teks($sheet, 5, $n);
            // baris nomor kolom ("1.", "2.", ...) di bawah judul
            if (is_numeric($nama) && is_numeric($jabatan)) {
                continue;
            }
            if ($this->kunciSah($nama, $jabatan, $n, $rows, $peringatan)) {
                $rows[RekomJf::kunci($nama, $jabatan)] = $this->baris($sheet, $n, $nama, $jabatan, $peringatan);
            }
        }

        return $rows;
    }

    /** Baris template: hanya kolom yang terisi yang dibawa. */
    private function barisTemplate(Worksheet $sheet, array &$peringatan): array
    {
        $kolom = [];
        $kolomAkhir = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        for ($k = 1; $k <= $kolomAkhir; $k++) {
            $kolom[Str::lower((string) $this->teks($sheet, $k, 1))] = $k;
        }
        if (! isset($kolom['instansi'], $kolom['jabatan'])) {
            throw new RuntimeException('Format berkas tidak dikenali: tidak ada sheet "'.self::SHEET.'" (rekap tim data) maupun kolom "instansi" dan "jabatan" (template). Data tidak diubah.');
        }

        $rows = [];
        $akhir = $sheet->getHighestDataRow();
        for ($n = 2; $n <= $akhir; $n++) {
            $nama = $this->teks($sheet, $kolom['instansi'], $n);
            $jabatan = $this->teks($sheet, $kolom['jabatan'], $n);
            if (! $this->kunciSah($nama, $jabatan, $n, $rows, $peringatan)) {
                continue;
            }

            $data = ['instansi_nama' => $nama, 'jabatan_nama' => $jabatan];
            foreach (self::TEMPLATE_TEKS as $nk => $maks) {
                $nilai = isset($kolom[$nk]) ? (str_starts_with($nk, 'tanggal_') ? $this->tanggal($sheet, $kolom[$nk], $n) : $this->teks($sheet, $kolom[$nk], $n)) : null;
                if ($nilai === null) {
                    continue;
                }
                $nilai = $this->bakukan($nk, $nilai);
                if ($nilai === null || ($maks && mb_strlen($nilai) > $maks)) {
                    $peringatan[] = "Baris {$n}: isi {$nk} tidak dikenali atau terlalu panjang, diabaikan.";

                    continue;
                }
                $data[$nk] = $nilai;
            }
            foreach (array_keys(RekomJf::BLOK) as $blok) {
                foreach (self::TEMPLATE_JENJANG as $j => $akhiran) {
                    $nk = "{$blok}_{$akhiran}";
                    $nilai = isset($kolom[$nk]) ? $this->nilai($sheet, $kolom[$nk], $n) : null;
                    if ($nilai === null || $nilai === '') {
                        continue;
                    }
                    if (! is_numeric($nilai) || $nilai < 0 || $nilai > 100000 || (float) $nilai !== floor((float) $nilai)) {
                        $peringatan[] = "Baris {$n}: {$nk} harus bilangan bulat, diabaikan.";

                        continue;
                    }
                    $data["{$blok}_{$j}"] = (int) $nilai;
                }
            }
            $rows[RekomJf::kunci($nama, $jabatan)] = $data;
        }

        return $rows;
    }

    /** Samakan penulisan pilihan dengan yang dipakai aplikasi; null bila tidak dikenal. */
    private function bakukan(string $kolom, string $nilai): ?string
    {
        $pilihan = match ($kolom) {
            'status_rekom' => array_merge(array_combine(array_values(RekomJf::STATUS_REKOM), array_keys(RekomJf::STATUS_REKOM)), array_combine(array_keys(RekomJf::STATUS_REKOM), array_keys(RekomJf::STATUS_REKOM))),
            'jenis_rekom' => array_combine(RekomJf::JENIS_REKOM, RekomJf::JENIS_REKOM),
            'jenis_instansi' => array_merge(array_flip(RekomJf::JENIS_INSTANSI), array_combine(array_keys(RekomJf::JENIS_INSTANSI), array_keys(RekomJf::JENIS_INSTANSI))),
            'sesuai_bezetting' => ['Ya' => 'Ya', 'Tidak' => 'Tidak'],
            default => null,
        };

        return $pilihan === null ? $nilai : (array_change_key_case($pilihan)[Str::lower($nilai)] ?? null);
    }

    private function kunciSah(?string $nama, ?string $jabatan, int $n, array $rows, array &$peringatan): bool
    {
        if (! $nama && ! $jabatan) {
            return false;
        }
        $masalah = match (true) {
            ! $nama || ! $jabatan => 'nama instansi atau jabatan kosong, dilewati.',
            mb_strlen($nama) > 191 || mb_strlen($jabatan) > 100 => 'nama instansi atau jabatan terlalu panjang, dilewati.',
            isset($rows[RekomJf::kunci($nama, $jabatan)]) => "{$nama} – {$jabatan} muncul lebih dari sekali, yang dipakai baris pertama.",
            default => null,
        };
        if ($masalah) {
            $peringatan[] = "Baris {$n}: {$masalah}";
        }

        return $masalah === null;
    }

    private function simpan(array $rows, bool $rekap, array $peringatan): array
    {
        $peta = RekomJf::petaInstansi();
        $ada = RekomJf::query()->toBase()->lockForUpdate()->get()->keyBy(fn ($r) => RekomJf::kunci($r->instansi_nama, $r->jabatan_nama));
        $waktu = now();
        $baru = [];
        $hasil = ['baris' => count($rows), 'baru' => 0, 'diperbarui' => 0, 'tetap' => 0, 'manual' => 0];
        $berbeda = [];

        foreach ($rows as $kunci => $data) {
            $lama = $ada->get($kunci);
            foreach (array_filter(self::TEMPLATE_TEKS) + ['status_menpan' => 50] as $k => $maks) {
                if (isset($data[$k])) {
                    $data[$k] = mb_substr($data[$k], 0, $maks);
                }
            }
            if (! $rekap) {
                $data = RekomJf::lengkapi($data, $lama ? (array) $lama : []);
            }

            if (! $lama) {
                $baru[] = $data;
                $hasil['baru']++;

                continue;
            }

            $ubah = array_filter($data, fn ($v, $k) => (string) $v !== (string) $lama->{$k}, ARRAY_FILTER_USE_BOTH);
            if ($lama->diubah_manual_at) {
                $hasil['manual']++;
                if ($ubah) {
                    $berbeda[] = "{$lama->instansi_nama} – {$lama->jabatan_nama}: sudah diubah manual, tidak ditimpa (berbeda: ".implode(', ', array_map(fn ($k) => str_replace('_', ' ', $k), array_keys($ubah))).').';
                }

                continue;
            }

            DB::table('rekom_jf')->where('id', $lama->id)->update($ubah + ['diimpor_at' => $waktu] + ($ubah ? ['updated_at' => $waktu] : []));
            $hasil[$ubah ? 'diperbarui' : 'tetap']++;
        }

        // kolom disamakan karena insert massal menuntut susunan yang sama
        $kosong = array_fill_keys(array_keys(array_merge(...($baru ?: [[]]))), null);
        foreach (array_chunk($baru, 20) as $chunk) { // kecil agar tidak melewati batas parameter SQLite
            DB::table('rekom_jf')->insert(array_map(fn ($r) => array_merge($kosong, $r, ['diimpor_at' => $waktu, 'created_at' => $waktu, 'updated_at' => $waktu]), $chunk));
        }

        // hubungkan ulang semua baris ke master, termasuk instansi yang baru ditambahkan atau berganti nama
        $semua = DB::table('rekom_jf')->get(['id', 'instansi_nama', 'instansi_id']);
        foreach ($semua->groupBy(fn ($r) => $peta[RekomJf::kunciInstansi($r->instansi_nama)] ?? 0) as $id => $grup) {
            $salah = $grup->filter(fn ($r) => (int) $r->instansi_id !== (int) $id)->pluck('id');
            foreach ($salah->chunk(500) as $ids) {
                DB::table('rekom_jf')->whereIn('id', $ids)->update(['instansi_id' => $id ?: null]);
            }
        }

        $nama = array_unique(array_map(fn ($r) => RekomJf::kunciInstansi($r['instansi_nama']), $rows));

        return $hasil + [
            'instansi' => count($nama),
            'terpetakan' => count(array_intersect_key(array_flip($nama), $peta)),
            'peringatan' => [...$berbeda, ...$peringatan],
        ];
    }

    /** @return array{0: Worksheet, 1: bool} sheet dan apakah berkasnya rekap tim data */
    private function baca(string $path): array
    {
        // rekap asli berisi 39 sheet; sekitar 90 MB saat dibaca
        $batas = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($batas > 0 && $batas < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $reader = new Xlsx;
        if (! is_file($path) || ! $reader->canRead($path)) {
            throw new RuntimeException('Berkas tidak dapat dibaca sebagai Excel (.xlsx).');
        }
        $nama = $reader->listWorksheetNames($path);
        $rekap = in_array(self::SHEET, $nama, true);
        $sheet = $rekap ? self::SHEET : $nama[0];

        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly($sheet);
        $reader->setReadFilter(new class(self::KOLOM_TERAKHIR) implements IReadFilter
        {
            public function __construct(private int $maks) {}

            public function readCell($columnAddress, $row, $worksheetName = ''): bool
            {
                return Coordinate::columnIndexFromString($columnAddress) <= $this->maks;
            }
        });

        return [$reader->load($path)->getSheetByName($sheet), $rekap];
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
                        ." seharusnya \"{$harus}\". Data tidak diubah.");
                }
            }

            return $n;
        }

        throw new RuntimeException('Baris judul kolom tidak ditemukan. Data tidak diubah.');
    }

    private function judul(Worksheet $sheet, int $kolom, int $n): string
    {
        return Str::upper(Str::squish((string) $this->nilai($sheet, $kolom, $n)));
    }

    private function baris(Worksheet $sheet, int $n, string $nama, string $jabatan, array &$peringatan): array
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
            'jabatan_nama' => $jabatan,
            'jenis_instansi' => $this->teks($sheet, 6, $n),
            'pokja' => $this->teks($sheet, 7, $n),
            'wilayah_kerja' => $this->teks($sheet, 50, $n),
            'status_rekom' => $this->teks($sheet, 8, $n),
            'jenis_rekom' => $this->teks($sheet, 15, $n),
            'nomor_rekom' => $nomorRekom,
            'tanggal_rekom' => $tanggalRekom,
            'tahun_rekom' => RekomJf::tahun($tanggalRekom),
            'nomor_pengembalian' => $this->teks($sheet, 13, $n),
            'tanggal_pengembalian' => $this->tanggal($sheet, 14, $n),
            'status_menpan' => $this->teks($sheet, 48, $n),
            'nomor_menpan' => $nomorMenpan,
            'tanggal_menpan' => $tanggalMenpan,
            'tahun_menpan' => RekomJf::tahun($tanggalMenpan),
            'penandatangan' => $this->teks($sheet, 45, $n),
            ...$kolom,
            'sesuai_bezetting' => in_array($sesuai, ['Ya', 'Tidak'], true) ? $sesuai : null,
            'catatan' => $catatan ? implode("\n", $catatan) : null,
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
}
