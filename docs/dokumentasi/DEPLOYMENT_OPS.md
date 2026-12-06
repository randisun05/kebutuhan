# Deployment dan Operasi SIMONKEB

Melengkapi `docs/DEPLOY.md` (panduan administrator server yang sudah ada; tidak ditimpa). Dokumen ini menambah alur deploy, daftar jadwal terkini, variabel lingkungan (**hanya nama dan fungsi, tanpa nilai**), pemantauan, dan pemulihan. Penanda: **[FAKTA]**, **[ASUMSI]**, **[PERLU DILENGKAPI TIM]**.

> Catatan konsistensi: bagian "Jadwal bawaan" di `docs/DEPLOY.md` §4 hanya menyebut empat jadwal; jadwal sebenarnya ada di `routes/console.php` dan dirinci di §4 dokumen ini. **[PERLU DILENGKAPI TIM]** perbarui `DEPLOY.md` bila diinginkan.

## 1. Persyaratan

**[FAKTA]** (`docs/DEPLOY.md`, `composer.json`): PHP 8.3 (mbstring, xml, curl, zip, gd, pdo_mysql), Composer, Node.js 20+ (hanya untuk membangun frontend), MySQL 8 / MariaDB 10.6+ di produksi (SQLite hanya pengembangan), web server dengan document root `public/`, cron, dan Supervisor atau systemd untuk antrean. Pustaka utama: Laravel 12, Inertia 2, Fortify, maatwebsite/excel, dompdf, spatie/activitylog.

**[PERLU DILENGKAPI TIM]**: sistem operasi/hosting produksi, nama host, sertifikat TLS, pengelola rahasia, alamat DSB produksi, daftar IP server yang di-whitelist di BKN.

## 2. Alur deploy

<!-- GAMBAR: deploy -->
```text
 pengembang (branch integrasi)          lokal: pint + phpunit (221 tes) + npm run build (public/build di-commit)
        | git push (HANYA atas perintah pengguna)
        v
   repositori Git  --->  [PERLU DILENGKAPI TIM] CI/CD (tidak ada berkas pipeline di repo)
        |
        v  di server:
   php artisan down
   git pull
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache && route:cache && view:cache
   php artisan queue:restart
   php artisan up
        |
        v
   cek: GET /health => status ok ; cek log storage/logs ; cek menu Integrasi => Status
```

**[FAKTA]** Urutan perintah di atas sama dengan `docs/DEPLOY.md` §7. Pemasangan pertama: `docs/DEPLOY.md` §2, termasuk `php artisan db:seed --class=BknStarterSeeder --force` (aman di produksi). **Jangan** menjalankan `php artisan db:seed` (data demo, akun berkata sandi lemah) di produksi.

## 3. Variabel lingkungan (nama dan fungsi saja)

Sumber: `.env.example` dan `config/*.php`. Nilai nyata disimpan di `.env` di luar repo dan tidak dibagikan. **Pengaturan koneksi Dashboard (alamat dasar, token, timeout, saklar) tidak ada di `.env`**, melainkan di tabel `api_connections` lewat menu Integrasi.

| Kelompok | Variabel | Fungsi |
| --- | --- | --- |
| Aplikasi | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS` | Identitas, mode, kunci enkripsi (juga mengenkripsi token koneksi), pemeliharaan. Produksi: `APP_ENV=production`, `APP_DEBUG=false`. |
| Log | `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`, `LOG_DAILY_DAYS`, `LOG_DEPRECATIONS_CHANNEL` | Saluran dan tingkat log, retensi harian (bawaan 14 hari). |
| Basis data | `DB_CONNECTION` dan `DB_*` (host, port, nama, pengguna, sandi) | Koneksi MySQL/MariaDB (SQLite untuk pengembangan). |
| Sesi/cache/antrean | `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`, `CACHE_STORE`, `QUEUE_CONNECTION`, `BROADCAST_CONNECTION`, `FILESYSTEM_DISK`, `REDIS_*`, `MEMCACHED_HOST` | Penyimpanan sesi, cache, antrean (produksi: antrean `database`). `SESSION_SECURE_COOKIE=true` dianjurkan di HTTPS. |
| Surel | `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `NOTIFIKASI_EMAIL` | Pengiriman notifikasi surel (saklar `NOTIFIKASI_EMAIL`). |
| Penyimpanan awan (opsional) | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT` | Hanya bila disk S3 dipakai. **[PERLU DILENGKAPI TIM]** apakah dipakai. |
| Akses | `LOGIN_MANUAL`, `WAJIB_2FA_PERAN` | Login email-sandi dan peran yang wajib 2FA. |
| SIASN | `SIASN_ENABLED`, `SIASN_MODE`, `SIASN_BASE_URL`, `SIASN_APIM_URL`, `SIASN_APIM_USERNAME`, `SIASN_APIM_PASSWORD`, `SIASN_SSO_URL`, `SIASN_SSO_CLIENT_ID`, `SIASN_SSO_USERNAME`, `SIASN_SSO_PASSWORD`, `SIASN_SSO_ACCESS_TOKEN`, `SIASN_SYNC_TERJADWAL`, `SIASN_REQUEST_TIMEOUT`, `SIASN_VERIFY_SSL`, `SIASN_ENDPOINT_*` | Kredensial dan mode API SIASN; sinkron terjadwal. |
| SSO SIASN (OIDC) | `SIASN_SSO_LOGIN`, `SIASN_OIDC_URL`, `SIASN_OIDC_CLIENT_ID`, `SIASN_OIDC_CLIENT_SECRET`, `SIASN_OIDC_REDIRECT`, `SIASN_OIDC_SCOPES`, `SIASN_OIDC_NIP_CLAIM`, `SIASN_OIDC_SKIP_2FA` | Login SSO. |
| JF lama (akan dihentikan) | `JFPEMBINA_ENABLED`, `JFPEMBINA_BASE_URL`, `JFPEMBINA_CLIENT_ID`, `JFPEMBINA_CLIENT_SECRET`, `JFPEMBINA_AUTH_TOKEN`, `JFPEMBINA_CONCURRENCY`, `JFPEMBINA_SYNC_TERJADWAL`, `UJIKOM_DB_HOST`, `UJIKOM_DB_PORT`, `UJIKOM_DB_DATABASE`, `UJIKOM_DB_USERNAME`, `UJIKOM_DB_PASSWORD`, `STARTER_IMPOR_UJIKOM` | Jalur JF lama (API pembina, koneksi basis data ujikom). Bawaan nonaktif; sasaran penghentian KEB-05. |
| AI | `GEMINI_ENABLED`, `GEMINI_API_KEY_1`..`GEMINI_API_KEY_5` (atau `GEMINI_API_KEYS`), `GEMINI_MODEL`, `GEMINI_BASE_URL`, `GEMINI_TIMEOUT`, `GEMINI_JEDA_RATE_LIMIT`, `GEMINI_JEDA_KEY_DITOLAK` | Asisten AI. |
| Ambang peringatan | `PERINGATAN_STAGNAN_BULAN`, `PERINGATAN_DATA_USANG_BULAN`, `PERINGATAN_GEMUK_PERSEN`, `PERINGATAN_KEKURANGAN_KRITIS_PERSEN`, `PERINGATAN_USULAN_TERTAHAN_HARI`, `PERINGATAN_USULAN_DIKEMBALIKAN_HARI`, `PERINGATAN_FORMASI_BULAN`, `PERINGATAN_PETA_SIASN_PEGAWAI`, `PERINGATAN_KUALITAS_DATA_PERSEN`, `PERINGATAN_ABK_UMUR_TAHUN`, `PERINGATAN_PENSIUN_BULAN` | Ambang aturan Peringatan dini. |
| Modul rekomendasi/perbandingan | `PERBANDINGAN_AMBANG_BEDA`, `WAWASAN_AMBANG_SASARAN`, `WAWASAN_AMBANG_TERSUMBAT`, `WAWASAN_AMBANG_PEMOTONGAN` | Ambang tampilan perbandingan dan wawasan. |
| Data awal | `STARTER_IMPOR_REKAP`, `REKAP_JFMASN_PATH` | Impor angka dari Excel rekap saat `BknStarterSeeder`. |
| Frontend | `VITE_APP_NAME` | Nama aplikasi di bundel. |

## 4. Jadwal (scheduler)

**[FAKTA]** Satu entri cron menjalankan scheduler: `* * * * * cd <direktori-aplikasi> && php artisan schedule:run`. Daftar dari `routes/console.php` (jam waktu server aplikasi; zona waktu: **[PERLU DILENGKAPI TIM]**):

| Jam | Perintah | Syarat | Fungsi |
| --- | --- | --- | --- |
| Tiap menit | detak scheduler (cache `scheduler:detak`) | - | Dibaca `/health`. |
| Tiap menit | `integrasi:kirim` | - | Kirim outbox yang jatuh tempo ke Dashboard. |
| 01.00 | `siasn:sync pegawai` | `SIASN_ENABLED` dan `SIASN_SYNC_TERJADWAL` | Sinkron pegawai umum dari SIASN. |
| 01.30 (Minggu) | `jf:sync` | `JFPEMBINA_ENABLED`, `JFPEMBINA_SYNC_TERJADWAL`, saklar "Sinkron JF lama" | Jalur JF lama (akan dihentikan). |
| 02.00 | `integrasi:sinkron-referensi --usulkan=KEB` | - | Salin referensi baku dan usulkan alias. |
| 02.30 (dapat diubah di menu Integrasi) | `jf:tarik-dashboard` | koneksi Dashboard aktif dan sumber ber-adapter dashboard aktif | Bezetting fakta berversi. |
| 03.15 | `integrasi:pangkas-log` | - | Pangkas log panggilan lama. |
| 03.45 | `integrasi:tarik-rekap` | koneksi Dashboard aktif | Rekap ukom dan pembinaan. |
| 03.50 | `integrasi:tarik-rekap bezetting` | koneksi aktif | Salinan agregat bezetting. |
| 03.55 | `integrasi:tarik-rekap pensiun` | koneksi aktif | Salinan agregat pensiun. |
| 04.00 | `referensi:tautkan` | - | Tautkan referensi lokal ke kode baku. |
| 05.00 | `integrasi:rekonsiliasi` | - | Cocokkan status kiriman dengan Dashboard. |
| 06.00 | `peringatan:deteksi` | - | Deteksi peringatan dini (13 aturan). |
| 23.30 | `kebutuhan:snapshot` | - | Rekam jejak bulanan. |

Semua perintah memakai `withoutOverlapping()`. Penarikan manual: `php artisan integrasi:tarik-rekap [ukom|pembinaan|bezetting|pensiun]`, `php artisan jf:tarik-dashboard --uji` (uji tanpa menulis).

**Worker antrean** (Supervisor/systemd): `php artisan queue:work --sleep=3 --tries=1 --max-time=3600`; setelah deploy `php artisan queue:restart`. Contoh konfigurasi Supervisor ada di `docs/DEPLOY.md` §4.

## 5. Migrasi dan data awal

- `php artisan migrate --force` (34 migrasi; jangan mengubah migrasi lama; aturan di `.clauderules`).
- Cadangkan basis data **sebelum** migrasi di lingkungan yang berisi data.
- Data awal produksi: `BknStarterSeeder` (idempoten, tanpa akun). Akun admin pertama dibuat lewat prosedur akun sendiri.
- Perintah pemuatan data referensi/instansi (butuh koneksi Dashboard aktif): `php artisan referensi:impor-instansi` (opsi `--arsip=KODE` untuk menonaktifkan instansi contoh), `php artisan referensi:isi-id-instansi`.
- Batas unggah impor Excel: `upload_max_filesize=32M`, `post_max_size=40M`, `memory_limit=512M` (rincian di `docs/DEPLOY.md` §3).

## 6. Pemantauan dan log

- **Kesehatan:** `GET /health` (tanpa login). Peringatkan bila `status` bukan `ok`; 503 bila basis data mati; `perlu_perhatian` bila scheduler `terlambat`/`belum_berjalan` atau ada job gagal.
- **Status integrasi:** menu Integrasi, halaman Status (lampu dan "Perlu tindakan"); tab Lanjutan: koneksi, outbox, log panggilan, referensi. Kartu bezetting menandai salinan berumur 2 hari atau lebih.
- **Log aplikasi:** `storage/logs/` (retensi sesuai `LOG_DAILY_DAYS`). Job gagal: `php artisan queue:failed`.
- **Log panggilan Dashboard:** tabel `api_request_logs` (metode, path tetap, status, durasi); dipangkas `integrasi:pangkas-log`. Tidak memuat NIP/nama/isi.
- **Audit:** menu Audit (admin): perubahan data dan akses baca-tembus data pribadi (`log_name=akses-data`, tanpa isi).
- **AI:** `php artisan ai:status` (kondisi kunci).
- **[PERLU DILENGKAPI TIM]**: alat pemantauan eksternal (uptime, APM), penerima peringatan, SLA.

## 7. Pencadangan dan pemulihan

**[FAKTA]** (`docs/DEPLOY.md` §6): dump basis data harian (`mysqldump --single-transaction`), simpan minimal 14 hari terpisah, uji pemulihan berkala; cadangkan `storage/app` (surat pengantar, berkas SK). Data paling berharga: ABK final, usulan dan penetapan, riwayat pegawai, histori bulanan, log audit.

Data yang boleh dibangun ulang dari Dashboard (tidak perlu dicadangkan khusus): `bezetting_dashboard`, `pensiun_dashboard`, `rekap_ukom`, `rekap_pembinaan`, salinan referensi (jalankan perintah tarik terkait).

**[PERLU DILENGKAPI TIM]**: RTO/RPO, lokasi cadangan, prosedur pemulihan teruji.

## 8. Keamanan operasional

- `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`, `LOGIN_MANUAL=false` bila SSO siap, 2FA admin, tulis hanya pada `storage/` dan `bootstrap/cache/`.
- Token Dashboard hanya di tabel `api_connections` (terenkripsi dengan `APP_KEY`; **kehilangan atau penggantian `APP_KEY` membuat token tak terbaca**, simpan cadangan kunci dengan aman).
- Pencabutan akses: admin DSB mencabut scope atau token klien KEB; di KEB nonaktifkan koneksi di menu Integrasi.
- Whitelist IP server di BKN untuk SIASN; whitelist IP klien KEB di DSB bila diterapkan.

## 9. Diagram pendukung

Diagram topologi, alur data, autentikasi/integrasi, deploy, dan ERD ada di `ARCHITECTURE.md` (versi teks) dan `gambar/*.png` (versi gambar, dipakai di DOCX).
