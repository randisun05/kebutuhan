# Uji prototipe end-to-end integrasi SIMONKEB (KEB) ↔ Dashboard (DSB)

Untuk lingkungan pengembangan lokal. Server dinyalakan oleh sesi induk: DSB `http://127.0.0.1:8001`, KEB `http://127.0.0.1:8002`.

## Akun login

Akun admin dev dibuat oleh `database/seeders/DatabaseSeeder.php` (`admin@simonkeb.test`, sandi demo tertulis di komentar seeder itu).
Menu Integrasi hanya untuk peran admin (gate `kelola-integrasi`). Akun lain di seeder yang sama: verifikator BKN, pembina, operator instansi.

## Perintah agar data mengalir (urut, dari folder proyek)

| # | Perintah | Hasil |
|---|---|---|
| 1 | `php artisan integrasi:sinkron-referensi --usulkan=KEB` | Salin referensi baku DSB dan usulkan alias lokal baru |
| 2 | `php artisan referensi:tautkan` | Isi kode baku master lokal (target: semua 100%) |
| 3 | `php artisan integrasi:kirim` | Kirim outbox `rekomendasi-jf` dan `kebutuhan-jf` (dan `referensi-usulan`) ke DSB |
| 4 | `php artisan integrasi:tarik-rekap` | Salin rekap ukom dan pembinaan per instansi dari DSB |
| 5 | `php artisan integrasi:rekonsiliasi` | Bandingkan kiriman dengan catatan DSB (harus "cocok") |
| 6 | `php artisan jf:tarik-dashboard --uji` | Uji baca bezetting JF dari DSB tanpa menulis data (sumber `bezetting_dashboard` boleh tetap nonaktif) |

Kiriman ulang semua data (backfill): tombol "Kirim sekarang" + backfill di menu Integrasi → Dataset, atau kosongkan kursor lalu jalankan langkah 3.

`queue:work` (QUEUE_CONNECTION=database) **hanya** dibutuhkan untuk tombol "Kirim ulang" per baris outbox di menu Integrasi
(tombol itu mengantrekan job `KirimKePusbin`). Alur di atas tidak butuh queue worker. Di produksi, semua langkah dijadwalkan
lewat `schedule:run` (lihat `routes/console.php`).

## Halaman yang memperlihatkan hasil integrasi (KEB, port 8002)

| URL | Isi |
|---|---|
| `/integrasi` | Koneksi DSB, dataset kirim + jumlah outbox per status, outbox, referensi tersalin, tautan kode baku, log panggilan, jam tarik bezetting, saklar sinkron JF lama |
| `/perbandingan-jf` | Perbandingan rekomendasi vs eksisting, dengan konteks rekap ukom/pembinaan dari Dashboard |
| `/perbandingan-jf/{id}` | Rincian satu rekomendasi (konteks Dashboard per instansi) |
| `/rekomendasi-jf` | Data Rekomendasi JF yang dikirim sebagai dataset `rekomendasi-jf` dan `kebutuhan-jf` |

Penanda umur salinan bezetting baru muncul bila sumber `bezetting_dashboard` aktif (KEB-05, saat ini DITUNDA).
