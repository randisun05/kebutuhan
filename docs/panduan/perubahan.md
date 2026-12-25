---
judul: Apa yang baru
ringkas: Catatan perubahan aplikasi per versi.
bagian: Bantuan
urutan: 99
peran: [semua]
menu: []
---

Halaman ini mencatat perubahan aplikasi. Membuka halaman ini menandai pembaruan sebagai sudah dibaca.

## v1.21.0 — 2026-12-25

- **Berubah:** menu yang tampil kini hanya untuk **JF Manajemen ASN**, dan halaman pertama setelah masuk adalah [Posisi Instansi](/panduan/12-posisi-instansi). Menu untuk semua pegawai (ABK, usulan, penetapan, formasi, proyeksi, monitoring unit, laporan) beserta panduan dan peringatannya disembunyikan. **Datanya tidak dihapus.**
- Administrator dapat menampilkannya lagi lewat tombol **Tampilkan menu semua pegawai** di bawah menu samping (lihat [Administrasi sistem](/panduan/16-administrasi)).
- Peringatan kekurangan JF kini membuka Posisi Instansi.

## v1.20.0 — 2026-12-25

- **Baru:** menu [Posisi Instansi JF](/panduan/12-posisi-instansi). Satu halaman untuk melihat tahap penetapan, keterisian, kekurangan, dan kelebihan tiap instansi, dengan rincian per jenjang, grafik 12 bulan, dan unduhan Excel.
- **Berubah:** perbandingan dengan Dashboard di Monitoring, Dashboard, dan Peringatan Dini kini memakai **penetapan KemenPANRB** lebih dulu, lalu rekomendasi BKN bila belum ditetapkan. Sebelumnya rekomendasi BKN yang didahulukan, sehingga jumlah kekurangan dapat berubah.
- **Baru:** isian **Urutan patokan** pada sumber angka di Master JF & Sumber.

## v1.19.2 — 2026-12-25

- **Baru:** [Tutorial lengkap](/panduan/00-tutorial) bergambar, satu contoh dari menambah unit kerja sampai formasi terisi.
- **Baru:** paket uji coba untuk penguji dan pelatihan (lihat [Administrasi sistem](/panduan/16-administrasi)).
- Waktu salinan di **Padanan Unit SIASN** kini tampil sebagai tanggal dan jam biasa, dan keterangan di form unit kerja tidak lagi menyebut fitur yang sudah dihapus.
- Panduan **Pengisian Formasi** diperbarui: angka existing berasal dari Dashboard, bukan dari input pegawai.

## v1.19.1 — 2026-12-25

- **Perbaikan:** bila jumlah **Rekomendasi BKN**, **Ditetapkan**, atau **Terisi** melebihi batas, aplikasi kini menampilkan alasannya. Sebelumnya isian ditolak tanpa penjelasan, terutama di **Pengisian Formasi**.
- **Perbaikan:** pesan hasil yang sama kini tetap muncul bila tindakannya diulang.
- **Perbaikan:** memproses banyak usulan dalam satu menit tidak lagi membuat deteksi peringatan atau halaman lain ikut tertolak.

## v1.19.0 — 2026-12-24

- **Menyambungkan ke Dashboard cukup satu tombol.** Di menu **Integrasi**, tempel alamat dan token dari Dashboard, lalu klik **Sambungkan**. Pemeriksaan izin, penyamaan daftar acuan, pengiriman, pengambilan, dan pencocokan jumlah berjalan berurutan; bila gagal, layar menuliskan apa yang harus dilakukan.
- Status Integrasi kini menampilkan satu keadaan: **Lancar**, **Perlu tindakan**, atau **Terputus**. Gangguan yang pulih sendiri tidak lagi dihitung sebagai tindakan.

## v1.18.1 — 2026-12-24

- Bila **alias instansi dilepas atau dipindah** sehingga sebuah instansi tidak punya alias lagi, angka kebutuhan dan rekomendasinya kini ikut ditarik dari Dashboard. Sebelumnya data lama tertinggal di sana. Bila aliasnya ditautkan kembali, datanya terkirim lagi.

## v1.18.0 — 2026-12-24

- **Jam dan tanggal mengikuti WIB.** Tanggal di laporan dan nama berkas unduhan, tahun dan bulan berjalan, serta semua jadwal otomatis kini memakai WIB. Sebelumnya jadwal berjalan 7 jam lebih lambat dari yang tertulis: tarik bezetting "02.30" sebenarnya berjalan pukul 09.30 WIB, dan deteksi peringatan "pagi" berjalan pukul 13.00 WIB. Data yang tersimpan tidak berubah.
- Waktu di **Status Integrasi**, kartu *Dari ekosistem*, dan **Padanan unit** tidak lagi meleset 7 jam.
- Kiriman ke Dashboard yang gagal 9 kali **tidak lagi berhenti**: dicoba sekali sehari sampai berhasil, dengan keterangan *periksa penyebabnya*.
- **Rekonsiliasi harian** membandingkan 30 hari terakhir pada kedua sisi, sehingga tidak lagi memberi peringatan selisih padahal data cocok. Peringatan lama hilang sendiri setelah rekonsiliasi berikutnya cocok.

## v1.17.5 — 2026-12-24

- **Angka rekap yang disamarkan Dashboard tidak lagi tampil sebagai 0.** Bila Dashboard menyembunyikan angka kecil, kartu *Uji kompetensi dan pembinaan*, kartu *Dari ekosistem*, dan kolom *Konteks Dashboard* menulis **disamarkan**, atau **≥ angka** bila sebagian periode saja yang disamarkan. Persentase kelulusan tidak ditampilkan karena tidak bisa dihitung. Rekap lama dikosongkan dan terisi lagi pada penyalinan berikutnya.
- Kiriman kebutuhan ke Dashboard ikut diperbarui otomatis bila **alias instansi dilepas atau dipindah**. Dua alias untuk satu instansi kini mengirim satu rekomendasi (yang terakhir diubah).
- Penarikan **JF per unit kerja** tidak lagi menyimpan 0 untuk angka kecil yang disamarkan. Bila klien SIMONKEB belum punya izin `jf-agregat-unit` di Dashboard, penarikan instansi itu gagal dengan pesan yang jelas dan salinan lama tetap dipakai.

## v1.17.4 — 2026-12-19

- **Lanjutan → Outbox**: kiriman berstatus *sebagian* atau *gagal* kini punya tombol **Tandai selesai**. Isi alasannya (wajib, minimal 10 huruf) lalu konfirmasi. Baris tidak dihapus, statusnya tidak berubah, dan tidak dikirim ulang. Baris yang ditandai tidak lagi dihitung di lencana merah, di Status Integrasi, maupun di peringatan pengecekan integrasi. Alasan, pelaku, dan waktunya tersimpan; filter status **ditandai selesai** menampilkannya. Kirim ulang membuka kembali baris itu.

## v1.17.3 — 2026-12-19

- Form **Jabatan** menolak ID jabatan SIASN yang sudah dipakai jabatan lain, dengan pesan yang menyebut jabatan pemakainya (ID kosong tetap boleh banyak).

## v1.17.2 — 2026-12-19

- **Jabatan KEB ditautkan per jenjang ke jabatan SIASN** (`referensi:tautkan-jabatan`, hanya yang namanya pasti sama). Posisi dengan unit dipadankan tetapi jabatan belum bertaut tampil *belum ada data*, bukan 0; Status Integrasi menghitung jabatan yang belum bertaut.

## v1.17.1 — 2026-12-19

- **Status Integrasi** memberi peringatan bila rekap ujikom atau pembinaan dari Dashboard sudah lebih dari 3 hari (dapat diatur) tidak diperbarui; lampu menjadi kuning.

## v1.17.0 — 2026-12-06

- **Tidak ada lagi data per orang di SIMONKEB.** Dihapus: menu Data Pegawai (input manual, impor Excel, template, riwayat), Kualitas Data, Histori Existing, Integrasi SIASN (sinkron per orang), serta *Pegawai lokal (lama)*.
- Peringatan dini *data usang*, *pensiun mendatang*, *kualitas data rendah*, *tidak bergerak*, *sinkron SIASN gagal*, dan *peta SIASN* dihapus; yang berbasis agregat tetap ada.
- **Analitik** hanya memuat tren, peta panas, komposisi per jenis jabatan, dan pensiun per tahun dari agregat Dashboard. Pergerakan, usia, golongan, pendidikan, dan status pegawai dihapus.
- **Laporan**: laporan *Pensiun* kini agregat instansi per jabatan dan tahun dari Dashboard; laporan *tidak bergerak* dihapus.
- **Proyeksi** tidak lagi menghitung pensiun per orang; existing diambil dari agregat Dashboard per unit.
- Layar **Anjab/ABK**, **Unit Kerja**, **Instansi**, dan **Pengisian Formasi** memakai agregat Dashboard (bukan daftar pegawai). Unit yang belum dipadankan tampil *belum ada data*, bukan 0.

## v1.16.0 — 2026-12-06

- Monitoring dapat memakai **agregat Dashboard per unit** sebagai existing (`php artisan eksisting:sumber dashboard`); unit yang belum dipadankan tampil *belum ada data existing*, bukan 0.
- Menu **Padanan Unit SIASN**: memasangkan unit kerja menurut Dashboard (agregat JF per unit, disalin malam hari) dengan unit kerja KEB; usulan dari kemiripan nama hanya saran dan perubahan tercatat di Log Audit.
- Menu **Eksisting JF (dari Dashboard)** di sidebar menggantikan *Data Pegawai (Existing)* sebagai pintu utama eksisting JF; halaman pegawai lama tetap terbuka (*Pegawai lokal (lama)*) selama peralihan.
- **Jalur JF lama dihapus**: sinkron API pembina BKN, salinan database ujikom, dan tabel pegawai JF lama (berisi NIP dan nama) tidak ada lagi, beserta saklarnya di menu Integrasi. Data JF kini hanya dari Dashboard (agregat, dan daftar yang dibaca tanpa disalin).
- **Kebutuhan vs bezetting Dashboard tingkat instansi** di Monitoring instansi, Dashboard KEB, dan aturan Peringatan dini baru *Bezetting JF Dashboard di bawah kebutuhan instansi*. Sel disamarkan tidak dihitung nol; instansi tanpa data tampil "belum ada data".
- Halaman **Monitoring** per instansi menampilkan **proyeksi pensiun JF agregat** dari Dashboard.
- Halaman **Daftar pegawai JF MASN** per instansi, diambil langsung dari Dashboard (tanpa salinan di SIMONKEB) dan tercatat di Log Audit.
- Halaman **Monitoring** per instansi menampilkan **bezetting JF agregat dari Dashboard**; angka yang disamarkan tampil "<5" dan total ditandai minimal.
- Instansi yang **dinonaktifkan** tidak lagi ikut angka Dashboard, Monitoring, Laporan, Histori, dan daftar data. Datanya tidak dihapus (arsip).
- Administrator server dapat memuat **daftar instansi dari referensi Dashboard** dengan `php artisan referensi:impor-instansi` (ID Instansi SIASN terisi otomatis) dan menonaktifkan instansi contoh dengan opsi `--arsip=KODE`. Data instansi contoh tidak dihapus.

## v1.15.0 — 2026-12-05

- **Dashboard** menampilkan kartu **Dari ekosistem** (rekap uji kompetensi dan pembinaan dari Dashboard PUSBIN).
- **ID Instansi SIASN** (form Instansi) dan **ID jabatan SIASN** jabatan fungsional (form Jabatan) kini dipilih dari referensi Dashboard dengan pencarian, bukan diketik bebas.
- Menu **Integrasi** membuka **Status Integrasi** (lampu dan daftar "Perlu tindakan" berbahasa biasa). Pengaturan teknis (koneksi, dataset, outbox, referensi, log) pindah ke tombol **Lanjutan**.

## v1.14.0 — 2026-12-04

- Administrator server dapat mengisi **ID Instansi SIASN** yang masih kosong dari referensi Dashboard dengan perintah `php artisan referensi:isi-id-instansi` (hanya yang namanya cocok pasti).

## v1.13.0 — 2026-12-04

- Pada formulir **Data Pegawai**, nama, instansi, dan jabatan pegawai **JF** mengikuti Dashboard dan dikunci. Pegawai non-JF tetap diisi manual.
- **Impor Excel** dan **sinkron SIASN** tidak mengubah kolom yang terkunci, dan melaporkan baris yang dilewati.

## v1.12.0 — 2026-12-03

- Formulir **Data Pegawai** dapat mengisi nama, jabatan, dan instansi dari **NIP** lewat Dashboard. NIP yang tidak ditemukan tetap bisa diisi manual dan ditandai **perlu diverifikasi**.

## v1.11.0 — 2026-12-03

- Halaman **Monitoring** per instansi menampilkan rekap **uji kompetensi dan pembinaan** instansi itu dari Dashboard (informasi saja, tidak mengubah hitungan kebutuhan).

## v1.10.4 — 2026-11-30

- Bila Dashboard menjawab **konflik kunci idempoten** (*HTTP 409*: kunci kiriman yang sama pernah dipakai untuk isi berbeda), kiriman di tab **Outbox** langsung berstatus **ditolak** dan tidak dicoba ulang. **Kirim ulang** mengirimnya dengan kunci baru.

## v1.10.3 — 2026-11-30

- Kiriman ke Dashboard yang gagal karena token salah atau kedaluwarsa, atau izin belum diberikan (*HTTP 401/403*), kini berstatus **gagal** dan dicoba ulang otomatis dengan jeda bertahap. Kiriman tidak lagi langsung **ditolak**, jadi setelah token atau izin dibetulkan data terkirim sendiri tanpa **Kirim ulang**.

## v1.10.2 — 2026-11-30

- **Tautkan otomatis** (menu Integrasi, juga berjalan setiap malam) kini memetakan alias instansi yang sudah berkode baku ke referensi instansi BKN berkode sama. Instansi seperti *Pemerintah Kab. Kepulauan Mentawai* atau *Kejaksaan Republik Indonesia* tidak lagi berlabel **belum dipetakan** di halaman **Perbandingan Kebutuhan JF**, dan kolom pegawai/ABK SIMONKEB-nya ikut terisi.

## v1.10.1 — 2026-11-30

- **Bezetting dari Dashboard** kini mengikuti Dashboard lebih rapat: angka yang tidak ada lagi di Dashboard dicatat 0 sebagai versi baru (riwayat tetap ada), dan setiap tarikan membandingkan total salinan dengan total Dashboard per jabatan × jenjang.
- Halaman **Rekomendasi JF MASN** dan **Perbandingan Kebutuhan JF** menampilkan tanggal salinan bezetting dari Dashboard, dengan tanda kuning bila salinan berumur 2 hari atau lebih atau tarikan terakhir gagal.
- Tab **Koneksi** di menu Integrasi menampilkan catatan tarikan bezetting terakhir: angka yang dinolkan, baris tak cocok, selisih total, dan galat.

## v1.10.0 — 2026-11-30

- **Integrasi** (menu baru, khusus administrator) dengan tab **Koneksi**, **Dataset kirim**, **Outbox**, **Referensi**, serta **Log & pengaturan**: alamat, token, dan batas waktu koneksi ke **Dashboard (PUSBIN)** diatur dari layar dan dapat diuji; kiriman data dipantau dan dapat dikirim ulang; referensi baku disalin dari Dashboard setiap malam dan nama instansi yang belum cocok diusulkan ke sana; log panggilan disimpan sesuai retensi (bawaan 90 hari). Token disimpan terenkripsi dan tidak ditampilkan lagi. Pengaturan `DASHBOARD_JF_*` di `.env` tidak dipakai lagi, dan nilai lama disalin otomatis saat pembaruan.
- **Kode referensi baku**: jabatan pokok, jenjang, instansi pembina, sumber kebutuhan, dan alias instansi kini memiliki **kode baku** yang sama dengan Dashboard (kolom baru di **Master JF & Sumber** dan **Alias Instansi**), lengkap dengan status verifikasi. Master bawaan BKN langsung terisi. Ringkasan kelengkapan dan tombol **Tautkan otomatis** ada di menu Integrasi.
- **Kirim ke Dashboard**: rekomendasi (status dan surat) serta angka kebutuhan JF dikirim ke Dashboard secara berkala, dengan rekonsiliasi harian. Sumber mana yang dikirim diatur dengan isian baru **Kirim angka sumber ini ke Dashboard** di Master JF & Sumber. Impor ulang Excel tidak lagi mengganti surat yang isinya tidak berubah.
- **Konteks Dashboard** di Perbandingan Kebutuhan JF: kolom *Lulus ukom* dan *Pembinaan* per instansi dari rekap Dashboard (disalin setiap malam), sebagai konteks tanpa mengubah angka kebutuhan.
- Saklar **Sinkron JF lama aktif** di menu Integrasi untuk menghentikan jalur JF lama (API pembina BKN dan salinan database ujikom) setelah data JF dari Dashboard berjalan stabil. Bawaannya tetap aktif.
- **Bezetting dari Dashboard** kini mengikuti API Dashboard yang baru: dicocokkan lewat kode baku instansi, jabatan, dan jenjang (bukan nama), PNS dan PPPK dijumlahkan, dan baris yang belum terpetakan dilaporkan. Jam tarik harian diatur di menu Integrasi (bawaan 02.30); penarikan berjalan selama koneksi Dashboard dan sumber **Bezetting Dashboard** sama-sama aktif. Saklar jadwal di `.env` dihapus.

## v1.9.0 — 2026-11-28

- **Perbandingan Kebutuhan JF** (menu baru, juga untuk Operator Instansi Pembina): rekomendasi BKN, penetapan KemenPANRB, bezetting, ABK SIMONKEB, dan jumlah pegawai SIMONKEB ditampilkan **berdampingan** sebagai referensi, tanpa saling mengunci. Angka yang berjauhan (ambang dapat diatur) diberi warna; nilai kosong berarti belum ada data, bukan nol. Rincian per jenjang dan per unit kerja tersedia di halaman detail.
- **Sumber pembanding langsung**: sumber ber-adapter ABK dan Pegawai dihitung langsung dari data SIMONKEB lewat kaitan jabatan ke JF, tanpa impor.
- **API Dashboard disiapkan**: perintah `jf:tarik-dashboard` menarik bezetting dari API Dashboard ke fakta berversi. Alamat, token, dan nama field diatur lewat `.env` (lihat `docs/API-DASHBOARD.md`); sumber **Bezetting Dashboard** nonaktif sampai dihubungkan.

## v1.8.0 — 2026-11-27

- **Rekomendasi JF MASN** (menu baru): rekomendasi BKN dan penetapan KemenPANRB per instansi × jabatan pokok × jenjang, diimpor dari Excel rekap tim data dengan **pratinjau**, perhitungan ulang lowongan, dan penguraian banyak surat per sel. Angka disimpan **berversi** (riwayat perubahan terlihat) dan kolom sumber mengikuti daftar sumber.
- **Banyak instansi pembina**: BKN adalah pembina JF SDM Aparatur, dan pembina lain dapat ditambahkan dengan metode yang sama. Peran baru **Operator Instansi Pembina** hanya mengakses data instansi pembinanya (rekomendasi, master JF, sumber, dan profil impor miliknya); modul operasional lain tertutup untuknya. Banyak pengguna boleh berbagi satu pembina.
- **Wawasan rekomendasi JF**: panel instansi sasaran penataan, jalur karier tersumbat, peluang pendampingan, antrean menunggu penetapan, dan pola penetapan dibanding rekomendasi, dengan unduh Excel dan ambang yang dapat diatur.
- **Kaitan jabatan ke JF MASN**: jabatan fungsional dapat dikaitkan ke jabatan pokok dan jenjang JF (opsional) di form Jabatan.
- **Data awal BKN**: `BknStarterSeeder` (aman di produksi) menyiapkan master BKN, referensi instansi, dan angka dari Excel rekap.
- **Dinamis dan dapat dikelola** (menu Referensi: **Master JF & Sumber**, **Alias Instansi**, **Profil Impor**): jabatan pokok, jenjang, sumber angka, nama alias instansi, dan tata letak kolom Excel adalah data dengan tambah/ubah/hapus, bukan kode. Perubahan susunan Excel atau JF/jenjang/sumber baru tidak memerlukan perubahan aplikasi.

## v1.7.1 — 2026-11-08

- **Perbaikan:** pada form **Tambah Unit Kerja**, **Tambah Pegawai**, dan **Tambah ABK** yang dibuka tanpa instansi terpilih, pilihan **Instansi** tidak lagi hilang setelah daftar unit/jabatan dimuat ulang.
- **Pesan kesalahan isian** (misalnya "Nama wajib diisi", "Kode sudah digunakan") kini tampil dalam Bahasa Indonesia.
- Bila login gagal terlalu sering, layar kini menampilkan pesan "Terlalu banyak percobaan masuk" beserta lama menunggu (sebelumnya hanya halaman galat 429).
- Mengubah unit kerja lewat integrasi tanpa mengirim unit induk tidak lagi menimbulkan galat.

## v1.7.0 — 2026-11-07

- **Isi massal lebih aman**: ada **pratinjau** sebelum menulis dan tombol **Batalkan pengisian terakhir**.
- **Persetujuan administrator** (opsional per instansi) untuk isian kebutuhan sementara oleh operator.
- Laporan baru **Perbandingan kebutuhan sementara dengan hasil ABK**.
- Impor Excel: sel jumlah yang kosong kini dilaporkan dengan pesan yang jelas.
- Notifikasi sukses dan info kini berupa **toast kecil** di pojok layar, tidak lagi menutupi halaman.
- **Kualitas Data**: daftar lengkap dengan halaman, filter unit kerja, dan unduh Excel.
- **Pemetaan jabatan SIASN**: pencarian, filter *belum dipetakan*, dan saran berdasarkan kemiripan nama.
- **Peringatan Dini**: tampilan *Ringkas per unit*, serta dua jenis baru: *Jabatan/unor SIASN belum dipetakan* dan *Kualitas data existing rendah*.
- **Pemetaan unor SIASN** lewat antarmuka (halaman Integrasi SIASN), dan **laporan hasil sinkron** SIASN berupa notifikasi.
- Pemantauan produksi: endpoint `/health` dan panduan deploy untuk administrator server (`docs/DEPLOY.md`).

## v1.6.0 — 2026-11-06

- **Dua jalur kebutuhan per instansi**: *Standar (ABK)* dan *Manual dari existing* (kebutuhan sementara). Diatur administrator di Ubah Instansi.
- **Isi dari existing**: menyalin jumlah pegawai aktif menjadi kebutuhan sementara untuk seluruh instansi atau satu unit, tanpa menimpa posisi yang sudah punya ABK final atau isian.
- **Impor Excel kebutuhan sementara** beserta template.
- Peringatan *ABK belum ada atau kedaluwarsa* tidak lagi dibuat untuk instansi berjalur manual.
- **Isi dari formasi yang ditetapkan**: kebutuhan sementara dapat diisi dari total jumlah ditetapkan pada usulan berstatus ditetapkan, selain dari existing.
- **Pemetaan jabatan SIASN**: jabatan SIASN yang belum punya padanan dicatat saat sinkron dan dapat dipetakan administrator di halaman Integrasi SIASN.
- **Kualitas Data** (menu baru): pemeriksaan otomatis data pegawai aktif (NIP, tanggal lahir, melewati pensiun, unit/jabatan nonaktif, data ganda, dan lainnya).

## v1.5.0 — 2026-10-28

- **Kebutuhan sementara**: posisi yang belum punya ABK final dapat diberi angka kebutuhan sementara (halaman rincian unit di Monitoring), sehingga monitoring, usulan, proyeksi, dan redistribusi tetap terhitung. Otomatis digantikan hasil ABK setelah difinalkan.
- **Tarik dari ABK** kini memakai ABK yang berlaku untuk tahun usulan dan mengurangkan formasi yang sudah ditetapkan tetapi belum terisi serta usulan lain yang sedang diproses, sehingga tidak ada usulan ganda. Opsi **kurangi dengan redistribusi** dari unit gemuk.
- Halaman usulan menampilkan **saran sistem** per jabatan dan kartu **Pemeriksaan terhadap kebutuhan** (melebihi saran, tanpa dasar, kesiapan ABK) untuk operator, BKN, dan KemenPANRB. Hanya penanda, tidak memblokir.
- **Pegawai dapat ditautkan ke formasi** yang ditetapkan; jumlah terisi di Pengisian Formasi bertambah otomatis.
- **Kesiapan ABK** per instansi di halaman monitoring.
- **Justifikasi AI** untuk usulan kebutuhan.

## v1.4.0 — 2026-10-07

- **Asisten AI** (Google Gemini): tombol **Buat draf** di form ABK mengisi uraian tugas dan informasi jabatan, kartu **Analisis AI** di monitoring per instansi, dan tombol **Saran AI** di Peringatan Dini.
- Hasil AI **disimpan di riwayat** dan dipakai lagi untuk permintaan yang sama; AI hanya dipanggil ulang lewat tombol **Buat ulang**.
- Administrator dapat memasang sampai 5 API key Gemini yang dipakai bergiliran; key yang kuotanya habis dilewati otomatis. Lihat [Asisten AI](/panduan/17-asisten-ai).

## v1.3.1 — 2026-09-28

- **Keamanan:** login SSO SIASN kini hanya mencocokkan akun berdasarkan **NIP** (email tidak lagi dipakai). Pastikan NIP semua pengguna SSO sudah terisi.
- **Keamanan:** filter unit kerja pada Histori, Laporan, Proyeksi, Data Pegawai, dan ABK kini hanya menerima unit milik instansi yang dipilih.
- Login email + password dapat dinyalakan/dimatikan administrator; bila dimatikan, form login manual dan lupa password tidak tampil.

## v1.3.0 — 2026-09-26

- **Panduan pengguna** di dalam aplikasi: tombol **Bantuan** di setiap halaman membuka bagian panduan yang sesuai, pencarian, unduh PDF, dan pemberitahuan "Apa yang baru".
- Tabel peran, akses menu, status & aksi usulan, jenis peringatan, ambang batas, jenis laporan, dan rumus ABK di panduan kini dibangkitkan otomatis dari aplikasi.

## v1.2.0 — 2026-09-25

- **Login SSO SIASN** untuk admin dan operator instansi.
- **Histori Existing**: rekam jejak bulanan, log perubahan, dan analisis unit/jabatan yang **tidak bergerak** dalam 1–24 bulan.
- **Peringatan Dini** dengan 10 jenis peringatan, tindak lanjut, dan penutupan otomatis.
- **Pusat Laporan** (9 jenis, Excel & PDF) dan **Dashboard Data** (tren, peta panas, komposisi pegawai).

## v1.1.0 — 2026-09-25

- **Integrasi SIASN**: sinkron unor dan data utama PNS.
- **Manajemen organisasi**: unit aktif/nonaktif, impor Excel, peta jabatan; riwayat mutasi pegawai.
- **Manajemen ABK lengkap**: informasi jabatan, volume per periode, ABK per tahun, salin tahun, impor/ekspor, PDF, efektivitas unit.
- **Proyeksi 5 tahun** dan **redistribusi pegawai**.
- Usulan: prioritas, estimasi anggaran, pengisian formasi, PDF penetapan, notifikasi.
- Keamanan: reset password, 2FA, log audit.

## v1.0.0 — 2026-09-24

- Rilis awal: data master, Anjab/ABK, usulan → verifikasi BKN → penetapan KemenPANRB, dan monitoring real-time kebutuhan vs existing.
