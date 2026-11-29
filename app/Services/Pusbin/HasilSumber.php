<?php

namespace App\Services\Pusbin;

/** Hasil SumberDataset::ambilPerubahan(): item untuk dikirim dan kursor berikutnya. */
class HasilSumber
{
    /** @param  array<int, array<string, mixed>>  $items */
    public function __construct(public array $items, public ?string $kursor) {}
}
