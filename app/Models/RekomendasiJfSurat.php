<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekomendasiJfSurat extends Model
{
    protected $table = 'rekomendasi_jf_surat';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'date'];

    /** Perubahan surat menyentuh updated_at rekomendasinya, sehingga ikut terkirim ke Dashboard (dataset rekomendasi-jf). */
    protected $touches = ['rekomendasi'];

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(RekomendasiJf::class, 'rekomendasi_jf_id');
    }
}
