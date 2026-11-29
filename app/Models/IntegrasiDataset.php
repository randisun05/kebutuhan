<?php

namespace App\Models;

use App\Services\Pusbin\SumberDataset;
use Illuminate\Database\Eloquent\Model;

/** Dataset yang dikirim aplikasi ini ke DSB: saklar, jadwal, ukuran batch, kursor. */
class IntegrasiDataset extends Model
{
    protected $table = 'integrasi_dataset';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean', 'terakhir_berhasil_pada' => 'datetime'];

    public function sumber(): SumberDataset
    {
        $kelas = $this->kelas_sumber;
        if (! class_exists($kelas) || ! is_subclass_of($kelas, SumberDataset::class)) {
            throw new \RuntimeException("Kelas sumber {$kelas} tidak ada atau bukan SumberDataset.");
        }

        return app($kelas);
    }
}
