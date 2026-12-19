<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu kiriman (≤500 item) ke DSB. Status: menunggu | terkirim | sebagian | gagal (diulang terjadwal) | ditolak (permanen).
 * Penanda "ditandai selesai" (diselesaikan_pada/oleh, catatan_selesai; paket 2.2.0) TIDAK mengubah status: hanya menutup peringatan.
 */
class IntegrasiOutbox extends Model
{
    protected $table = 'integrasi_outbox';

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'jadwal_berikut' => 'datetime', 'terkirim_pada' => 'datetime', 'diselesaikan_pada' => 'datetime'];

    public const STATUS_TERBUKA = ['menunggu', 'gagal'];

    /** Status yang boleh ditandai selesai. */
    public const STATUS_BOLEH_SELESAI = ['sebagian', 'gagal'];

    public function ditandaiSelesai(): bool
    {
        return $this->diselesaikan_pada !== null;
    }
}
