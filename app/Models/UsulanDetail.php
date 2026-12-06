<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanDetail extends Model
{
    protected $fillable = [
        'usulan_id', 'unit_kerja_id', 'jabatan_id', 'kebutuhan_abk', 'sumber_kebutuhan', 'existing', 'proyeksi_pensiun',
        'formasi_belum_terisi', 'usulan_proses', 'redistribusi_masuk',
        'jumlah_usul', 'prioritas', 'jumlah_rekomendasi', 'jumlah_ditetapkan', 'jumlah_terisi', 'terisi_updated_at', 'kualifikasi_pendidikan', 'keterangan',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }
}
