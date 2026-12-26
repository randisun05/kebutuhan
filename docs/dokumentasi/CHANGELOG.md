# Changelog SIMONKEB

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan versi mengikuti penomoran aplikasi yang sudah berjalan (`docs/panduan/perubahan.md`, terbaru v1.16.0). Sumber rinci per versi untuk pengguna tetap `docs/panduan/perubahan.md`; berkas ini adalah ringkasan teknis untuk pengembang dan tidak menggantikannya.

**Catatan penomoran:** permintaan awal menyebut baseline v0.1.0. Karena aplikasi sudah merilis v1.0.0 sampai v1.16.0, nomor 0.1.0 dipakai hanya untuk **paket dokumentasi** (entri `Dokumentasi 0.1.0` di bawah) agar tidak bentrok dengan versi aplikasi. **[ASUMSI]** Tim setuju; bila tidak, ganti sesuai kebijakan versi.

## [Belum dirilis]

### Fixed
- **KEB-M13 (25 Des 2026, v1.19.1):** dipindahkan dari cabang `claude/gifted-einstein-qu7ww3`: `FlashMessages.vue` menampilkan galat `items` dan `details.*` serta pesan berulang; `throttle` rute berpenghitung sendiri (argumen ketiga). Tidak dipindahkan: modul Rekomendasi JF kedua (`rekom_jf`), serta tutorial dan paket uji coba yang memakai input pegawai (sudah dihapus dari aplikasi ini).
- **KEB-M9 (24 Des 2026, v1.18.1):** `App\Integrasi\PenarikanInstansi`: kunci yang pernah dikirim untuk sebuah kode instansi tetapi tidak lagi dihasilkan alias mana pun ditarik dari Dashboard (`kebutuhan-jf` `nilai: null`, `rekomendasi-jf` `dihapus: true`; pasang Dashboard lebih dulu).
- Instalasi baru di MySQL/MariaDB gagal pada migrasi `2026_09_25_100000` (indeks dilepas selagi dipakai kunci asing); urutannya diperbaiki. Basis data yang sudah termigrasi tidak terpengaruh.
- **KEB-M8 (24 Des 2026, v1.18.0):** zona tampilan WIB (`app.zona_tampilan`, `app.schedule_timezone`, `App\Support\Waktu`; penyimpanan tetap UTC): jadwal, laporan, nama berkas, tahun/bulan berjalan; waktu mentah dari basis data dikirim ke peramban sebagai ISO berzona. Paket klien 2.3.0: percobaan ulang harian sesudah 9 kali gagal, rekonsiliasi rentang 30 hari yang sama.
- **KEB-M7 (24 Des 2026):** rekap yang disamarkan Dashboard disimpan null (kolom `rekap_ukom`/`rekap_pembinaan` nullable + `disamarkan`, migrasi `2026_12_24_000100`), ringkasan membawa `minimal`; `versi` `kebutuhan-jf` = waktu perubahan (detik epoch, muat di kolom versi Dashboard) dan ikut naik saat alias berpindah (`InstansiAlias::tandaiKodeBerubah`); `rekomendasi-jf` satu item per instansi walau punya beberapa alias; penarikan per unit (`integrasi:tarik-unit`) gagal dengan pesan jelas bila Dashboard menyamarkan angka kecil (klien belum punya izin `jf-agregat-unit`), sebelumnya angka itu tersimpan 0; pesan tarikan JF membedakan "disamarkan" dari "jumlah kosong"; paket klien 2.2.1. Keterbatasan: instansi yang kehilangan semua aliasnya tidak dikirimi pencabutan, angka lamanya tetap di Dashboard. Panduan v1.17.5.

### Removed
- **Penghapusan data per orang** (7 Des 2026, ADR-0006): tabel `pegawais`/`pegawai_riwayats`/tabel sinkron SIASN dan seluruh layar, layanan, perintah, dan peringatan yang memakainya (Pegawai, Kualitas Data, Histori, Integrasi SIASN, `siasn:sync`, `eksisting:sumber`). Pengganti: agregat Dashboard. Panduan v1.17.0.
- **KEB-05 final** (7 Des 2026): jalur JF lama dihapus: `jf:sync`, `jf:impor-ujikom`, `JfAsnSyncService`, `JfPembinaClient`, job sinkron, model `JfAsn*`, saklar "Sinkron JF lama" di Integrasi, konfigurasi `jfpembina`, koneksi basis data `ujikom`, dan variabel `.env` terkait. Migrasi `2026_12_07_000000_hapus_jf_asn_data_pribadi` menghapus tabel `jf_asn`, `jf_asn_sync_runs`, `jf_asn_sync_items` dan kolom hitungan sinkron `ref_instansi_bkn` (**belum dijalankan**; menunggu aba-aba induk).

### Changed
- **KEB-M16 (25 Des 2026, v1.21.0):** menu semua pegawai (`umum: true` di `Sidebar.vue`) disembunyikan secara bawaan lewat `App\Support\MenuUmum` (pengaturan `tampilan.menu_umum`, bawaan `MENU_UMUM=false`; keputusan pengguna 25 Des 2026: aplikasi ini khusus JF MASN). `/dashboard` mengalihkan ke `/posisi-instansi`; deteksi peringatan hanya `jf_kurang_dashboard` dan tidak menutup peringatan lain; panduan ikut disaring. Rute dan hak akses tidak berubah.
- **KEB-M15 (25 Des 2026, v1.20.0):** `BandingInstansiService` (kartu Monitoring/Dashboard, peringatan `jf_kurang_dashboard`) memakai `PatokanJfService`: satu sumber per jabatan, penetapan KemenPANRB lebih dulu lalu rekomendasi BKN (keputusan pengguna 25 Des 2026). Sebelumnya per sel menurut urutan tampil, rekomendasi lebih dulu.

### Added
- **KEB-M18 (26 Des 2026):** contoh penghitungan pada Dokumen Perancangan Teknis memakai angka yang tidak tersamar. Tidak ada perubahan kode.
- **KEB-M17 (26 Des 2026):** Dokumen Perancangan Teknis di `docs/perancangan-teknis/`: alur dari awal sampai akhir beserta teknologi, masukan, validasi, keluaran, dan penanganan gagal per langkah. Berkas Word, naskah, dan penyusunnya. Tidak ada perubahan kode aplikasi.
- **KEB-M15 (25 Des 2026, v1.20.0):** halaman Posisi Instansi (`/posisi-instansi`, `PosisiInstansiService`), kolom `sumber_data.urutan_patokan` (migrasi `2026_12_25_000000`), `PosisiInstansiTest`.
- **KEB-M14 (25 Des 2026, v1.19.2):** tutorial bergambar (`docs/panduan/00-tutorial.md`, `scripts/tutorial-gambar.mjs`) dan paket uji coba (`docs/pengujian/uji-coba/`, `scripts/uji-coba.mjs`, `scripts/buat-berkas-uji.php`), ditulis ulang untuk aplikasi tanpa data pegawai. Existing tiruan diisi `scripts/uji-existing.php` (hanya `APP_ENV=local`) lewat `BezettingUnitService`. Angkanya dijaga `SkenarioUjiCobaTest`.
- Agregat bezetting per unit dari Dashboard (`integrasi:tarik-unit`, tabel `bezetting_unit_dashboard`), padanan unit SIASN ke unit KEB (menu *Padanan Unit SIASN*, tabel `padanan_unit_siasn`), sumber existing per unit `eksisting:sumber` (lokal|dashboard), menu sidebar *Eksisting JF (dari Dashboard)*, ADR-0005.
- Tes `TanpaDataPribadiJfTest`: tidak ada tabel/kolom NIP atau nama ASN di luar daftar dikenal.
- Perbandingan kebutuhan instansi vs bezetting Dashboard tingkat instansi: kartu di Monitoring instansi dan Dashboard KEB, aturan Peringatan dini `jf_kurang_dashboard` (commit `49a156e`, tercakup di v1.16.0).

## [Dokumentasi 0.1.0] - 2026-12-06

### Added
- Paket dokumentasi `docs/dokumentasi/`: ARCHITECTURE, MODULE_MAP, `.clauderules`, FEATURE_SPEC, CHANGELOG, ADR 0001-0004, API_SPECIFICATION, AI_ENGINE_SPEC, AI_CODE_AUDIT_CHECKLIST, DEPLOYMENT_OPS, diagram PNG, dan satu berkas DOCX gabungan.

## [1.16.0] - 2026-12-06

### Added
- Bezetting JF agregat dari Dashboard (`bezetting_dashboard`, 2.985 baris pada pemuatan lokal) dan proyeksi pensiun agregat (`pensiun_dashboard`) di Monitoring instansi; sel disamarkan disimpan NULL dan tampil "<5".
- Layar Daftar pegawai JF MASN baca-tembus (`/pegawai-jf`, scope `jf-detail`) dengan audit `akses-data`.
- Perintah `referensi:impor-instansi` (muat instansi dari referensi Dashboard, arsipkan instansi contoh).
- Kartu "Dari ekosistem" di Dashboard KEB (rekap ukom dan pembinaan).
- Perbandingan kebutuhan vs bezetting tingkat instansi dan aturan peringatan `jf_kurang_dashboard`.

### Changed
- Instansi nonaktif disaring dari agregat Dashboard, Monitoring, Laporan, Histori, dan daftar.
- Jadwal malam menambah `integrasi:tarik-rekap bezetting` (03.50) dan `pensiun` (03.55).

### Security
- Jalur Dashboard tidak menyalin data pribadi ASN; scope `jf` dicabut dari klien KEB (ADR-0002).

## [1.15.0] - 2026-12-05

### Added
- Kartu "Dari ekosistem" di Dashboard; pemilih ID SIASN dari referensi Dashboard pada form Instansi dan Jabatan; Status Integrasi berbahasa biasa.

### Changed
- Menu Integrasi membuka Status Integrasi; pengaturan teknis pindah ke "Lanjutan".

## [1.14.0] - 2026-12-04

### Added
- `referensi:isi-id-instansi` mengisi ID Instansi SIASN yang kosong (hanya yang cocok pasti).

## [1.13.0] - 2026-12-04

### Changed
- Pegawai JF yang diisi dari Dashboard mengunci nama, instansi, jabatan; impor Excel dan sinkron SIASN melewati kolom terkunci dan melaporkannya.

## [1.12.0] - 2026-12-03

### Added
- Isi otomatis formulir pegawai dari NIP lewat Dashboard (`/jf/ringkas/{nip}`); tak ditemukan = manual dan ditandai perlu diverifikasi.

## [1.11.0] - 2026-12-03

### Added
- Rekap ukom dan pembinaan per instansi di Monitoring instansi (informasi saja).

## [1.10.4] - [1.10.1] - 2026-11-30

### Fixed
- 409 konflik kunci idempoten langsung ditolak tanpa ulang (1.10.4); 401/403 berstatus gagal dan dicoba ulang (1.10.3); tautan otomatis memetakan alias berkode baku (1.10.2); bezetting mengikuti Dashboard lebih rapat dengan pencatatan 0 versi baru dan pemeriksaan selisih total (1.10.1).

## [1.10.0] - 2026-11-30

### Added
- Menu Integrasi (koneksi, dataset kirim, outbox, referensi, log), kode referensi baku, kirim rekomendasi dan kebutuhan ke Dashboard dengan rekonsiliasi harian, konteks Dashboard di Perbandingan JF, saklar "Sinkron JF lama".

### Changed
- Bezetting dari Dashboard memakai kontrak baru (kode baku, PNS+PPPK dijumlahkan, baris belum terpetakan dilaporkan).
- Pengaturan koneksi Dashboard pindah dari `.env` ke tabel `api_connections`.

## [1.9.0] - 2026-11-28

### Added
- Perbandingan Kebutuhan JF (sumber berdampingan), sumber pembanding langsung ABK dan Pegawai, perintah `jf:tarik-dashboard`.

## [1.8.0] - 2026-11-27

### Added
- Rekomendasi JF MASN (impor Excel dengan pratinjau), banyak instansi pembina dan peran `pembina`, Wawasan, kaitan jabatan ke JF, `BknStarterSeeder`, master dinamis.

## [1.7.1] - 2026-11-08

### Fixed
- Pilihan Instansi tidak hilang pada form tanpa instansi terpilih; pesan galat validasi berbahasa Indonesia; pesan login terlalu sering; perubahan unit tanpa induk tidak galat.

## [1.7.0] - 2026-11-07

### Added
- Pratinjau dan pembatalan isi massal, persetujuan admin opsional, laporan perbandingan sementara vs ABK, Kualitas Data lengkap, pemetaan jabatan dan unor SIASN, dua aturan peringatan baru, `/health`, `docs/DEPLOY.md`.

## [1.6.0] - 2026-11-06

### Added
- Dua jalur kebutuhan per instansi, isi dari existing/formasi, impor Excel kebutuhan sementara, pemetaan jabatan SIASN, menu Kualitas Data.

## [1.5.0] - 2026-10-28

### Added
- Kebutuhan sementara, saran sistem pada usulan, pegawai ditautkan ke formasi, Kesiapan ABK, justifikasi AI.

### Changed
- "Tarik dari ABK" memakai ABK tahun usulan dan mengurangi formasi tertunda dan usulan lain yang diproses.

## [1.4.0] - 2026-10-07

### Added
- Asisten AI (Gemini) dengan riwayat hasil dan rotasi hingga 5 kunci.

## [1.3.1] - 2026-09-28

### Security
- Login SSO hanya mencocokkan NIP (email tidak dipakai); filter unit kerja dibatasi ke instansi terpilih.

### Added
- Login manual dapat dimatikan administrator.

## [1.3.0] - 2026-09-26

### Added
- Panduan pengguna di dalam aplikasi dengan penanda dinamis dan "Apa yang baru".

## [1.2.0] - 2026-09-25

### Added
- Login SSO SIASN, Histori Existing, Peringatan Dini (10 jenis), Pusat Laporan, Dashboard Data.

## [1.1.0] - 2026-09-25

### Added
- Integrasi SIASN, manajemen organisasi, ABK lengkap, proyeksi 5 tahun, redistribusi, 2FA, log audit.

## [1.0.0] - 2026-09-24

### Added
- Rilis awal: data master, Anjab/ABK, usulan sampai penetapan, monitoring kebutuhan vs existing.

## Kategori yang belum dipakai

- **Deprecated**: jalur JF lama (`JfPembinaClient`, `jf:sync`, `jf:impor-ujikom`, koneksi `ujikom`, tabel `jf_asn`) berstatus *akan dihentikan*; dihapus pada KEB-05 final (lihat [Belum dirilis]).
- **Removed**: belum ada penghapusan fitur yang tercatat selama 1.0.0 s.d. 1.16.0.
