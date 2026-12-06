<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AliasInstansiController;
use App\Http\Controllers\AnalitikController;
use App\Http\Controllers\AnjabAbkController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\DaftarPegawaiJfController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormasiController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HistoriController;
use App\Http\Controllers\ImporProfilController;
use App\Http\Controllers\InstansiController;
use App\Http\Controllers\IntegrasiController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JfMasterController;
use App\Http\Controllers\KebutuhanSementaraController;
use App\Http\Controllers\KualitasDataController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PadananUnitController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PedomanController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PenetapanController;
use App\Http\Controllers\PerbandinganJfController;
use App\Http\Controllers\PerencanaanController;
use App\Http\Controllers\PeringatanController;
use App\Http\Controllers\ReferensiCariController;
use App\Http\Controllers\RekomendasiJfController;
use App\Http\Controllers\SiasnController;
use App\Http\Controllers\SsoSiasnController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UsulanController;
use Illuminate\Support\Facades\Route;

// Login, logout, lupa/reset password, 2FA dan konfirmasi password disediakan Laravel Fortify.

Route::redirect('/', '/dashboard');

// Pemeriksaan kesehatan untuk pemantauan produksi (tanpa login, tanpa data sensitif)
Route::get('/health', HealthController::class)->middleware('throttle:60,1')->name('health');

// Login SSO SIASN (OpenID Connect)
Route::middleware('guest')->group(function () {
    Route::get('/auth/siasn/redirect', [SsoSiasnController::class, 'redirect'])->name('sso.siasn.redirect');
    Route::get('/auth/siasn/callback', [SsoSiasnController::class, 'callback'])->middleware('throttle:20,1')->name('sso.siasn.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pedoman', PedomanController::class)->name('pedoman');
    Route::get('/panduan', [PanduanController::class, 'index'])->name('panduan.index');
    Route::get('/panduan/unduh/pdf', [PanduanController::class, 'pdf'])->name('panduan.pdf');
    Route::get('/panduan/{slug}', [PanduanController::class, 'show'])->name('panduan.show');
    Route::get('/akun', AkunController::class)->name('akun');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'readAll'])->name('notifikasi.read-all');
    Route::get('/notifikasi/{id}', [NotifikasiController::class, 'open'])->name('notifikasi.open');

    // Dashboard data, histori existing, peringatan dini, dan laporan
    Route::get('/analitik', AnalitikController::class)->name('analitik');
    Route::get('/histori', [HistoriController::class, 'index'])->name('histori.index');
    Route::get('/histori/export', [HistoriController::class, 'export'])->name('histori.export');
    Route::get('/peringatan', [PeringatanController::class, 'index'])->name('peringatan.index');
    Route::post('/peringatan/deteksi', [PeringatanController::class, 'deteksi'])->middleware('throttle:5,1')->name('peringatan.deteksi');
    Route::post('/peringatan/{peringatan}/tindak-lanjut', [PeringatanController::class, 'tindakLanjut'])->name('peringatan.tindak-lanjut');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/unduh/{format}', [LaporanController::class, 'unduh'])->name('laporan.unduh');

    // Asisten AI (Gemini, API key bergiliran); dibatasi agar kuota gratis tidak cepat habis
    Route::middleware('throttle:ai')->prefix('ai')->name('ai.')->group(function () {
        Route::post('/anjab-draft', [AiController::class, 'draftAnjab'])->name('anjab-draft');
        Route::post('/monitoring/{instansi}', [AiController::class, 'analisisMonitoring'])->name('monitoring');
        Route::post('/peringatan/{peringatan}', [AiController::class, 'saranPeringatan'])->name('peringatan');
        Route::post('/usulan/{usulan}', [AiController::class, 'justifikasiUsulan'])->name('usulan');
    });

    // Monitoring kebutuhan vs existing (real-time)
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/export', [MonitoringController::class, 'export'])->name('monitoring.export');
    Route::get('/monitoring/instansi/{instansi}', [MonitoringController::class, 'instansi'])->name('monitoring.instansi');
    Route::get('/monitoring/unit/{unit}', [MonitoringController::class, 'unit'])->name('monitoring.unit');

    // Anjab / ABK (hulu) & perencanaan
    Route::get('/anjab-export', [AnjabAbkController::class, 'export'])->name('anjab.export');
    Route::get('/anjab-template', [AnjabAbkController::class, 'template'])->name('anjab.template');
    Route::post('/anjab-import', [AnjabAbkController::class, 'import'])->name('anjab.import');
    Route::post('/anjab-duplicate', [AnjabAbkController::class, 'duplicateBulk'])->name('anjab.duplicate-bulk');
    Route::get('/anjab-rekap-unit', [AnjabAbkController::class, 'rekapUnit'])->name('anjab.rekap-unit');
    Route::post('/anjab/{anjab}/status', [AnjabAbkController::class, 'toggleStatus'])->name('anjab.status');
    Route::post('/anjab/{anjab}/duplicate', [AnjabAbkController::class, 'duplicate'])->name('anjab.duplicate');
    Route::get('/anjab/{anjab}/pdf', [AnjabAbkController::class, 'pdf'])->name('anjab.pdf');
    Route::resource('anjab', AnjabAbkController::class);

    Route::get('/proyeksi', [PerencanaanController::class, 'proyeksi'])->name('proyeksi');
    Route::get('/proyeksi/export', [PerencanaanController::class, 'exportProyeksi'])->name('proyeksi.export');
    Route::get('/redistribusi', [PerencanaanController::class, 'redistribusi'])->name('redistribusi');
    Route::get('/peta-jabatan', [UnitKerjaController::class, 'petaJabatan'])->name('peta-jabatan');

    // Usulan kebutuhan -> verifikasi BKN -> validasi KemenPANRB -> penetapan (hilir)
    Route::post('/usulan/{usulan}/tarik-abk', [UsulanController::class, 'tarikAbk'])->name('usulan.tarik-abk');
    Route::post('/usulan/{usulan}/details', [UsulanController::class, 'storeDetail'])->name('usulan.details.store');
    Route::put('/usulan/{usulan}/details', [UsulanController::class, 'updateDetails'])->name('usulan.details.update');
    Route::delete('/usulan/{usulan}/details/{detail}', [UsulanController::class, 'destroyDetail'])->name('usulan.details.destroy');
    Route::post('/usulan/{usulan}/aksi', [UsulanController::class, 'action'])->middleware('throttle:30,1')->name('usulan.action');
    Route::get('/usulan/{usulan}/berkas/{jenis}', [UsulanController::class, 'berkas'])->name('usulan.berkas');
    Route::post('/usulan/{usulan}', [UsulanController::class, 'update'])->name('usulan.update.multipart');
    Route::resource('usulan', UsulanController::class);

    Route::get('/perbandingan-jf', [PerbandinganJfController::class, 'index'])->name('perbandingan-jf.index');
    Route::get('/perbandingan-jf/{rekomendasi}', [PerbandinganJfController::class, 'show'])->whereNumber('rekomendasi')->name('perbandingan-jf.show');
    Route::get('/rekomendasi-jf', [RekomendasiJfController::class, 'index'])->name('rekomendasi-jf.index');
    Route::get('/rekomendasi-jf/wawasan', [RekomendasiJfController::class, 'wawasan'])->name('rekomendasi-jf.wawasan');
    Route::get('/rekomendasi-jf/wawasan/unduh/{panel}', [RekomendasiJfController::class, 'wawasanUnduh'])->whereIn('panel', ['sasaran', 'tersumbat', 'pendampingan', 'antrean'])->name('rekomendasi-jf.wawasan.unduh');
    Route::get('/rekomendasi-jf/{rekomendasi}', [RekomendasiJfController::class, 'show'])->whereNumber('rekomendasi')->name('rekomendasi-jf.show');

    Route::get('/penetapan', [PenetapanController::class, 'index'])->name('penetapan.index');
    Route::get('/penetapan/{penetapan}', [PenetapanController::class, 'show'])->name('penetapan.show');
    Route::get('/penetapan/{penetapan}/pdf', [PenetapanController::class, 'pdf'])->name('penetapan.pdf');
    Route::get('/formasi', [FormasiController::class, 'index'])->name('formasi.index');
    Route::put('/formasi', [FormasiController::class, 'update'])->name('formasi.update');

    // Data existing (bezetting), organisasi, dan integrasi SIASN: admin + operator instansi
    Route::middleware('role:admin,operator_instansi')->group(function () {
        Route::get('/pegawai/import', [PegawaiController::class, 'importForm'])->name('pegawai.import.form');
        Route::post('/pegawai/import', [PegawaiController::class, 'import'])->name('pegawai.import');
        Route::get('/pegawai/template', [PegawaiController::class, 'template'])->name('pegawai.template');
        Route::get('/padanan-unit', [PadananUnitController::class, 'index'])->name('padanan-unit');
        Route::put('/padanan-unit', [PadananUnitController::class, 'simpan'])->name('padanan-unit.simpan');
        Route::get('/pegawai-jf', DaftarPegawaiJfController::class)->middleware('throttle:30,1')->name('pegawai-jf');
        Route::post('/pegawai/ringkas-nip', [PegawaiController::class, 'ringkasNip'])->name('pegawai.ringkas-nip');
        Route::resource('pegawai', PegawaiController::class)->except('show');

        Route::get('/unit-kerja/template', [UnitKerjaController::class, 'template'])->name('unit-kerja.template');
        Route::post('/unit-kerja/import', [UnitKerjaController::class, 'import'])->name('unit-kerja.import');
        Route::post('/unit-kerja/{unitKerja}/toggle', [UnitKerjaController::class, 'toggle'])->name('unit-kerja.toggle');
        Route::resource('unit-kerja', UnitKerjaController::class)->except('show')->parameters(['unit-kerja' => 'unitKerja']);

        Route::post('/kebutuhan-sementara', [KebutuhanSementaraController::class, 'simpan'])->name('kebutuhan-sementara.simpan');
        Route::post('/kebutuhan-sementara/pratinjau', [KebutuhanSementaraController::class, 'pratinjau'])->name('kebutuhan-sementara.pratinjau');
        Route::post('/kebutuhan-sementara/batal/{batch}', [KebutuhanSementaraController::class, 'batal'])->name('kebutuhan-sementara.batal');
        Route::post('/kebutuhan-sementara/isi-existing', [KebutuhanSementaraController::class, 'isiDariExisting'])->name('kebutuhan-sementara.isi-existing');
        Route::post('/kebutuhan-sementara/import', [KebutuhanSementaraController::class, 'import'])->name('kebutuhan-sementara.import');
        Route::get('/kebutuhan-sementara/template', [KebutuhanSementaraController::class, 'template'])->name('kebutuhan-sementara.template');

        Route::get('/kualitas-data', [KualitasDataController::class, 'index'])->name('kualitas-data');
        Route::get('/kualitas-data/export', [KualitasDataController::class, 'export'])->name('kualitas-data.export');

        Route::get('/siasn', [SiasnController::class, 'index'])->name('siasn.index');
        Route::post('/siasn/sync', [SiasnController::class, 'sync'])->middleware('throttle:10,1')->name('siasn.sync');
        Route::post('/siasn/test', [SiasnController::class, 'test'])->name('siasn.test');
        Route::put('/siasn/peta-unor/{petaUnor}', [SiasnController::class, 'petakanUnor'])->name('siasn.peta-unor');
        Route::put('/siasn/peta-jabatan/{peta}', [SiasnController::class, 'petakanJabatan'])->name('siasn.peta-jabatan');
    });

    // Instansi pembina JF: administrator dan pengguna pembina (data dibatasi per pembina di controller)
    Route::middleware('role:admin,pembina')->group(function () {
        Route::post('/rekomendasi-jf/pratinjau', [RekomendasiJfController::class, 'pratinjau'])->name('rekomendasi-jf.pratinjau');
        Route::post('/rekomendasi-jf/impor', [RekomendasiJfController::class, 'impor'])->name('rekomendasi-jf.impor');

        Route::get('/jf-master', [JfMasterController::class, 'index'])->name('jf-master.index');
        Route::post('/jf-master/jabatan-pokok', [JfMasterController::class, 'simpanJabatan'])->name('jf-master.jabatan.store');
        Route::put('/jf-master/jabatan-pokok/{jabatanPokok}', [JfMasterController::class, 'simpanJabatan'])->name('jf-master.jabatan.update');
        Route::delete('/jf-master/jabatan-pokok/{jabatanPokok}', [JfMasterController::class, 'hapusJabatan'])->name('jf-master.jabatan.destroy');
        Route::put('/jf-master/jabatan-pokok/{jabatanPokok}/jenjang', [JfMasterController::class, 'syncJenjang'])->name('jf-master.jabatan.jenjang');
        Route::post('/jf-master/sumber', [JfMasterController::class, 'simpanSumber'])->name('jf-master.sumber.store');
        Route::put('/jf-master/sumber/{sumber}', [JfMasterController::class, 'simpanSumber'])->name('jf-master.sumber.update');
        Route::delete('/jf-master/sumber/{sumber}', [JfMasterController::class, 'hapusSumber'])->name('jf-master.sumber.destroy');

        Route::resource('impor-profil', ImporProfilController::class)->except('show')->parameters(['impor-profil' => 'profil']);
    });

    // Referensi nasional, pengguna, dan audit: admin
    Route::middleware('role:admin')->group(function () {

        // Alias instansi, jenjang bersama, dan instansi pembina: khusus administrator
        Route::get('/alias-instansi', [AliasInstansiController::class, 'index'])->name('alias-instansi.index');
        Route::post('/alias-instansi', [AliasInstansiController::class, 'simpan'])->name('alias-instansi.store');
        Route::put('/alias-instansi/{alias}', [AliasInstansiController::class, 'simpan'])->name('alias-instansi.update');
        Route::delete('/alias-instansi/{alias}', [AliasInstansiController::class, 'hapus'])->name('alias-instansi.destroy');
        Route::post('/jf-master/jenjang', [JfMasterController::class, 'simpanJenjang'])->name('jf-master.jenjang.store');
        Route::put('/jf-master/jenjang/{jenjang}', [JfMasterController::class, 'simpanJenjang'])->name('jf-master.jenjang.update');
        Route::delete('/jf-master/jenjang/{jenjang}', [JfMasterController::class, 'hapusJenjang'])->name('jf-master.jenjang.destroy');
        Route::post('/jf-master/pembina', [JfMasterController::class, 'simpanPembina'])->name('jf-master.pembina.store');
        Route::put('/jf-master/pembina/{pembina}', [JfMasterController::class, 'simpanPembina'])->name('jf-master.pembina.update');
        Route::delete('/jf-master/pembina/{pembina}', [JfMasterController::class, 'hapusPembina'])->name('jf-master.pembina.destroy');
        Route::post('/kebutuhan-sementara/persetujuan', [KebutuhanSementaraController::class, 'persetujuan'])->name('kebutuhan-sementara.persetujuan');
        Route::get('/referensi/cari', ReferensiCariController::class)->middleware('throttle:60,1')->name('referensi.cari');
        Route::resource('instansi', InstansiController::class)->except('show');
        Route::resource('jabatan', JabatanController::class)->except('show');
        Route::resource('users', UserController::class)->except('show');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

        // Integrasi ekosistem (Paket Integrasi DSB v2, routes/integrasi.php) + tambahan KEB: jam tarik bezetting dan tautan referensi
        require __DIR__.'/integrasi.php';
        Route::middleware('can:kelola-integrasi')->group(function () {
            Route::put('/integrasi/jadwal', [IntegrasiController::class, 'simpanJadwal'])->name('integrasi.jadwal');
            Route::post('/integrasi/referensi/tautkan', [IntegrasiController::class, 'tautkan'])->name('integrasi.referensi.tautkan');
        });
    });
});
