---
judul: Integrasi dengan aplikasi lain
ringkas: SIASN BKN, SSO, API JF Pembina, ujikom-pusbin, Excel, dan email — cara memasang, menguji, dan mengatasi kendala.
bagian: Administrasi
urutan: 61
peran: [admin]
menu: []
---

Halaman ini untuk **administrator** dan **pengelola server**. Sebagian langkah mengubah berkas `.env` atau menjalankan perintah di server, dan ditandai *(server)*.

## Gambaran umum

![Peta integrasi SIMONKEB](/img/panduan/integrasi.png)

| Integrasi | Arah data | Dijalankan dari | Kegunaan |
| --- | --- | --- | --- |
| Web service SIASN | SIASN → SIMONKEB | Menu **Integrasi SIASN**, perintah, atau jadwal | Memperbarui unit kerja dan pegawai |
| SSO SIASN | Pengalihan login | Halaman login | Masuk memakai akun SIASN |
| API JF Pembina | BKN → SIMONKEB | Perintah atau jadwal *(server)* | Data ASN jabatan fungsional bidang manajemen ASN |
| ujikom-pusbin | ujikom → SIMONKEB | Perintah *(server)* | Pengganti API JF Pembina selama belum dapat diakses |
| Rekap JF MASN | Excel → SIMONKEB | Menu **Rekomendasi JF MASN** atau perintah | Rekomendasi BKN dan penetapan MenPAN per instansi |
| Excel/PDF | Dua arah | Tombol impor dan ekspor | Bertukar data dengan aplikasi apa pun |
| Email (SMTP) | SIMONKEB → email | Otomatis | Reset password dan notifikasi |

Batasan yang perlu diketahui:

- SIMONKEB **hanya membaca** dari SIASN, tidak pernah menulis ke sana. Perubahan data kepegawaian resmi tetap dilakukan di SIASN.
- SIMONKEB **belum menyediakan API** yang dapat ditarik aplikasi lain. Lihat [Memberi data ke aplikasi lain](#6-memberi-data-ke-aplikasi-lain).
- Integrasi BKN sudah diuji dengan server tiruan, tetapi **belum dengan server BKN asli** karena membutuhkan kredensial. Uji dulu di mode `training` sebelum dipakai di produksi.

## Persiapan server

Lakukan sekali *(server)*:

1. Jalankan pekerja antrean. Tanpa ini, sinkronisasi dari menu tidak pernah diproses:

   ```bash
   php artisan queue:work
   ```

   Di produksi, jaga agar selalu hidup dengan Supervisor atau systemd.
2. Pasang penjadwal di cron, untuk sinkron otomatis, rekam jejak, dan peringatan dini:

   ```bash
   * * * * * cd /path/simonkeb && php artisan schedule:run >> /dev/null 2>&1
   ```

3. Buka akses keluar dari server ke alamat BKN:

   | Mode | Alamat |
   | --- | --- |
   | `training` | `training-apimws.bkn.go.id` (port 443 dan 8243), `iam-siasn.bkn.go.id` (443) |
   | `production` | `apimws.bkn.go.id` (port 443 dan 8243), `sso-siasn.bkn.go.id` (443) |

4. Setiap kali `.env` diubah, muat ulang pengaturannya:

   ```bash
   php artisan config:clear
   php artisan queue:restart
   ```

   Bila server memakai `config:cache`, jalankan perintah itu lagi setelahnya.

> Kredensial hanya disimpan di `.env` pada server. Jangan mengirimnya lewat chat atau menyimpannya di repositori kode.

## 1. Web service SIASN

Menarik **unit organisasi (unor)** dan **data utama PNS**.

### Cara kerja

Setiap permintaan membawa dua token yang diminta otomatis: token **APIM** pada header `Authorization`, dan token **SSO** pada header `Auth`. Keduanya disimpan sementara dan diperbarui bila kedaluwarsa.

### Memasang

1. Ajukan akses web service SIASN ke BKN. Anda membutuhkan kredensial APIM, kredensial SSO, dan pendaftaran IP server (*whitelist*).
2. Isi `.env` *(server)*:

   ```ini
   SIASN_ENABLED=true
   SIASN_MODE=training
   SIASN_APIM_USERNAME=...
   SIASN_APIM_PASSWORD=...
   SIASN_SSO_CLIENT_ID=...
   SIASN_SSO_USERNAME=...
   SIASN_SSO_PASSWORD=...
   ```

   Bila BKN memberi token SSO langsung, isi `SIASN_SSO_ACCESS_TOKEN` sebagai pengganti tiga baris `SIASN_SSO_*`. Token ini tidak diperbarui otomatis.
3. Muat ulang pengaturan, lalu buka **Integrasi SIASN** → **Uji koneksi**. Hasil yang benar:

![Uji koneksi berhasil](/img/panduan/siasn-uji.png)

4. Isi **ID Instansi SIASN** pada data instansi, lalu lakukan sinkron pertama sesuai [Integrasi SIASN](/panduan/05-siasn).
5. Setelah hasilnya diperiksa, ganti `SIASN_MODE=production` beserta kredensial produksinya.

### Pemetaan data

| Data SIASN | Menjadi di SIMONKEB | Dicocokkan lewat |
| --- | --- | --- |
| Unor dan atasannya | Unit kerja dan unit induk | ID Unor SIASN |
| Eselon, nama jabatan unor | Eselon, jabatan pimpinan | – |
| PNS | Pegawai | NIP |
| Unor pegawai | Unit kerja pegawai | ID Unor SIASN |
| Jabatan pegawai | Jabatan | ID jabatan SIASN, lalu nama yang sama persis |
| Kedudukan (pensiun, berhenti, wafat, MPP) | Pegawai nonaktif | – |

### Menjalankan dari server dan menjadwalkan

```bash
php artisan siasn:sync unor
php artisan siasn:sync pegawai
php artisan siasn:sync pegawai --instansi=KAB-SJT --nip=199001012015031001
```

Tanpa `--instansi`, perintah memproses semua instansi aktif yang sudah memiliki ID Instansi SIASN. Untuk sinkron pegawai otomatis setiap pukul 01.00, isi `SIASN_SYNC_TERJADWAL=true`. Unor tidak ikut dijadwalkan; jalankan saat struktur organisasi berubah.

## 2. Login SSO SIASN

Pengguna masuk memakai akun SIASN. SIMONKEB tidak pernah menerima password SIASN.

### Cara kerja

1. Pengguna mengeklik **Masuk dengan SSO SIASN** dan dialihkan ke halaman login BKN.
2. Setelah berhasil, BKN mengembalikan pengguna ke SIMONKEB dengan kode sekali pakai.
3. SIMONKEB menukar kode itu menjadi identitas yang memuat **NIP**.
4. Bila NIP terdaftar dan akunnya aktif, pengguna masuk. Peran dan instansinya mengikuti data di SIMONKEB, bukan SIASN.

### Memasang

1. Daftarkan SIMONKEB sebagai client SSO ke BKN dengan alamat kembali (*redirect URI*) `https://<domain-anda>/auth/siasn/callback`. Alamat ini harus sama persis.
2. Isi `.env` *(server)*. `APP_URL` harus berisi alamat SIMONKEB yang sebenarnya:

   ```ini
   APP_URL=https://simonkeb.contoh.go.id
   SIASN_SSO_LOGIN=true
   SIASN_OIDC_CLIENT_ID=...
   SIASN_OIDC_CLIENT_SECRET=...
   SIASN_OIDC_NIP_CLAIM=nip
   ```

3. Isi **NIP** setiap pengguna di menu **Pengguna**. SSO tidak membuat akun baru.

![Form pengguna](/img/panduan/pengguna-form.png)

4. Muat ulang pengaturan. Tombol SSO muncul di halaman login. Uji dengan satu akun lebih dulu.
5. Setelah **semua** pengguna berhasil memakai SSO, Anda dapat mematikan login email dan password dengan `LOGIN_MANUAL=false`. Pastikan akun administrator sudah memiliki NIP; bila tidak, administrator ikut terkunci.

SSO memakai server yang sesuai dengan `SIASN_MODE`, sama seperti web service.

## 3. API JF Pembina BKN

Mengambil daftar ASN jabatan fungsional bidang manajemen ASN dari seluruh instansi, beserta jabatan, jenjang, unor, dan golongannya. Seluruhnya dijalankan lewat perintah *(server)*.

> Data ini baru **disimpan di database** (tabel `jf_asn`) sebagai bahan pembanding. **Belum ada menu** yang menampilkannya, dan data ini tidak mengubah angka existing di monitoring.

1. Isi `.env`. Kredensial APIM dan SSO memakai nilai `SIASN_*` bila tidak diisi khusus:

   ```ini
   JFPEMBINA_ENABLED=true
   JFPEMBINA_CLIENT_ID=...
   JFPEMBINA_CLIENT_SECRET=...
   JFPEMBINA_AUTH_TOKEN=...
   ```

   `JFPEMBINA_AUTH_TOKEN` adalah token dari sesi SIASN yang sudah login. Token ini kedaluwarsa dalam hitungan jam dan harus ditempel ulang. Bila `JFPEMBINA_CLIENT_ID` dan `JFPEMBINA_CLIENT_SECRET` tidak dipakai, **hapus barisnya**, jangan dibiarkan kosong, supaya nilai `SIASN_*` terpakai.
2. Impor referensi instansi BKN (sekali saja), lalu coba satu instansi:

   ```bash
   php artisan jf:impor-ref
   php artisan jf:sync --only=<ID instansi BKN>
   ```

3. Bila berhasil, jalankan untuk semua instansi dengan `php artisan jf:sync`. Prosesnya lama karena layanan BKN lambat; pastikan `queue:work` hidup.

| Kebutuhan | Perintah |
| --- | --- |
| Melanjutkan putaran yang terputus | `php artisan jf:sync --resume` |
| Mengulang instansi yang gagal | `php artisan jf:sync --retry-failed` |
| Hanya daftar nama, tanpa detail jabatan | `php artisan jf:sync --no-detail` |
| Otomatis setiap Minggu pukul 01.30 | isi `JFPEMBINA_SYNC_TERJADWAL=true` |

## 4. Aplikasi ujikom-pusbin

Bila API JF Pembina belum dapat diakses, data yang sama dapat disalin langsung dari database MySQL aplikasi ujikom-pusbin *(server)*. SIMONKEB hanya membaca database itu.

1. Minta akun database **khusus baca** ke pengelola ujikom-pusbin untuk tabel `instansis` dan `jf_asn`.
2. Isi `.env`:

   ```ini
   UJIKOM_DB_HOST=...
   UJIKOM_DB_PORT=3306
   UJIKOM_DB_DATABASE=...
   UJIKOM_DB_USERNAME=...
   UJIKOM_DB_PASSWORD=...
   ```

3. Jalankan:

   ```bash
   php artisan jf:impor-ujikom
   ```

Perintah ini aman diulang: NIP yang sudah ada diperbarui, dan data yang ditandai *manual* tidak ditimpa. Tambahkan `--tanpa-nonaktif` untuk melewati ASN yang sudah tidak aktif.

## 5. Excel dari aplikasi lain

Cara ini berlaku untuk aplikasi kepegawaian mana pun yang dapat mengekspor Excel atau CSV, tanpa pengaturan server.

1. Unduh **Template** di SIMONKEB.
2. Ekspor data dari aplikasi asal, lalu samakan **nama kolom** dengan template.
3. Ganti kode unit dan jabatan dengan kode milik SIMONKEB.
4. Unggah **berurutan**: unit kerja, pegawai, lalu ABK.

| Data | Menu | Dicocokkan lewat | Petunjuk |
| --- | --- | --- | --- |
| Unit kerja | Organisasi & Unit Kerja → Impor Excel | `kode` | [Organisasi](/panduan/03-organisasi) |
| Pegawai | Data Pegawai → Impor Excel | `nip` | [Data pegawai](/panduan/04-pegawai) |
| ABK | Manajemen ABK → Impor | `kode_unit` + `kode_jabatan` + `tahun` | [ABK](/panduan/06-abk) |

Rekap Kebutuhan JFMASN dari tim data diimpor di menunya sendiri, langsung atau lewat template. Lihat [Rekomendasi JF MASN](/panduan/18-rekom-jf).

> Format kolom NIP di Excel sebagai **Teks**. Bila berupa angka, Excel mengubah digit terakhir NIP menjadi nol.

## 6. Memberi data ke aplikasi lain

SIMONKEB belum memiliki API keluar, jadi pertukaran dilakukan lewat berkas:

| Data | Ambil dari | Format |
| --- | --- | --- |
| Kebutuhan vs existing per posisi | Monitoring → **Export Excel** | Excel |
| Rekap ABK | Manajemen ABK → **Export** | Excel |
| Rencana formasi 5 tahun | Proyeksi 5 Tahun → **Export Excel** | Excel |
| Usulan, penetapan, pengisian formasi, pensiun, dan lainnya | [Laporan](/panduan/14-laporan) | Excel, PDF |
| Lampiran penetapan | Penetapan Kebutuhan | PDF |

Bila aplikasi lain perlu mengambil data secara otomatis, dibutuhkan pengembangan API khusus. Sampaikan ke pengembang: data apa yang diperlukan, seberapa sering, dan siapa yang boleh mengaksesnya.

## 7. Email

Email dipakai untuk tautan reset password. Isi pengaturan SMTP di `.env` *(server)*:

```ini
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="simonkeb@contoh.go.id"
NOTIFIKASI_EMAIL=true
```

`NOTIFIKASI_EMAIL=true` mengirim juga notifikasi alur usulan ke email. Selama `MAIL_MAILER=log`, email hanya ditulis ke berkas log dan tidak terkirim.

## Mencoba tanpa kredensial BKN

Kode SIMONKEB menyertakan **server tiruan** berisi data fiktif, untuk berlatih atau menguji sebelum akses BKN terbit. Jalankan `npm run bkn:tiruan`, lalu arahkan `.env` ke sana seperti contoh di `docs/CARA-MEMPERBARUI-PANDUAN.md`. Semua gambar integrasi di panduan ini dibuat dengan server tiruan tersebut. **Jangan dipakai di produksi.**

## Mengatasi kendala

| Pesan atau gejala | Penyebab | Yang dilakukan |
| --- | --- | --- |
| *Belum dikonfigurasi* | `SIASN_*` belum lengkap atau pengaturan lama masih tersimpan | Lengkapi `.env`, lalu `php artisan config:clear` |
| *Gagal memperoleh token APIM* | Kredensial APIM salah, atau mode tidak sesuai | Cocokkan kredensial dengan `SIASN_MODE` |
| *Gagal memperoleh token SSO* | Kredensial SSO salah atau tidak diizinkan | Periksa ke BKN, atau pakai token langsung |
| Koneksi habis waktu (*timeout*) | IP belum didaftarkan, atau port 8243 tertutup | Periksa whitelist BKN dan firewall |
| Sinkron dijalankan tetapi riwayat tidak bertambah | Pekerja antrean mati | Jalankan `php artisan queue:work` |
| *unor … belum dipetakan* | Unor pegawai belum ada di SIMONKEB | Jalankan sinkron **unor** dulu |
| *jabatan … belum dipetakan* | Jabatan tidak ditemukan | Isi **ID jabatan SIASN** atau samakan namanya |
| *terdaftar di instansi lain* | NIP masih tercatat di instansi lain | Administrator memindahkan pegawai lewat halaman ubah pegawai |
| *NIP … belum terdaftar atau nonaktif* | Akun SSO belum ada di SIMONKEB | Tambahkan pengguna dengan NIP tersebut |
| *Akun SSO SIASN tidak memuat NIP* | Nama klaim NIP berbeda | Tanyakan ke BKN, lalu isi `SIASN_OIDC_NIP_CLAIM` |
| *Sesi login SSO tidak valid* | Halaman login terlalu lama dibuka | Ulangi dari halaman login |
| `jf:sync` gagal untuk semua instansi | `JFPEMBINA_AUTH_TOKEN` kedaluwarsa | Tempel token baru, lalu `php artisan jf:sync --resume` |

Rincian teknis kesalahan ada di `storage/logs/laravel.log` pada server.
