---
kode: SIMONKEB
berkas: Dokumen-Perancangan-Teknis-SIMONKEB
versi: Versi 1.0  |  26 Desember 2026
judul: Dokumen Perancangan Teknis SIMONKEB
sub: Alur proses dari awal sampai akhir: teknologi, masukan, validasi, dan keluaran di setiap langkah
---

# 1. Tentang dokumen ini

Dokumen ini menjelaskan cara kerja SIMONKEB dari dalam. SIMONKEB memantau posisi kebutuhan JF Manajemen ASN di setiap instansi: berapa yang ditetapkan, berapa yang terisi, dan berapa yang masih kurang.

Dokumen seperti ini disebut **Dokumen Perancangan Teknis** (Technical Design Document). Uraian per langkahnya memakai pola **IPO** (Input, Process, Output).

<!-- lebar: 26,74 -->
| Hal | Isi |
|---|---|
| Aplikasi | SIMONKEB: monitoring dan evaluasi kebutuhan JF Manajemen ASN |
| Pembaca | Tim pengembang, pengelola server, penguji, dan penilai sistem |
| Sumber isi | Kode pada branch `integrasi` (versi 1.21.0, commit `9cfc78d`), dibaca langsung |
| Contoh data | Semua contoh memakai data tiruan |

> Cara membaca: Bagian 3 cukup untuk memahami alur. Bagian 4 dipakai saat perlu rincian satu langkah. Hal yang belum pasti dikumpulkan di bagian 9.

[DAFTAR ISI]

# 2. Teknologi yang digunakan

![Lapisan teknologi SIMONKEB](gambar/lapis.png "100")

<!-- lebar: 27,18,55 -->
**Tabel. Teknologi, versi, dan kegunaannya**
| Teknologi | Versi | Dipakai untuk |
|---|---|---|
| PHP dan Laravel | 8.3 dan 12.69 | Kerangka utama: rute, aturan akses, basis data, antrean, jadwal |
| Inertia dan Vue | 2.0 dan 3.5 | Halaman interaktif |
| Bootstrap | 5.3 | Tampilan halaman |
| Vite | 7 | Menyusun berkas JavaScript dan CSS |
| Chart.js dan vue-chartjs | paket npm | Grafik keisian dan riwayat |
| SweetAlert2 | paket npm | Kotak pesan dan konfirmasi |
| MySQL, MariaDB, atau SQLite | sesuai pengaturan | Menyimpan semua data |
| Laravel Fortify | 1.40 | Login manual dan verifikasi dua langkah |
| Maatwebsite Excel dan PhpSpreadsheet | 3.1 | Membaca rekap Excel dan membuat unduhan |
| dompdf | 3.1 | Laporan PDF |
| Spatie Activitylog | 4.12 | Jejak perubahan data |
| Symfony YAML | 7.4 | Membaca berkas kontrak API paket integrasi |
| Ziggy | 2.6 | Memakai nama rute Laravel di Vue |
| Google Gemini | layanan luar | Asisten AI opsional pada menu semua pegawai |

# 3. Alur dari awal sampai akhir

![Alur proses SIMONKEB](gambar/alur.png "100")

Ada dua sumber angka. Kebutuhan berasal dari rekap Excel yang memuat penetapan KemenPANRB dan rekomendasi BKN. Jumlah pejabat yang ada, atau bezetting, berasal dari Dashboard. SIMONKEB mempertemukan keduanya.

<!-- lebar: 25,25,25,25 -->
**Tabel. Ringkasan masukan dan keluaran**
| Tahap | Masukan | Teknologi utama | Keluaran |
|---|---|---|---|
| Persiapan (langkah 1 dan 2) | Akun, master jabatan, profil impor | Fortify, SSO | Pengguna masuk, aturan baca Excel |
| Kebutuhan (3 sampai 6) | Rekap Excel | PhpSpreadsheet | Angka berversi dan surat |
| Bezetting (7) | Data Dashboard | HTTP Client | Jumlah pejabat terkini |
| Penghitungan (8 dan 9) | Patokan dan bezetting | PHP | Kurang, lebih, atau terpenuhi |
| Pemanfaatan (10 sampai 13) | Hasil hitung | Vue, Chart.js, Excel | Halaman, unduhan, kiriman |

## Contoh satu instansi

Instansi tiruan Kabupaten Contoh memiliki angka berikut untuk satu jabatan.

<!-- lebar: 28,18,18,18,18 -->
**Tabel. Contoh penghitungan per jenjang**
| Jenjang | Patokan | Bezetting | Kurang | Lebih |
|---|---|---|---|---|
| Ahli Pertama | 6 | 8 | 0 | 2 |
| Ahli Muda | 8 | 5 | 3 | 0 |
| Jumlah | 14 | 13 | 3 | 2 |

Selisih jumlah hanya 1, tetapi kekurangan sebenarnya 3. Kelebihan Ahli Pertama tidak menutup kekurangan Ahli Muda, karena penghitungan dilakukan per jenjang. Patokan yang terisi adalah 14 dikurangi 3, yaitu 11, atau 78,6 persen. Status instansi ini adalah **Kurang**.

# 4. Rincian setiap langkah

## Langkah 1. Pengguna masuk

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengguna membuka halaman login. |
| **Masukan (input)** | Akun SSO SIASN, atau email dan kata sandi. |
| **Validasi** | SSO: penanda sesi, nonce, dan penerbit token harus sesuai. NIP 18 angka harus sudah terdaftar dan akunnya aktif.<br>Manual: paling banyak 5 percobaan per menit.<br>Peran tertentu dapat diwajibkan memakai verifikasi dua langkah. |
| **Proses** | Pada jalur SSO, akun dicocokkan hanya lewat NIP. Email tidak dipakai karena dapat diubah pemilik akun. |
| **Teknologi** | Keycloak, OpenID Connect dengan PKCE, Laravel Fortify. |
| **Lokasi kode** | `SiasnSsoClient`, `SsoSiasnController`, `EnsureTwoFactorForRole` |
| **Keluaran (output)** | Sesi login dan hak akses sesuai peran. |
| **Bila gagal** | Login ditolak dengan pesan, dan penolakan SSO dicatat. |
| **Lanjut ke** | Langkah 2 untuk admin, atau langkah 10 untuk pembaca. |

## Langkah 2. Menyiapkan master dan profil impor

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin membuka menu Referensi. |
| **Masukan (input)** | Jabatan pokok, jenjang, sumber angka, serta nama sheet dan huruf kolom Excel. |
| **Validasi** | Kode profil berupa huruf kecil, angka, garis bawah, atau tanda hubung, paling panjang 32.<br>Kolom instansi dan jabatan wajib ditentukan. |
| **Proses** | Aturan disimpan sebagai data. Bila susunan Excel berubah, cukup ubah profil tanpa mengubah program. |
| **Teknologi** | Laravel, Vue. |
| **Lokasi kode** | `JfMasterController`, `ImporProfilController` |
| **Keluaran (output)** | Data di `jf_jabatan_pokok`, `jf_jenjang`, `sumber_data`, dan `impor_profil`. |
| **Bila gagal** | Isian tidak sah ditolak dengan pesan per kolom. |
| **Lanjut ke** | Langkah 3. |

## Langkah 3. Mengunggah rekap Excel

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin memilih berkas dan profil, lalu menekan Pratinjau. |
| **Masukan (input)** | Berkas `.xlsx`. |
| **Validasi** | Jenis berkas harus xlsx dan paling besar 30 MB.<br>Profil harus milik instansi pembina yang boleh diakses pengguna. |
| **Proses** | Berkas disimpan sementara dengan nama acak 32 huruf, lalu dibaca pada langkah 4. |
| **Teknologi** | Laravel Storage. |
| **Lokasi kode** | `RekomendasiJfController::pratinjau` |
| **Keluaran (output)** | Pratinjau di layar. Belum ada data yang disimpan ke basis data. |
| **Bila gagal** | Berkas tidak dapat dibaca atau sheet tidak ada: dijawab 422 dengan pesan, dan berkas sementara dihapus. |
| **Lanjut ke** | Langkah 4. |

## Langkah 4. Membaca dan memeriksa isi Excel

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Berkas selesai diunggah. |
| **Masukan (input)** | Baris Excel sesuai profil. |
| **Validasi** | Baris judul dan baris kosong dilewati.<br>Jabatan harus ada di master.<br>Angka harus bilangan bulat 0 atau lebih.<br>Galat Excel seperti `#REF!` dan `#N/A` dianggap kosong.<br>Instansi dan jabatan yang muncul dua kali diberi peringatan. |
| **Proses** | Angka dibaca per blok sumber dan per jenjang. Nama instansi diseragamkan. Nomor dan tanggal surat dipisah bila satu sel memuat beberapa surat. |
| **Teknologi** | PhpSpreadsheet. |
| **Lokasi kode** | `RekomendasiJfImportService::baca` |
| **Keluaran (output)** | Ringkasan jumlah baris dan daftar peringatan bernomor baris. |
| **Bila gagal** | Baris bermasalah tidak menghentikan baris lain. Rumus yang belum dihitung Excel dilaporkan agar berkas disimpan ulang. |
| **Lanjut ke** | Langkah 5 setelah admin menyetujui pratinjau. |

## Langkah 5. Menyimpan angka berversi

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Admin menekan Impor. |
| **Masukan (input)** | Hasil baca dan nama berkas. |
| **Validasi** | Berkas sementara masih ada.<br>Angka yang sama dengan versi terakhir tidak disimpan lagi. |
| **Proses** | Semua baris disimpan dalam satu transaksi. Angka yang berubah menjadi versi baru dan versi lama tetap disimpan. |
| **Teknologi** | Eloquent, transaksi basis data. |
| **Lokasi kode** | `RekomendasiJfImportService::simpan`, `KebutuhanFaktaService` |
| **Keluaran (output)** | Data di `rekomendasi_jf`, `kebutuhan_fakta`, dan surat terkait, serta catatan impor. |
| **Bila gagal** | Transaksi dibatalkan utuh. Data sebelumnya tidak berubah. |
| **Lanjut ke** | Langkah 6. |

## Langkah 6. Memetakan nama instansi ke kode baku

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Ada nama instansi di Excel yang belum dikenal. |
| **Masukan (input)** | Nama dari Excel dan daftar referensi instansi. |
| **Validasi** | Kode harus berasal dari referensi baku. |
| **Proses** | Sistem mencoba mencocokkan nama yang sudah diseragamkan. Sisanya dipilih admin. |
| **Teknologi** | Laravel, salinan referensi dari Dashboard. |
| **Lokasi kode** | `InstansiAlias`, `AliasInstansiController` |
| **Keluaran (output)** | Pasangan nama dan kode instansi di `instansi_alias`. |
| **Bila gagal** | Nama belum dipetakan: tetap tampil, tetapi tidak dapat dibandingkan dengan Dashboard dan tidak dikirim. |
| **Lanjut ke** | Langkah 7. |

## Langkah 7. Mengambil bezetting dari Dashboard

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Jadwal harian pukul 02.30 dan 03.50, atau tombol tarik. |
| **Masukan (input)** | Kode instansi pembina, instansi, jabatan, jenjang, dan jumlah. |
| **Validasi** | Koneksi Dashboard aktif dan token punya izin baca.<br>Kode jabatan dan jenjang harus dikenal.<br>Penanda halaman harus maju. |
| **Proses** | Data diambil per halaman. PNS dan PPPK dijumlahkan. Salinan ditulis berversi, lalu totalnya dicocokkan dengan Dashboard. |
| **Teknologi** | Laravel HTTP Client, Scheduler. |
| **Lokasi kode** | `DashboardJfClient`, `DashboardJfSyncService` |
| **Keluaran (output)** | `bezetting_dashboard` dan versi baru di `kebutuhan_fakta`. Tidak ada NIP atau nama yang disalin. |
| **Bila gagal** | Dashboard mati: salinan lama tetap dipakai.<br>Kiriman kosong tidak mengubah angka menjadi nol.<br>Angka yang disamarkan disimpan sebagai kosong, bukan nol. |
| **Lanjut ke** | Langkah 8. |

## Langkah 8. Menentukan patokan kebutuhan

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Halaman Posisi Instansi dibuka. |
| **Masukan (input)** | Semua angka kebutuhan terbaru. |
| **Validasi** | Satu jabatan memakai satu sumber untuk semua jenjangnya.<br>Angka penetapan yang seluruhnya nol hanya dipakai bila statusnya memang ditetapkan. |
| **Proses** | Penetapan KemenPANRB dipakai lebih dulu. Bila tidak ada, dipakai rekomendasi BKN. Urutan ini tersimpan sebagai data. |
| **Teknologi** | PHP, Query Builder. |
| **Lokasi kode** | `PatokanJfService` |
| **Keluaran (output)** | Patokan per instansi, jabatan, dan jenjang, beserta nama sumbernya. |
| **Bila gagal** | Tidak ada sumber: instansi ditandai Tanpa patokan. |
| **Lanjut ke** | Langkah 9. |

## Langkah 9. Menghitung posisi instansi

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Patokan sudah ditentukan. |
| **Masukan (input)** | Patokan dan bezetting. |
| **Validasi** | Penghitungan dilakukan per jenjang.<br>Instansi yang belum ada di Dashboard memakai bezetting saat rekomendasi dan diberi tanda. |
| **Proses** | Kurang adalah patokan dikurangi bezetting bila hasilnya lebih dari nol. Bila ada angka yang disamarkan, kekurangannya ditulis belum pasti. |
| **Teknologi** | PHP Collection. |
| **Lokasi kode** | `PosisiInstansiService` |
| **Keluaran (output)** | Tahap (ditetapkan, sebagian, menunggu, atau belum) dan keisian (kurang, belum pasti, lebih, terpenuhi, bezetting belum ada, atau tanpa patokan). |
| **Bila gagal** | Data tidak lengkap: status dijelaskan, tidak dianggap nol. |
| **Lanjut ke** | Langkah 10. |

## Langkah 10. Menampilkan hasil

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengguna membuka Posisi Instansi atau memilih saringan. |
| **Masukan (input)** | Saringan jabatan, tahap, keisian, dan nama instansi. |
| **Validasi** | Operator instansi hanya melihat instansinya.<br>Pengguna pembina hanya melihat jabatan binaannya. |
| **Proses** | Hasil langkah 9 disaring dan diringkas. Riwayat 12 bulan disusun dari versi angka yang tersimpan. |
| **Teknologi** | Inertia, Vue, Chart.js. |
| **Lokasi kode** | `PosisiInstansiController` |
| **Keluaran (output)** | Kartu ringkasan, daftar instansi, rincian per jenjang, dan grafik riwayat. |
| **Bila gagal** | Belum ada data: halaman menampilkan keterangan kosong. |
| **Lanjut ke** | Langkah 11 atau 12. |

## Langkah 11. Mengunduh laporan

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Pengguna menekan Unduh. |
| **Masukan (input)** | Saringan yang sedang dipakai. |
| **Validasi** | Pembatasan hak akses sama dengan langkah 10. |
| **Proses** | Setiap jabatan pada setiap instansi menjadi satu baris. |
| **Teknologi** | Maatwebsite Excel. |
| **Lokasi kode** | `PosisiInstansiController::unduh` |
| **Keluaran (output)** | Berkas `posisi-instansi-jf-TANGGAL.xlsx`. |
| **Bila gagal** | Pengguna tanpa data pembina menerima 404. |
| **Lanjut ke** | Langkah 12. |

## Langkah 12. Mengirim ke Dashboard

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Rekomendasi atau kebutuhan berubah. Pengiriman diperiksa setiap menit. |
| **Masukan (input)** | Dataset `rekomendasi-jf` dan `kebutuhan-jf`. |
| **Validasi** | Kode instansi, jabatan, dan pembina harus lengkap.<br>Rekomendasi harus mempunyai status.<br>Angka yang berasal dari Dashboard tidak dikirim balik. |
| **Proses** | Hanya perubahan yang diambil. Data masuk kotak keluar dengan nomor versi, lalu dikirim paling banyak 500 baris. |
| **Teknologi** | Paket integrasi, HTTPS, token Bearer, `Idempotency-Key`. |
| **Lokasi kode** | `app/Integrasi/Sumber`, `Outbox`, `PusbinClient` |
| **Keluaran (output)** | Status kiriman dan alasan baris yang ditolak. |
| **Bila gagal** | Dicoba lagi setelah 1, 5, 15, 30, 60, 120, 240, dan 480 menit. Setelah 9 kali gagal, dicoba satu kali sehari. |
| **Lanjut ke** | Langkah 13. |

## Langkah 13. Mencocokkan dan menyimpan riwayat

<!-- lebar: 22,78 -->
| Unsur | Rincian |
|---|---|
| **Pemicu** | Jadwal harian pukul 05.00. |
| **Masukan (input)** | Jumlah terkirim dan jumlah diterima Dashboard. |
| **Validasi** | Rentang waktu kedua sisi disamakan. |
| **Proses** | Angka dibandingkan per dataset. Log lama dihapus pukul 03.15. |
| **Teknologi** | Laravel Scheduler, HTTP Client. |
| **Lokasi kode** | `integrasi:rekonsiliasi`, `integrasi:pangkas-log` |
| **Keluaran (output)** | Status cocok atau selisih di menu Integrasi. Ini akhir alur. |
| **Bila gagal** | Selisih ditandai agar admin mengirim ulang. |
| **Lanjut ke** | Selesai. |

# 5. Menu untuk semua pegawai

Menu ABK, usulan, penetapan, formasi, dan peringatan per unit adalah rancangan awal untuk semua pegawai. Menu ini disembunyikan karena cakupan aplikasi sekarang hanya JF Manajemen ASN. Administrator dapat menampilkannya kembali dari bagian bawah menu samping.

Asisten AI berada di kelompok menu ini. Cara kerjanya:

1. Pengguna meminta draf atau analisis. Batasnya 6 kali per menit dan 100 kali per hari.
2. Sistem mencari hasil lama. Bila ada, hasil itu ditampilkan tanpa memanggil AI lagi.
3. Bila belum ada, permintaan dikirim ke Gemini. Beberapa kunci dipakai bergiliran.
4. Jawaban disimpan di `ai_riwayat` dan ditampilkan sebagai saran. Tidak ada data yang berubah otomatis.

# 6. Rekap validasi dan jawaban sistem

<!-- lebar: 32,34,34 -->
**Tabel. Pemeriksaan penting**
| Pemeriksaan | Aturan | Akibat bila tidak sesuai |
|---|---|---|
| Berkas rekap | xlsx, paling besar 30 MB | Unggahan ditolak |
| Angka kebutuhan | Bilangan bulat 0 atau lebih | Sel diabaikan dan diberi peringatan |
| Jabatan | Ada di master | Baris dilewati dan dilaporkan |
| Jenjang | Berlaku untuk jabatan itu | Angka diabaikan |
| Kode instansi | Ada di referensi baku | Tidak dibandingkan dan tidak dikirim |
| Angka tersamar | 1 sampai 4 orang | Ditulis belum pasti |
| Hak akses | Sesuai peran dan instansi | Dijawab 403 atau data tidak tampil |

# 7. Keamanan

- **Data pribadi:** NIP dan nama pejabat JF tidak disalin dari Dashboard. NIP hanya disimpan untuk akun login.
- **Daftar pegawai JF:** dibaca langsung dari Dashboard dan tidak disimpan. Siapa yang membuka tercatat.
- **Token Dashboard:** disimpan tersandi dan tidak ditampilkan lagi.
- **Peran:** admin, verifikator BKN, validator KemenPANRB, operator instansi, pimpinan, dan pembina.
- **Jejak:** perubahan data dan login dicatat.
- **Batas laju:** login, AI, daftar pegawai, dan pencarian dibatasi.

# 8. Tugas otomatis

<!-- lebar: 20,42,38 -->
**Tabel. Jadwal tugas**
| Waktu | Tugas | Tujuan |
|---|---|---|
| Setiap menit | `integrasi:kirim` | Mengirim kotak keluar |
| 02.00 | `integrasi:sinkron-referensi` | Menyalin kode baku |
| 02.30 | `jf:tarik-dashboard` | Bezetting berversi untuk riwayat |
| 03.45 | `integrasi:tarik-rekap` | Rekap ujian dan pembinaan |
| 03.50 dan 03.55 | `integrasi:tarik-rekap` bezetting, pensiun | Bezetting kini dan perkiraan pensiun |
| 04.00 dan 04.05 | `referensi:tautkan`, `integrasi:tarik-unit` | Menautkan kode dan angka per unit |
| 05.00 | `integrasi:rekonsiliasi` | Mencocokkan kiriman |
| 06.00 | `peringatan:deteksi` | Peringatan dini |
| 23.30 | `kebutuhan:snapshot` | Rekam jejak bulanan |

Server harus menjalankan `schedule:run` setiap menit dan pekerja antrean `queue:work`.

# 9. Keterbatasan dan hal yang perlu dilengkapi

- **Kesegaran data:** angka terisi mengikuti tarikan harian, bukan perubahan detik itu juga.
- **Ketergantungan:** ketepatan bezetting bergantung pada sinkron SIASN di Dashboard.
- **Angka tersamar:** kekurangan pada instansi dengan 1 sampai 4 pejabat per sel tidak dapat dipastikan.
- **Pemetaan instansi:** nama yang belum dipetakan perlu diselesaikan admin sebelum data lengkap.
- **Perlu dilengkapi tim:** alamat dan ukuran server, tata cara pemulihan, dan masa simpan.
