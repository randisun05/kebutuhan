# Changelog Paket Klien DSB (docs/klien-laravel)

Penomoran semver. Nomor versi terbaca program lewat `App\Services\Pusbin\Paket::VERSI`; `php artisan integrasi:cek` menampilkannya.
Entri teratas harus sama dengan `Paket::VERSI` (dijaga tes `KlienLaravelCekTest` di DSB).
Aturan naik: PATCH = perbaikan tanpa perubahan perilaku; MINOR = tambahan yang kompatibel; MAJOR = perubahan yang memaksa aplikasi menyesuaikan.
`Paket::KONTRAK` = versi `docs/openapi.yaml` DSB yang dikodekan paket; naik bersama openapi.

## [2.4.0] - 2026-12-24
### Added
- **Tombol "Sambungkan"**: `App\Services\Pusbin\Sambungan`. Admin menempel alamat dan token, lalu semua langkah berjalan berurutan: periksa
  koneksi dan izin, samakan daftar acuan, nyalakan dan kirim dataset, ambil data, cocokkan jumlah. Berhenti pada kegagalan pertama dengan satu
  pesan berisi apa yang harus dilakukan. Koneksi lama tidak tertimpa isian yang salah. Aman diulang.
- `Sambungan::keadaan()`: satu keadaan **Lancar / Perlu tindakan / Terputus** untuk halaman Status Integrasi.
- `config/sambungan.php` (tiap aplikasi mengisi sendiri: dataset, izin baca, perintah pencocokan dan penarikan) dan komponen `resources/js/Components/Sambungkan.vue`.
### Perlu disalin ke tiap aplikasi
- `app/Services/Pusbin/{Sambungan,Paket}.php`, `config/sambungan.php` (sesuaikan isinya), `resources/js/Components/Sambungkan.vue` (Vue) atau padanannya di Blade,
  `tests/Feature/SambunganTest.php`, `CHANGELOG.md`; lalu satu rute POST yang memanggil `Sambungan::jalankan()` (contoh di README). Tanpa migrasi, tanpa perubahan kontrak API.

## [2.3.0] - 2026-12-24
### Changed
- Kiriman yang gagal sementara sampai 9 kali tidak lagi berhenti: dicoba lagi **sekali sehari** (kunci sama) sampai DSB pulih, dengan catatan
  "sudah N kali gagal" dan tetap diperingatkan `integrasi:cek`. Baris lama yang sudah berhenti ikut dicoba lagi. "Tandai selesai" menghentikannya.
- Rekonsiliasi memakai `App\Services\Pusbin\Rekonsiliasi`: membandingkan 30 hari terakhir (parameter `sejak`, kontrak 1.9.0) dan hanya
  menganggap selisih bila DSB mencatat lebih sedikit daripada outbox. Kirim ulang dan pemangkasan log tidak lagi menjadi peringatan palsu.
- `integrasi:kirim` membaca jadwal dataset pada `app.schedule_timezone` bila diisi (bawaan: `app.timezone`, tidak berubah).
### Added
- `Paket::KONTRAK` 1.9.0: item penghapusan `{kunci, versi, dihapus: true}` untuk `kegiatan-pembinaan`, `peserta-pembinaan`, `konsultasi`, `survei-kepuasan` (Portal), `rekomendasi-jf` (SIMONKEB), dan `skor-kompetensi` (OLCT).
### Perlu disalin ke tiap aplikasi
- `app/Services/Pusbin/{Outbox,Paket,Rekonsiliasi}.php`, `app/Console/Commands/IntegrasiKirim.php`, `CHANGELOG.md`, `tests/Feature/IntegrasiPusbinTest.php`. Tanpa migrasi. DSB diperbarui lebih dulu.

## [2.2.1] - 2026-12-24
### Fixed
- Nilai yang kembali ke isi lama (mis. judul jadwal A, lalu B, lalu A) kini terkirim lagi. Sebelumnya kunci outbox hanya dari isi, sehingga
  kiriman ketiga dianggap sama dengan yang pertama dan DSB tetap menampilkan B. Kunci kini memuat kursor sumber; Backfill tanpa perubahan
  tetap tidak menggandakan baris. Backfill pertama setelah pembaruan ini dapat membuat baris baru satu kali (aman, DSB menyaring lewat `versi`).
### Perlu disalin ke tiap aplikasi
- `app/Services/Pusbin/Outbox.php`, `app/Services/Pusbin/Paket.php`, `CHANGELOG.md`, `tests/Feature/IntegrasiPusbinTest.php`. Tanpa migrasi.

## [2.2.0] - 2026-12-19
### Added
- **Tombol "Tandai selesai"** untuk baris outbox berstatus `sebagian` atau `gagal` (konsol Integrasi → Outbox): menutup peringatan `integrasi:cek` dengan sengaja tanpa menghapus riwayat. Wajib mengisi catatan alasan (minimal 10 huruf) dan konfirmasi. Baris TIDAK dihapus, statusnya TIDAK diubah, dan TIDAK dikirim ulang; hanya diberi penanda (`diselesaikan_pada`, `diselesaikan_oleh`, `catatan_selesai`). Baris itu tampil berlabel "selesai (catatan)", dapat disaring ("ditandai selesai"), tidak dihitung di lencana merah tab Outbox maupun badge status per dataset, dan tidak diperingatkan `integrasi:cek` (dihitung terpisah: "N ditandai selesai"). Baris `gagal` yang ditandai tidak dicoba lagi otomatis. Tombol "Kirim ulang" tetap bisa membuka kembali baris yang ditandai (penanda dibersihkan).
- `Outbox::tandaiSelesai()`, `Outbox::catatanCukup()`, aksi `IntegrasiController::tandaiSelesai`, rute `POST /integrasi/outbox/{outbox}/selesai` (gate `kelola-integrasi`).
- `integrasi:cek` memperingatkan bila migrasi baru belum disalin.
### Perlu disalin ke tiap aplikasi (jalankan `php artisan migrate` setelah menyalin)
- **Migrasi baru (wajib):** `database/migrations/2026_12_19_000100_outbox_diselesaikan.php` (menambah 3 kolom nullable ke `integrasi_outbox`; aman diulang dan aman bila kolom sudah ada).
- Diubah: `app/Models/IntegrasiOutbox.php`, `app/Services/Pusbin/Outbox.php`, `app/Services/Pusbin/Paket.php`, `app/Console/Commands/IntegrasiCek.php`, `app/Http/Controllers/IntegrasiController.php`, `routes/integrasi.php`, `resources/js/Pages/Integrasi/Index.vue` (lalu `npm run build`), `README.md`, `CHANGELOG.md`, `tests/Feature/IntegrasiCekTest.php`.
- Tidak ada perubahan kontrak API (KONTRAK tetap 1.8.0). Paket tidak punya audit sendiri: siapa dan kapan tercatat di baris itu dan di `Log::info` aplikasi.
- Catatan: `integrasi:pangkas-log` hanya memangkas `api_request_logs`, bukan outbox, jadi baris outbox (termasuk yang ditandai selesai) tersimpan sampai dihapus aplikasi sendiri.

## [2.1.2] - 2026-12-19
### Added
- `HasilKirim::$diabaikan`: membaca `ignored` dari jawaban DSB (kontrak 1.8.0). Item yang diabaikan karena versi lebih lama bukan penolakan, jadi tidak membuat baris outbox menjadi `sebagian`.
- `integrasi:cek` memisahkan `terkirim bersih` dari baris `sebagian` (jumlah baris dan item ditolak) dan memberi peringatan untuk baris `sebagian` yang lebih dari 7 hari (sebelumnya hanya yang baru dihitung sehingga baris lama tidak terlihat).
### Changed
- `Paket::KONTRAK` 1.8.0.

## [2.1.1] - 2026-12-19
### Changed
- `Paket::KONTRAK` 1.7.0: openapi DSB menambah field aditif `tanggal_otomatis` pada `GET /api/v1/ukom/jadwal` (hanya relevan bagi aplikasi yang membaca jadwal ukom, mis. POR/UJK; klien lama boleh mengabaikannya). Tidak ada perubahan perilaku paket.

## [2.1.0] - 2026-12-19
### Added
- `Paket` (versi paket, versi kontrak, `catatRekonsiliasi()`/`rekonsiliasiTerakhir()`).
- Perintah `integrasi:cek [--tanpa-ping] [--koneksi=]`: baca saja; memeriksa koneksi (ping), versi paket dan kontrak, referensi tersalin, outbox (menunggu/gagal/ditolak), rekonsiliasi terakhir. Kode keluar 1 bila ada masalah. Tanpa menampilkan token.
- Tes `tests/Feature/IntegrasiCekTest.php`.

## [2.0.0] - 2026-12-03
- Paket Integrasi v2 (outbox, referensi baku, konsol Integrasi; koneksi dari basis data, bukan `.env`). Perubahan setelahnya sebelum penomoran: T-18 (409 konflik kunci idempoten), T-19 (401/403 gagal sementara), ringkas kunci panjang, usulan lepas dari sinkron.
