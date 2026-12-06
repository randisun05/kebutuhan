# Peta Modul SIMONKEB

Tujuan: agar setiap fungsi punya satu rumah yang jelas dan tidak ada *shadow code* (logika ganda di tempat tak terduga). Sebelum menambah kode, cari modul yang sudah bertanggung jawab; tambahkan di sana. Lihat juga `ARCHITECTURE.md` dan `.clauderules`.

## 1. Peta folder

| Folder | Isi | Aturan |
| --- | --- | --- |
| `app/Http/Controllers` | 36 controller per menu/fitur | Tipis: validasi, otorisasi, panggil service. |
| `app/Http/Middleware` | `BatasiPembina`, `CheckRole`, `EnsureTwoFactorForRole`, `EnsureUserIsActive`, `HandleInertiaRequests` | Perubahan peran baru wajib diperiksa di `BatasiPembina`. |
| `app/Services` | Logika bisnis | Rumah utama aturan bisnis. |
| `app/Services/Dashboard` | Semua yang berbicara dengan Dashboard untuk data JF | Satu-satunya tempat data Dashboard diolah. |
| `app/Services/Pusbin` | Klien dasar DSB, outbox, referensi baku | Paket Integrasi DSB v2 (sama di semua proyek Laravel). |
| `app/Services/Siasn` | Klien SIASN dan sinkron pegawai umum | |
| `app/Services/Ai` | `AsistenAi`, `GeminiClient` | Pintu tunggal AI. |
| `app/Console/Commands/Jf*` | `jf:impor-ref` (referensi instansi BKN) dan `jf:tarik-dashboard` | Jalur JF lama (`jf:sync`, `jf:impor-ujikom`, `app/Services/JfPembina`) sudah dihapus (KEB-05 final). |
| `app/Services/Referensi` | `TautanReferensiService` | Pencocokan referensi lokal ke kode baku. |
| `app/Models` | 40 model Eloquent | |
| `app/Console/Commands` | 14 perintah artisan | Dijadwalkan di `routes/console.php`. |
| `app/Jobs` | `KirimKePusbin`, `SinkronSiasn`, `SyncJfInstansiJob`, `SyncJfDetailChunkJob` | |
| `app/Integrasi/Sumber` | `KebutuhanJf`, `RekomendasiJf` (kelas `SumberDataset`) | Penyusun payload kirim ke Dashboard. |
| `app/Support` | `JadwalIntegrasi`, `Referensi`, `SalinanBezetting` | Pembantu tanpa keadaan. |
| `app/Imports`, `app/Exports` | Excel (maatwebsite) | |
| `database/migrations` | 35 migrasi | Aturan migrasi di `.clauderules`. |
| `database/seeders` | `DatabaseSeeder` (demo, bukan produksi), `BknStarterSeeder` (aman produksi) | |
| `resources/js/Pages` | 30 grup halaman Vue | Satu folder per menu. |
| `resources/js/Components` | Komponen bersama (`PilihReferensi`, `SalinanBezetting`, dll.) | |
| `routes` | `web.php`, `integrasi.php`, `console.php` | Tidak ada `routes/api.php`: KEB tidak menyediakan API publik. |
| `tests/Feature`, `tests/Unit` | 39 berkas tes fitur | Memakai `Http::fake`, data palsu. |
| `docs` | `DEPLOY.md`, `API-DASHBOARD.md`, `KONTEKS-EKOSISTEM.md`, `panduan/`, `pengujian/` | `docs/dokumentasi/` adalah paket ini. |
| `public/build` | Hasil `npm run build` (di-commit) | Jangan diubah manual. |

## 2. Modul utama, tanggung jawab, dan ketergantungan

| Modul | Berkas utama | Bergantung pada | Dipakai oleh |
| --- | --- | --- | --- |
| Monitoring kebutuhan vs existing | `MonitoringService`, `MonitoringController` | `Instansi`, `UnitKerja`, `Pegawai`, `KebutuhanSementara`, `AnjabAbk` | Dashboard, Peringatan, Laporan, AI |
| Kebutuhan sementara | `KebutuhanSementaraService` | model terkait | Monitoring, Usulan, Proyeksi |
| ABK/Anjab | `AnjabAbkController`, `AsistenAi::draftAnjab` | `AnjabAbk` | Monitoring |
| Usulan dan penetapan | `UsulanWorkflow`, `SaranUsulanService`, `UsulanController`, `PenetapanController` | `Usulan`, `UsulanDetail` | Peringatan, Formasi |
| Proyeksi dan redistribusi | `ProyeksiService`, `RedistribusiService` | Monitoring | Perencanaan |
| Peringatan dini | `PeringatanService` (aturan dalam `ATURAN`) | `MonitoringService`, `BandingInstansiService` | Dashboard, notifikasi |
| Histori/snapshot | `SnapshotService`, `HistoriService` | Monitoring | Laporan |
| Laporan | `LaporanService` | | Ekspor |
| Rekomendasi JF MASN | `RekomendasiJfImportService`, `KebutuhanFaktaService`, `WawasanRekomendasiJfService` | `jf_jabatan_pokok`, `sumber_data`, `kebutuhan_fakta` | Perbandingan |
| Perbandingan JF | `PerbandinganJfService` | `KebutuhanFakta`, `RekapDashboardService` | |
| Integrasi Dashboard: bezetting (fakta berversi) | `DashboardJfClient`, `DashboardJfSyncService` | `ApiConnections`, `KebutuhanFaktaService` | `jf:tarik-dashboard` |
| Integrasi Dashboard: salinan agregat | `RekapDashboardService` (+ `IntegrasiTarikRekap`) | `ApiConnections` | Monitoring, Dashboard KEB |
| Perbandingan tingkat instansi | `BandingInstansiService` | `bezetting_dashboard`, `kebutuhan_fakta`, `sumber_data` | Monitoring, Dashboard KEB, Peringatan |
| Baca-tembus daftar pegawai | `DaftarJfService`, `DaftarPegawaiJfController` | `ApiConnections` | rute `/pegawai-jf` |
| Ringkasan NIP | `RingkasNipService` | `ApiConnections` | `PegawaiController` |
| Status integrasi | `StatusIntegrasiService` | tabel koneksi, outbox, `pengaturan` | `IntegrasiController` |
| Referensi baku | `Pusbin/Referensi`, `SinkronReferensi`, `TautanReferensiService` | | Form Instansi/Jabatan |
| Kirim ke Dashboard | `Outbox`, `PusbinClient`, `KirimKePusbin` | `SumberDataset` | `integrasi:kirim` |
| SIASN | `SiasnClient`, `SiasnSyncService`, `SsoSiasnController` | | Pegawai, login |
| AI | `AsistenAi`, `GeminiClient` | `AiRiwayat`, `MonitoringService` | `AiController` |
| Panduan | `PanduanService`, `PanduanController` | `docs/panduan` | `PanduanTest` |

## 3. Aturan anti-*shadow code*

1. Satu tanggung jawab, satu modul. Contoh: semua olahan data Dashboard ada di `app/Services/Dashboard`; controller tidak memanggil `Http::` sendiri.
2. Panggilan HTTP keluar hanya lewat `ApiConnections::http()` (Dashboard) atau klien yang sudah ada (`SiasnClient`, `GeminiClient`). Jangan membuat klien HTTP baru di controller atau komponen Vue.
3. Rumus kebutuhan/existing hanya di `MonitoringService`. Halaman lain memanggilnya, tidak menghitung ulang. Perbandingan tingkat instansi dengan Dashboard (`BandingInstansiService`) tidak boleh dicampur ke hitungan per unit.
4. Penyaringan instansi nonaktif lewat `Controller::scoped()` atau `i.is_active`; jangan menulis `where is_active` ad hoc di tempat baru tanpa alasan.
5. Daftar jenis AI, aturan peringatan, dan peran adalah konstanta (`AsistenAi::JENIS`, `PeringatanService::ATURAN`, `Role`); panduan membaca konstanta itu lewat penanda dinamis, jangan menyalin manual.
6. Kode jalur JF lama sudah dihapus (KEB-05 final); jangan dihidupkan kembali.
7. Setiap berkas baru wajib muncul di tabel §2 bila membuat modul baru; perbarui dokumen ini pada commit yang sama.
