<?php

namespace App\Services\Pusbin;

/** Hasil kiriman (semua potongan digabung). HTTP 200 tidak berarti semua item diterima: periksa $ditolak. */
class HasilKirim
{
    public int $kiriman = 0;

    public int $diterima = 0;

    public int $ditolak = 0;

    /** @var array<int, array{item:int, field:string, message:string}> nomor item global (mulai 1) */
    public array $galat = [];

    public function bersih(): bool
    {
        return $this->ditolak === 0;
    }
}
