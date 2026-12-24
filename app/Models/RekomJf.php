<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Data historis bezetting, rekomendasi BKN, dan penetapan MenPAN untuk JF MASN (impor Excel, baca-saja). */
class RekomJf extends Model
{
    protected $table = 'rekom_jf';

    protected $guarded = [];

    public const JENJANG = [1 => 'Pertama / Terampil', 2 => 'Muda / Mahir', 3 => 'Madya / Penyelia', 4 => 'Utama'];

    public const JENIS_INSTANSI = [
        'KO' => 'Kementerian Koordinator', 'KEMENT' => 'Kementerian', 'LPNK' => 'LPNK', 'LNS' => 'Lembaga Nonstruktural',
        'LN' => 'Lembaga Negara', 'PROV' => 'Provinsi', 'KAB' => 'Kabupaten', 'KOT' => 'Kota',
    ];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }
}
