<?php

use App\Models\ApiConnection;
use App\Models\IntegrasiDataset;
use Illuminate\Contracts\Console\Kernel;

/** Isi koneksi ke Dashboard (token dibaca dari stdin) dan aktifkan pengiriman. Data TIRUAN: nama, NIP, dan instansi karangan. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || getenv('DATA_CONTOH') !== '1') {
    fwrite(STDERR, "Ditolak: hanya untuk APP_ENV=local dengan DATA_CONTOH=1.\n");
    exit(1);
}

$token = trim((string) stream_get_contents(STDIN));
if ($token === '') {
    fwrite(STDERR, "Token kosong.\n");
    exit(1);
}
ApiConnection::updateOrCreate(['key' => 'pusbin'], ['base_url' => 'http://dashboard', 'token' => $token, 'timeout' => 15, 'is_active' => true]);
IntegrasiDataset::query()->update(['aktif' => true]);
echo "Koneksi ke Dashboard diisi.\n";
