<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Bezetting, rekomendasi BKN, dan penetapan MenPAN untuk JF MASN per instansi × jabatan (input manual atau impor Excel). */
class RekomJf extends Model
{
    use LogsActivity;

    protected $table = 'rekom_jf';

    protected $guarded = [];

    protected $casts = ['diimpor_at' => 'datetime', 'diubah_manual_at' => 'datetime'];

    public const JENJANG = [1 => 'Pertama / Terampil', 2 => 'Muda / Mahir', 3 => 'Madya / Penyelia', 4 => 'Utama'];

    public const BLOK = ['bezetting' => 'Bezetting', 'rekom' => 'Rekom BKN', 'penetapan' => 'Penetapan MenPAN'];

    public const JABATAN = ['Analis SDM Aparatur', 'Pranata SDM Aparatur', 'Asesor SDM Aparatur', 'Auditor Manajemen ASN'];

    /** Nilai asli rekap => label. */
    public const STATUS_REKOM = [
        'DONE' => 'Selesai', 'Belum Usul' => 'Belum Usul', 'Dikembalikan' => 'Dikembalikan', 'Tidak Memenuhi Syarat' => 'Tidak Memenuhi Syarat',
    ];

    public const JENIS_REKOM = ['Rekom baru', 'Rekom tambahan'];

    public const JENIS_INSTANSI = [
        'KO' => 'Kementerian Koordinator', 'KEMENT' => 'Kementerian', 'LPNK' => 'LPNK', 'LNS' => 'Lembaga Nonstruktural',
        'LN' => 'Lembaga Negara', 'PROV' => 'Provinsi', 'KAB' => 'Kabupaten', 'KOT' => 'Kota',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded()->logExcept(['diubah_manual_at', 'updated_at'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('rekom_jf');
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    /**
     * Lengkapi kolom turunan: total per blok, tahun surat terakhir, dan status MenPAN.
     * Total yang di sumbernya memang tanpa rincian jenjang dipertahankan.
     */
    public static function lengkapi(array $data, array $lama = []): array
    {
        $semua = $data + $lama;

        foreach (array_keys(self::BLOK) as $blok) {
            $nilai = array_filter(array_map(fn ($j) => $semua["{$blok}_{$j}"] ?? null, array_keys(self::JENJANG)), fn ($v) => $v !== null);
            $lamaTanpaRincian = ! array_filter(array_map(fn ($j) => $lama["{$blok}_{$j}"] ?? null, array_keys(self::JENJANG)), fn ($v) => $v !== null);
            $data["{$blok}_total"] = $nilai ? array_sum($nilai) : ($lamaTanpaRincian ? ($lama["{$blok}_total"] ?? null) : null);
        }

        $data['tahun_rekom'] = self::tahun($semua['tanggal_rekom'] ?? null);
        $data['tahun_menpan'] = self::tahun($semua['tanggal_menpan'] ?? null);
        $data['status_menpan'] = match (true) {
            ! empty($semua['nomor_menpan']) => 'Ditetapkan',
            ($semua['status_rekom'] ?? null) === 'DONE' => 'On Progress',
            default => 'Tidak ada rekomendasi BKN',
        };

        return $data;
    }

    /** Tahun surat terakhir dari teks tanggal (satu surat per baris). */
    public static function tahun(?string $tanggal): ?int
    {
        preg_match_all('/(?<!\d)20\d{2}(?!\d)/', (string) $tanggal, $m);

        return $m[0] ? (int) max($m[0]) : null;
    }

    /** "Pemerintah Kab. Kep. Mentawai" dan "Pemerintah Kabupaten Kepulauan Mentawai" menghasilkan kunci yang sama. */
    public static function kunciInstansi(string $nama): string
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($nama)), -1, PREG_SPLIT_NO_EMPTY);
        $singkatan = ['kab' => 'kabupaten', 'kep' => 'kepulauan', 'prov' => 'provinsi'];
        $kata = array_map(fn ($k) => $singkatan[$k] ?? $k, $kata);

        return implode(' ', array_diff($kata, ['pemerintah']));
    }

    /** Kunci pencocokan baris: instansi (dinormalkan) + jabatan. */
    public static function kunci(string $instansi, string $jabatan): string
    {
        return self::kunciInstansi($instansi).'|'.Str::lower(Str::squish($jabatan));
    }

    /** Peta nama instansi (dinormalkan) => id master. Nama yang ambigu tidak dipetakan. */
    public static function petaInstansi(): array
    {
        return Instansi::query()->get(['id', 'nama'])
            ->groupBy(fn ($i) => self::kunciInstansi($i->nama))
            ->filter(fn ($grup) => $grup->count() === 1)
            ->map(fn ($grup) => $grup->first()->id)->all();
    }
}
