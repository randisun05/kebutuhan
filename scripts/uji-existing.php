<?php

/**
 * Pengganti tarikan Dashboard pada uji coba (docs/pengujian/uji-coba/SKENARIO.md). Data TIRUAN, hanya APP_ENV=local.
 * Pemakaian: php scripts/uji-existing.php referensi|awal|mutasi|seleksi|tutorial|tutorial-akhir
 */

use Database\Seeders\ExistingUjiCoba;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $tahap = $argv[1] ?? '';
    echo ($tahap === 'referensi' ? ExistingUjiCoba::referensi() : ExistingUjiCoba::tarik($tahap)).PHP_EOL;
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
