<?php

use App\Services\Pusbin\Sambungan;
use Illuminate\Contracts\Console\Kernel;

/** Sama dengan tombol Sambungkan di layar: token dibaca dari stdin, lalu semua langkah dijalankan berurutan. Data TIRUAN: nama, NIP, dan instansi karangan. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || getenv('DATA_CONTOH') !== '1') {
    fwrite(STDERR, "Ditolak: hanya untuk APP_ENV=local dengan DATA_CONTOH=1.\n");
    exit(1);
}

$token = trim((string) stream_get_contents(STDIN));
$sambungan = app(Sambungan::class);
foreach ($sambungan->rencana() as $l) {
    $h = $sambungan->jalankan($l['kode'], ['base_url' => 'http://dashboard', 'token' => $token]);
    echo str_pad("[{$h['status']}]", 12)."{$l['nama']}: {$h['pesan']}\n";
    if ($h['status'] === 'gagal') {
        exit(1);
    }
}
