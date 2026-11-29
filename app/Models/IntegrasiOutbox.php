<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu kiriman (≤500 item) ke DSB. Status: menunggu | terkirim | sebagian | gagal (diulang terjadwal) | ditolak (permanen). */
class IntegrasiOutbox extends Model
{
    protected $table = 'integrasi_outbox';

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'jadwal_berikut' => 'datetime', 'terkirim_pada' => 'datetime'];

    public const STATUS_TERBUKA = ['menunggu', 'gagal'];
}
