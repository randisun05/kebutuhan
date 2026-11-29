<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan jenis referensi baku dari DSB (jangan diubah manual; diisi integrasi:sinkron-referensi). */
class ReferensiJenis extends Model
{
    protected $table = 'referensi_jenis';

    protected $guarded = [];

    protected $casts = ['disinkron_pada' => 'datetime', 'versi_data' => 'integer'];

    public function items()
    {
        return $this->hasMany(ReferensiItem::class, 'jenis_id');
    }

    public static function kode(string $kode): ?self
    {
        return static::where('kode', $kode)->first();
    }
}
