<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nilai lokal aplikasi ini → butir baku. Status: terpetakan | menunggu | diusulkan (dikirim ke DSB sebagai referensi-usulan). */
class ReferensiPetaLokal extends Model
{
    protected $table = 'referensi_peta_lokal';

    protected $guarded = [];

    protected $casts = ['diusulkan_pada' => 'datetime'];

    public function jenis()
    {
        return $this->belongsTo(ReferensiJenis::class, 'jenis_id');
    }

    public function item()
    {
        return $this->belongsTo(ReferensiItem::class, 'referensi_item_id');
    }
}
