<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Nama instansi sebagaimana tertulis di sumber data. Beberapa alias dapat menuju satu referensi instansi BKN,
 * sehingga instansi yang berganti nama atau ditulis berbeda tidak memutus data.
 */
class InstansiAlias extends Model
{
    use LogsActivity;

    protected $table = 'instansi_alias';

    protected $guarded = [];

    /** Kode baku instansi (INSTANSI_ID tabref = referensi `instansi` Dashboard) mengikuti referensi instansi BKN yang dipetakan. */
    protected static function booted(): void
    {
        static::saving(function (self $alias) {
            if ($alias->isDirty('ref_instansi_id') || ($alias->ref_instansi_id && blank($alias->instansi_siasn_id))) {
                $alias->instansi_siasn_id = $alias->ref_instansi_id ? RefInstansiBkn::whereKey($alias->ref_instansi_id)->value('siasn_id') : null;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nama', 'ref_instansi_id', 'instansi_siasn_id', 'jenis_instansi'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('master');
    }

    public static function normalisasi(?string $nama): string
    {
        return RefInstansiBkn::normalisasiNama($nama);
    }

    public function refInstansi(): BelongsTo
    {
        return $this->belongsTo(RefInstansiBkn::class, 'ref_instansi_id');
    }

    public function rekomendasis(): HasMany
    {
        return $this->hasMany(RekomendasiJf::class, 'alias_id');
    }
}
