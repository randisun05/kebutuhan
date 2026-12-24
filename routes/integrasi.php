<?php

use App\Http\Controllers\IntegrasiController;
use Illuminate\Support\Facades\Route;

/*
| Konsol Integrasi DSB (paket v2). Muat dari routes/web.php:  require __DIR__.'/integrasi.php';
| Akses: pengguna login yang lolos gate `kelola-integrasi` (definisikan di AppServiceProvider, lihat README).
| Tambahkan middleware audit aplikasi Anda bila ada.
*/
Route::middleware(['web', 'auth', 'can:kelola-integrasi'])->prefix('integrasi')->name('integrasi.')->group(function () {
    // KEB: '/' = Status Integrasi (bahasa biasa); halaman teknis paket dipindah ke /integrasi/lanjutan
    Route::get('/', [IntegrasiController::class, 'status'])->name('index');
    Route::post('sambungkan', [IntegrasiController::class, 'sambungkan'])->middleware('throttle:60,1')->name('sambungkan');   // KEB: tombol di halaman status
    Route::get('lanjutan', [IntegrasiController::class, 'index'])->name('lanjutan');
    Route::put('koneksi', [IntegrasiController::class, 'simpanKoneksi'])->name('koneksi');
    Route::post('koneksi/uji', [IntegrasiController::class, 'uji'])->name('uji');
    Route::post('dataset', [IntegrasiController::class, 'tambahDataset'])->name('dataset.store');
    Route::put('dataset/{dataset}', [IntegrasiController::class, 'ubahDataset'])->name('dataset.update');
    Route::post('dataset/{dataset}/kirim', [IntegrasiController::class, 'kirimSekarang'])->name('dataset.kirim');
    Route::post('outbox/{outbox}/ulang', [IntegrasiController::class, 'kirimUlang'])->name('outbox.ulang');
    Route::post('outbox/{outbox}/selesai', [IntegrasiController::class, 'tandaiSelesai'])->name('outbox.selesai');
    Route::post('referensi/sinkron', [IntegrasiController::class, 'sinkronReferensi'])->name('referensi.sinkron');
    Route::post('referensi/usulkan', [IntegrasiController::class, 'usulkan'])->name('referensi.usulkan');
    Route::put('pengaturan', [IntegrasiController::class, 'simpanPengaturan'])->name('pengaturan');
});
