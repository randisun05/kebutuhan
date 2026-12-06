<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Padanan unit SIASN (instansi_siasn_id + unor_id) ke unit kerja KEB, dibuat manual. Perubahan tercatat di log audit. */
class PadananUnitSiasn extends Model
{
    use LogsActivity;

    protected $table = 'padanan_unit_siasn';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['instansi_siasn_id', 'unor_id', 'unit_kerja_id'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('padanan-unit');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }
}
