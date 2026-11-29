<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan alias yang disetujui DSB (teks_normal → kode). */
class ReferensiAlias extends Model
{
    protected $table = 'referensi_alias';

    protected $guarded = [];
}
