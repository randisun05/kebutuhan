<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Pengaturan sistem yang diatur dari konsol (bukan .env). Sama dengan tabel `pengaturan` DSB. Paket Integrasi v2 + log audit KEB. */
class Pengaturan extends Model
{
    use LogsActivity;

    protected $table = 'pengaturan';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['kunci', 'nilai'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('integrasi');
    }

    public static function nilai(string $kunci, mixed $bawaan = null): mixed
    {
        $p = static::where('kunci', $kunci)->first();
        if (! $p || $p->nilai === null) {
            return $bawaan;
        }

        return match ($p->tipe) {
            'angka' => is_numeric($p->nilai) ? $p->nilai + 0 : $bawaan,
            'boolean' => filter_var($p->nilai, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($p->nilai, true) ?? $bawaan,
            default => $p->nilai,
        };
    }

    public static function simpan(string $kunci, mixed $nilai, string $tipe = 'teks', ?int $oleh = null, ?string $keterangan = null): self
    {
        $teks = match ($tipe) {
            'json' => json_encode($nilai),
            'boolean' => $nilai ? '1' : '0',
            default => $nilai === null ? null : (string) $nilai,
        };

        return static::updateOrCreate(['kunci' => $kunci], array_filter([
            'nilai' => $teks, 'tipe' => $tipe, 'diubah_oleh' => $oleh, 'keterangan' => $keterangan,
        ], fn ($v) => $v !== null) + ['nilai' => $teks]);
    }
}
