<?php

use App\Models\InstansiAlias;
use App\Models\JfJabatanPokok;
use App\Models\JfJenjang;
use App\Models\RekomendasiJf;
use App\Models\SumberData;
use App\Models\User;
use App\Services\KebutuhanFaktaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

/** Data contoh SIMONKEB: data demo bawaan (seeder) dan rekomendasi JF untuk 3 instansi. Data TIRUAN: nama, NIP, dan instansi karangan. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || getenv('DATA_CONTOH') !== '1') {
    fwrite(STDERR, "Ditolak: hanya untuk APP_ENV=local dengan DATA_CONTOH=1.\n");
    exit(1);
}

if (User::exists()) {
    exit("Data contoh sudah ada.\n");
}
Artisan::call('db:seed', ['--force' => true]);
SumberData::where('adapter', 'dashboard')->update(['is_active' => true]);
foreach (['A5EB03E23B07F6A0E040640A040252AD' => ['Badan Kepegawaian Negara', [16, 12, 9]], 'INSB0000000000000000000000000001' => ['Pemerintah Kota Madani', [10, 9, 4]],
    'INSC0000000000000000000000000002' => ['Pemerintah Kabupaten Sejahtera', [9, 5, 2]]] as $kode => [$nama, $angka]) {
    $alias = InstansiAlias::firstOrCreate(['nama_normal' => InstansiAlias::normalisasi($nama)], ['nama' => $nama]);
    $alias->update(['instansi_siasn_id' => $kode]);
    $r = RekomendasiJf::create(['alias_id' => $alias->id, 'jabatan_pokok_id' => JfJabatanPokok::where('kode', 'analis')->value('id'), 'status_rekom' => 'Sudah direkomendasikan', 'jenis_rekom' => 'Baru']);
    foreach (['pertama', 'muda', 'madya'] as $i => $jenjang) {
        app(KebutuhanFaktaService::class)->simpan($r, SumberData::where('kode', 'rekom_bkn')->value('id'), JfJenjang::where('kode', $jenjang)->value('id'), $angka[$i], null, '2026-11-01');
    }
}
echo 'SIMONKEB: '.RekomendasiJf::count()." rekomendasi JF.\n";
