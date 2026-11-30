<?php

namespace App\Services\Pusbin;

/** Gagal sementara: aman diulang nanti (jaringan, 5xx, 429, 401/403 token/izin yang mungkin sedang diganti). */
class PusbinTidakTersedia extends \RuntimeException
{
    public function __construct(string $pesan, public ?int $tungguDetik = null, ?\Throwable $sebab = null)
    {
        parent::__construct($pesan, 0, $sebab);
    }
}
