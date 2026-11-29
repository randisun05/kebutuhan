<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan butir referensi baku dari DSB. Tidak pernah dihapus (DSB menonaktifkan, tidak menghapus). */
class ReferensiItem extends Model
{
    protected $table = 'referensi_item';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean', 'atribut' => 'array', 'diperbarui_pusat_pada' => 'datetime'];

    public function jenis()
    {
        return $this->belongsTo(ReferensiJenis::class, 'jenis_id');
    }
}
