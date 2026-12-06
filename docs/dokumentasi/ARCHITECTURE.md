# Arsitektur SIMONKEB (KEB)

Dokumen ini menjelaskan arsitektur SIMONKEB (aplikasi monitoring penyusunan kebutuhan ASN, kode proyek **KEB**) sebagaimana ada di repo, branch `integrasi`. Penanda yang dipakai di seluruh paket dokumentasi:

- **[FAKTA]**: diambil dari kode, konfigurasi, atau dokumen repo (sebutkan sumbernya).
- **[ASUMSI]**: kesimpulan wajar yang belum dapat dibuktikan dari repo; perlu dikonfirmasi tim.
- **[PERLU DILENGKAPI TIM]**: informasi yang tidak ada di repo.

Dokumen terkait yang sudah ada dan tidak digantikan oleh paket ini: `INTEGRASI.md` (standar dan log integrasi ekosistem), `docs/KONTEKS-EKOSISTEM.md`, `docs/API-DASHBOARD.md`, `docs/DEPLOY.md`, `docs/panduan/` (panduan pengguna, riwayat versi di `docs/panduan/perubahan.md`), `CLAUDE.md`, dan `README.md`.

## 1. Ringkasan

**[FAKTA]** SIMONKEB adalah aplikasi web monolit **Laravel 12 (PHP 8.3)** dengan antarmuka **Inertia v2 + Vue 3** (`composer.json`, `resources/js`). Basis data produksi **MySQL 8/MariaDB 10.6+**, pengembangan memakai **SQLite** (`docs/DEPLOY.md`). Frontend hasil build (`public/build/`) ikut di-commit.

**[FAKTA]** Dalam ekosistem Dit. JF Manajemen ASN, **Dashboard (DSB, proyek `pusbin-laravel`) adalah pusat pertukaran data**. KEB tidak memanggil proyek lain langsung (UJK, POR, KBB); semua lewat DSB (`INTEGRASI.md` A3, `CLAUDE.md`).

**[FAKTA]** Tiga penyedia eksternal yang dipanggil KEB:

| Penyedia | Fungsi | Komponen KEB |
| --- | --- | --- |
| Dashboard PUSBIN (DSB) | bezetting, pensiun, rekap ukom/pembinaan, referensi baku, ringkasan NIP, daftar pegawai JF (baca-tembus), penerima kiriman rekomendasi dan kebutuhan | `app/Services/Pusbin/*`, `app/Services/Dashboard/*` |
| SIASN BKN (APIM, SSO, OIDC) | sinkron pegawai umum, login SSO | `app/Services/Siasn/*`, `SsoSiasnController` |
| Google Gemini | Asisten AI (draf anjab, analisis, saran, justifikasi) | `app/Services/Ai/*` |

**[FAKTA]** Jalur JF lama (API pembina BKN dan koneksi basis data `ujikom`, `jf:sync`, `jf:impor-ujikom`) telah dihapus dari kode (KEB-05 final). Migrasi penghapusan tabelnya menunggu aba-aba induk (lihat §8).

## 2. Topologi sistem

<!-- GAMBAR: topologi -->
```text
 PENGGUNA (browser)                      ADMIN / CRON
 admin | operator instansi | verifikator | pimpinan | pembina
        |  HTTPS                                |  schedule:run (tiap menit), queue:work
        v                                       v
+-----------------------------------------------------------------+
|  SIMONKEB (Laravel 12, PHP 8.3)        Web server -> public/    |
|                                                                 |
|  Inertia/Vue 3  <--  Controllers  -->  Services  -->  Models    |
|  (resources/js)      (app/Http)       (app/Services)  (Eloquent)|
|                          |               |    |                 |
|     Middleware: auth, role, 2FA, throttle  |    +--> Jobs/Queue   |
|                                            |         (database)  |
|  Konsol terjadwal (routes/console.php)     |                     |
+---------+------------------+---------------+---------+-----------+
          |                  |                         |
          v                  v                         v
   +-------------+   +----------------+    +---------------------------+
   | MySQL 8 /   |   | storage/app    |    |  Klien HTTP keluar        |
   | SQLite(dev) |   | (surat, SK),   |    |  ApiConnections (Bearer)  |
   | sesi, cache,|   | storage/logs   |    +----+---------+--------+---+
   | queue, data |   +----------------+         |         |        |
   +-------------+                              v         v        v
                                      +-----------+ +---------+ +---------+
                                      | Dashboard | | SIASN   | | Gemini  |
                                      | DSB /api/v1| | BKN     | | (Google)|
                                      +-----------+ +---------+ +---------+
                                        |  (hub)
                                        +--> UJK, POR, KBB (tidak dipanggil langsung oleh KEB)
```

**[FAKTA]** Sesi, cache, dan antrean memakai driver `database` di produksi (`docs/DEPLOY.md`: `QUEUE_CONNECTION=database`). Tabel sesi/cache/jobs ada di migrasi `0001_01_01_*`.

## 3. Lapisan dan tanggung jawab

| Lapisan | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Antarmuka | `resources/js/Pages`, `Components`, `Layouts` | Halaman Vue per menu; tidak ada logika bisnis kebutuhan. |
| Routing dan middleware | `routes/web.php`, `routes/integrasi.php`, `app/Http/Middleware` | Autentikasi, peran (`role:`), 2FA wajib, pembatasan pembina, batas laju (`throttle:`). |
| Controller | `app/Http/Controllers` | Validasi, otorisasi instansi (`Controller::scoped()`, `authorizeInstansi()`), memanggil service, mengembalikan Inertia. |
| Service | `app/Services` | Aturan bisnis: monitoring, peringatan, usulan, rekomendasi JF, integrasi Dashboard, AI. |
| Klien eksternal | `app/Services/Pusbin`, `Dashboard`, `Siasn`, `Ai` | Semua panggilan HTTP keluar; mencatat log panggilan tanpa isi. |
| Model dan data | `app/Models`, `database/migrations` | Eloquent, migrasi, seeder. |
| Terjadwal dan antrean | `routes/console.php`, `app/Console/Commands`, `app/Jobs` | Tarikan malam, kirim outbox, snapshot, deteksi peringatan. |

## 4. Alur data

### 4.1 Permintaan pengguna biasa

1. Browser memanggil rute `web` (sesi cookie, CSRF). Middleware `auth`, lalu `role:` bila rute dibatasi.
2. Controller memeriksa cakupan instansi: pengguna `operator_instansi` selalu dipaksa ke instansinya (`Controller::scoped()`); instansi nonaktif (`instansis.is_active=false`) disaring dari agregat.
3. Service membaca basis data lokal dan mengembalikan array ke Inertia; halaman Vue merender.
4. Perubahan data tercatat di log audit (`spatie/laravel-activitylog`, tabel `activity_log`).

### 4.2 Tarikan agregat malam dari Dashboard (tanpa data pribadi)

<!-- GAMBAR: alur-data -->
```text
 cron -> schedule:run
   |
   +-- 02:30  jf:tarik-dashboard -----> GET /api/v1/jf/bezetting --> kebutuhan_fakta (berversi, sumber bezetting_dashboard)
   +-- 03:45  integrasi:tarik-rekap --> GET /api/v1/ukom/rekap, /pembinaan/rekap --> rekap_ukom, rekap_pembinaan
   +-- 03:50  integrasi:tarik-rekap bezetting --> GET /api/v1/jf/bezetting --> bezetting_dashboard (sel disamarkan = NULL)
   +-- 03:55  integrasi:tarik-rekap pensiun   --> GET /api/v1/jf/pensiun   --> pensiun_dashboard (sel disamarkan = NULL)
   +-- 04:05  integrasi:tarik-unit            --> GET /api/v1/jf/bezetting-unit (per instansi) --> bezetting_unit_dashboard (tanpa penyamaran; ADR-0005)
   +-- 02:00  integrasi:sinkron-referensi --> GET /api/v1/referensi/* --> salinan referensi baku
   +-- tiap menit integrasi:kirim ----> POST /api/v1/ingest/{dataset} (outbox, Idempotency-Key)
   +-- 05:00  integrasi:rekonsiliasi --> GET /api/v1/ingest/{dataset}/status
 Salinan diganti utuh dalam satu transaksi; bila gagal di tengah, salinan lama dipertahankan.
```

**[FAKTA]** Jadwal dari `routes/console.php`. Jam `jf:tarik-dashboard` dapat diubah dari menu Integrasi (tabel `pengaturan`, bawaan `30 2 * * *`). Tarikan hanya berjalan bila koneksi `pusbin` aktif (`ApiConnections::aktif`).

### 4.3 Jalur baca-tembus ke Dashboard (`/pegawai-jf`)

<!-- GAMBAR: baca-tembus -->
```text
 Browser --GET /pegawai-jf?instansi_id=..--> DaftarPegawaiJfController
        (role admin | operator_instansi; throttle 30/menit)
            | 1. operator dipaksa ke instansinya; admin boleh semua
            | 2. DaftarJfService -> GET {DSB}/api/v1/jf/daftar (scope jf-detail, limit 25)
            | 3. hasil hanya di memori permintaan -> Inertia -> tabel di layar
            | 4. audit: activity('akses-data') = siapa + instansi (tanpa NIP/nama/filter)
            v
   TIDAK ada tulis ke tabel, log, atau cache. Log panggilan hanya memuat path tetap.
```

**[FAKTA]** `app/Services/Dashboard/DaftarJfService.php`, `app/Http/Controllers/DaftarPegawaiJfController.php`, tes `DaftarPegawaiJfTest`. Pencarian satu NIP untuk pengisian otomatis formulir pegawai (`RingkasNipService`, scope `jf-ringkas`, batas 10/menit dan 100/hari per pengguna) mengikuti prinsip serupa: NIP tidak ditulis ke log, nama hanya disimpan sebagai sidik sha1 di sesi.

### 4.4 Kirim ke Dashboard (outbox)

**[FAKTA]** Dataset `rekomendasi-jf` dan `kebutuhan-jf` dikirim lewat tabel `integrasi_outbox` (`app/Services/Pusbin/Outbox.php`): `POST /api/v1/ingest/{dataset}` maksimal 500 item per batch, header `Idempotency-Key`, jadwal ulang 1, 5, 15, 30, 60, 120, 240, 480 menit, maksimal 9 percobaan. Sumber bezetting yang berasal dari Dashboard tidak dikirim balik (`sumber_data.kirim_ke_dashboard`).

### 4.5 Penyedia AI

**[FAKTA]** Controller memanggil `AsistenAi::riwayat()`; hasil disimpan di `ai_riwayat` dan dipakai ulang. `GeminiClient` memanggil Google Gemini dengan rotasi kunci. Rincian di `AI_ENGINE_SPEC.md`.

### 4.4 Existing per unit dari Dashboard (ADR-0005)

**[FAKTA]** `MonitoringService` memilih sumber existing lewat pengaturan `eksisting.sumber` (`php artisan eksisting:sumber lokal|dashboard`; bawaan `lokal` sampai `pegawais` dipensiunkan). Pada `dashboard`: existing = `bezetting_unit_dashboard` x `padanan_unit_siasn` (instansi_siasn_id + unor_id) x `jabatans.siasn_jabatan_id`. Posisi pada unit yang belum dipadankan bertanda `eks_ada = 0`: status `belum_ada_data`, tidak masuk kebutuhan/existing/kurang/lebih. Aturan Peringatan dini `abk_kedaluwarsa` memakai posisi ini; aturan `data_usang`, `pensiun_mendatang`, `kualitas_data_rendah` (butuh data per orang) tidak dijalankan pada sumber `dashboard`.

## 5. Autentikasi dan otorisasi

<!-- GAMBAR: autentikasi -->
```text
 Pengguna --login--> (a) SSO SIASN (OIDC)  --NIP cocok dengan users.nip--> sesi KEB
                 \-> (b) login manual email+password (bila LOGIN_MANUAL=true; throttle 5/menit)
                          |
                          +-- 2FA lokal wajib untuk peran di WAJIB_2FA_PERAN (dilewati bila login via SSO dan opsi skip aktif)
 Sesi --> middleware role:* --> Controller::scoped()/authorizeInstansi() --> data instansi sendiri saja

 KEB --> DSB : Authorization: Bearer pusbin_<token>  (token di api_connections.token, terenkripsi)
 DSB menilai: scope baca (jf-agregat, jf-detail, jf-ringkas, referensi, ukom, pembinaan) + izin dataset (kirim)
```

**[FAKTA]** Peran (`app/Enums/Role.php`): `admin`, `verifikator_bkn`, `validator_kemenpan`, `operator_instansi`, `pimpinan`, `pembina`. Pengguna `pembina` dibatasi oleh `BatasiPembina` hanya ke modul Rekomendasi JF. Gate `kelola-integrasi` hanya untuk admin (`AppServiceProvider`).

**[FAKTA]** Konfigurasi koneksi Dashboard (alamat dasar, token, timeout, saklar) disimpan di tabel `api_connections` kunci `pusbin`, bukan di `.env`; token terenkripsi dan tidak ditampilkan lagi.

## 6. Model data ringkas

<!-- GAMBAR: erd -->
```text
 instansis 1--* unit_kerjas (hierarki parent_id)
 instansis 1--* pegawais *--1 jabatans ; pegawais *--1 unit_kerjas
 instansis 1--* usulans 1--* usulan_details (unit_kerja_id, jabatan_id) ; usulans 1--1 penetapans
 instansis 1--* kebutuhan_sementara (unit_kerja_id, jabatan_id)
 instansis 1--* peringatans
 jf_jabatan_pokok 1--* rekomendasi_jf *--1 instansi_alias ; rekomendasi_jf 1--* kebutuhan_fakta *--1 sumber_data
 instansi_alias.instansi_siasn_id  ~  instansis.siasn_instansi_id  ~  bezetting_dashboard.instansi_siasn_id (kode baku, tanpa FK)
 api_connections (koneksi DSB) ; integrasi_outbox (antrean kirim) ; ai_riwayat (hasil AI)
 Salinan agregat Dashboard: bezetting_dashboard, pensiun_dashboard, bezetting_unit_dashboard, rekap_ukom, rekap_pembinaan
 padanan_unit_siasn (instansi_siasn_id + unor_id -> unit_kerjas.id, manual, diaudit)
```

**[FAKTA]** Kolom diambil dari skema basis data lokal dan migrasi (34 berkas di `database/migrations`). Tabel `abks` tidak ada; ABK disimpan di `anjab_abks`.

## 7. Prinsip arsitektur yang berlaku

1. **Dashboard sebagai hub** dan **referensi baku identik antar-proyek** (`INTEGRASI.md` A3, A5); tidak membuat varian lokal.
2. **KEB tidak menyalin data pribadi ASN dari Dashboard** (ADR-0002). Hanya angka agregat yang disalin.
3. **Perbandingan kebutuhan vs bezetting Dashboard di tingkat instansi**, terpisah dari hitungan per unit kerja (ADR-0003).
4. **Sel yang disamarkan Dashboard tidak pernah dihitung sebagai nol**: disimpan NULL, ditampilkan "<5" dan total ditandai "minimal".
5. **AI memberi rekomendasi, manusia memutuskan**; semua panggilan AI lewat `AsistenAi::riwayat()`.
6. **Panduan pengguna ikut diperbarui** pada setiap perubahan yang terlihat pengguna (`CLAUDE.md`).

## 8. Keterbatasan dan penyimpangan yang diketahui

- **[FAKTA]** Tabel `jf_asn` (jalur JF lama) menyimpan NIP dan nama ASN (20.843 baris pada basis data pengembangan lokal, diperiksa 6 Des 2026) dan bertentangan dengan ADR-0002. **Diselesaikan di kode:** pengguna memutuskan menghapusnya (7 Des 2026); kode jalur JF lama sudah dihapus (KEB-05 final); migrasi `2026_12_07_000000_hapus_jf_asn_data_pribadi` yang menghapus tabelnya **menunggu aba-aba induk** dan belum dijalankan di basis data lokal maupun produksi. Pemakainya hanya jalur lama itu sendiri, sehingga tidak ada fitur yang kehilangan fungsi. Cadangan basis data lokal dibuat sebelum penghapusan (tidak di-commit).
- **[FAKTA]** Tabel `pegawais` memuat NIP dan nama dari input operator, impor Excel, dan sinkron SIASN pegawai umum. Ini di luar cakupan ADR-0002, yang hanya mengatur data yang berasal dari Dashboard. **[PERLU DILENGKAPI TIM]**: dasar hukum dan kebijakan retensi data pegawai umum.
- **[PERLU DILENGKAPI TIM]**: lingkungan produksi (host, topologi jaringan, penyedia hosting), strategi HA, dan RTO/RPO. Repo hanya memuat panduan `docs/DEPLOY.md`.
