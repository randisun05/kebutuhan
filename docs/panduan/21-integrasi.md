---
judul: Integrasi dengan Dashboard
ringkas: Mengatur koneksi SIMONKEB ke Dashboard (PUSBIN), kiriman data, referensi baku, jadwal tarik bezetting, dan log panggilan.
bagian: Administrasi
urutan: 61
peran: [admin]
menu: [/integrasi]
---

SIMONKEB adalah bagian dari ekosistem aplikasi Dit. JF MASN. Pertukaran data antar-aplikasi berjalan lewat satu pusat, yaitu **Dashboard (PUSBIN)**: SIMONKEB menarik bezetting JF dan referensi baku dari Dashboard, dan mengirim datanya ke sana. Menu **Integrasi** hanya untuk administrator dan memiliki lima tab.

## Menyambungkan ke Dashboard

1. Di Dashboard, buka menu **Peta Integrasi**, cari SIMONKEB, klik **Siapkan**, lalu salin alamat dan tokennya.
2. Di SIMONKEB, buka menu **Integrasi**, tempel alamat dan token, lalu klik **Sambungkan**.

Sisanya berjalan sendiri dan kemajuannya tampil di layar: memeriksa alamat dan izin, menyamakan daftar acuan, mengirim data, mengambil data, dan mencocokkan jumlah. Bila ada langkah yang gagal, prosesnya berhenti dan menuliskan apa yang harus dilakukan; perbaiki, lalu klik **Sambungkan** lagi. Sambungan lama tidak berubah bila isian baru ternyata salah. Tombol ini aman diklik berulang.

## Status Integrasi

Bagian atas menu **Integrasi** menampilkan satu keadaan:

| Keadaan | Artinya |
| --- | --- |
| **Lancar** | Data terkirim dan terambil otomatis. Tidak ada yang perlu dikerjakan. |
| **Perlu tindakan** | Tersambung, tetapi ada hal yang menunggu Anda. Daftarnya ada di bawahnya. |
| **Terputus** | Dashboard tidak bisa dihubungi atau token ditolak. Data tetap tersimpan dan dikirim setelah tersambung. |

Gangguan yang pulih sendiri tidak mengubah keadaan menjadi *Perlu tindakan*. Bila rekap ujikom atau pembinaan dari Dashboard lebih lama dari batas hari (bawaan 3, pengaturan `integrasi.rekap_batas_hari`), muncul peringatan "terakhir diperbarui N hari lalu".

Pengaturan di bawah ini ada pada tombol **Lanjutan** (alamat `/integrasi/lanjutan`), hanya untuk administrator teknis, dan **tidak perlu dibuka** pada penyambungan biasa.

## Koneksi

1. Minta token ke administrator Dashboard. Token dibuat di menu **Manajemen API** Dashboard (satu token untuk SIMONKEB per lingkungan) dan hanya tampil sekali.
2. Isi:
   - **Alamat dasar DSB**: alamat Dashboard saja, misalnya `https://dashboard.example.go.id`, tanpa `/api/v1`.
   - **Token**: tempel token dari Dashboard. Token disimpan terenkripsi dan **tidak ditampilkan lagi**. Untuk menggantinya, isi token baru; bila kolom dikosongkan, token lama tetap dipakai.
   - **Timeout**: berapa detik SIMONKEB menunggu jawaban (1–120).
   - **Aktif**: matikan untuk menghentikan semua panggilan ke Dashboard tanpa menghapus pengaturan.
3. Klik **Simpan**, lalu **Uji koneksi**. Bila berhasil, muncul nama klien SIMONKEB di Dashboard beserta dataset yang boleh dikirim.

Bila uji koneksi gagal: *HTTP 401/403* berarti token salah atau kedaluwarsa, atau IP server belum diizinkan di Dashboard; *HTTP 404* berarti alamat dasar salah; *tidak terjangkau* berarti server Dashboard tidak dapat dihubungi dari server SIMONKEB.

Di tab yang sama, isian **Tarik bezetting JF dari Dashboard setiap hari pukul** (bawaan 02.30 WIB) menentukan jam penarikan bezetting otomatis (lihat bagian *Bezetting dari Dashboard* di bawah).

Jalur lama pengambilan data JF (sinkron API instansi pembina BKN dan salinan database ujikom) sudah **dihapus**, termasuk saklarnya. SIMONKEB tidak lagi menyimpan data pribadi ASN (NIP dan nama) dari jalur JF. Data JF berasal dari Dashboard: agregat bezetting dan pensiun, serta daftar pegawai JF yang dibaca langsung (tanpa disalin) di menu *Daftar pegawai JF*.

## Menautkan jabatan KEB ke jabatan SIASN (satu jabatan per jenjang)

Existing per unit dari Dashboard dicocokkan lewat **ID jabatan SIASN**, yang berlaku per jenjang (mis. "Analis Sumber Daya Manusia Aparatur Ahli Muda"). Karena itu satu jabatan KEB mewakili satu jabatan **dan** jenjang. Perintah `php artisan referensi:tautkan-jabatan` mengisi ID itu dari referensi Dashboard yang sudah tersalin, **hanya bila nama jabatan sama persis dengan satu butir referensi aktif**. Nama kembar atau yang tidak ditemukan tidak ditebak: tetap kosong dan dicantumkan sebagai "perlu dipadankan" untuk dipilih admin di menu **Jabatan** (tombol **Pilih**). Perintah ini aman diulang, tidak mengubah jabatan yang sudah bertaut, dan tidak menyentuh ABK, usulan, atau rekomendasi. Opsi `--uji` hanya menampilkan usulan. Satu ID SIASN hanya dipasang pada satu jabatan KEB.

Posisi (unit x jabatan) yang unitnya sudah dipadankan tetapi jabatannya belum bertaut tampil **belum ada data**, bukan nol, di Monitoring, kartu Dashboard KEB, Peringatan dini, Proyeksi, Laporan, dan Anjab/ABK. Status Integrasi menghitung jabatan fungsional yang belum bertaut.

Perubahan koneksi dan pengaturan tercatat di [Log Audit](/panduan/16-administrasi). Token tidak pernah dicatat.

## Dataset kirim dan Outbox

Tab **Dataset kirim** berisi data yang dikirim SIMONKEB ke Dashboard, beserta jadwal, ukuran kiriman, dan status. **Kirim sekarang** mengirim perubahan terbaru; **Backfill** mengirim ulang semua data dari awal (aman, karena Dashboard mengabaikan data yang tidak lebih baru).

Tab **Outbox** menampilkan setiap kiriman beserta statusnya: *menunggu*, *terkirim*, *sebagian* (sebagian item ditolak Dashboard; lihat kolom galat), *gagal* (dicoba ulang otomatis dengan jeda bertahap, lalu sekali sehari sesudah 9 kali gagal; termasuk token salah/kedaluwarsa atau izin belum diberikan, *HTTP 401/403*, sehingga kiriman terkirim sendiri setelah token atau izin dibetulkan), atau *ditolak* (alamat salah *HTTP 404*, koneksi nonaktif, *konflik kunci idempoten HTTP 409* karena kunci kiriman yang sama pernah dipakai untuk isi berbeda, atau batas percobaan habis; perbaiki lalu klik **Kirim ulang**, yang selalu memakai kunci baru).

Baris *sebagian* atau *gagal* yang memang tidak perlu dikirim ulang (misalnya data uji lama atau sudah ditangani di sumber) dapat ditutup dengan tombol **Tandai selesai**. Isi alasannya (wajib, minimal 10 huruf) lalu konfirmasi. Baris tetap tersimpan sebagai riwayat dengan status aslinya, tidak dikirim ulang, dan tidak lagi dihitung di lencana merah tab Outbox, di Status Integrasi, maupun di peringatan pengecekan integrasi. Pilih filter **ditandai selesai** untuk melihatnya. Bila kemudian Anda memilih **Kirim ulang**, tanda selesai dibuka kembali.

SIMONKEB mengirim dua dataset:

| Dataset | Isi | Kapan dikirim |
| --- | --- | --- |
| `rekomendasi-jf` | Status rekomendasi BKN, jenis rekomendasi, status KemenPANRB, dan daftar surat per instansi × jabatan pokok | Setiap 15 menit bila ada rekomendasi atau surat yang berubah |
| `kebutuhan-jf` | Angka terbaru per instansi × jabatan pokok × jenjang × sumber, untuk sumber yang dicentang **Kirim angka sumber ini ke Dashboard** | Setiap 15 menit bila ada angka yang berubah (termasuk angka yang dicabut) |

Kedua dataset **nonaktif** sampai tombol **Sambungkan** dijalankan pertama kali; tombol itu menyalakannya dan mengirim semua data yang sudah ada. Dataset yang kemudian dimatikan di sini tidak dinyalakan lagi olehnya.

Yang **tidak** dikirim: angka yang berasal dari Dashboard (sumber Bezetting Dashboard), angka per unit kerja, rekomendasi tanpa status, dan data yang instansi, jabatan, jenjang, atau sumbernya belum memiliki kode baku. Setelah kode baku dilengkapi, jalankan **Backfill** agar data itu ikut terkirim. Beberapa nama instansi yang menuju instansi yang sama dijumlahkan menjadi satu angka.

Setiap pagi SIMONKEB mencocokkan jumlah data yang diterima Dashboard dengan catatan outbox. Bila berbeda, atau ada kiriman yang tertahan, keterangannya tampil di kolom *Terakhir* pada tab Dataset kirim.

## Referensi

Instansi, jabatan, jenjang, instansi pembina, dan sumber kebutuhan memakai kode yang sama dengan Dashboard. Tab **Referensi** memuat:

- **Tautan master SIMONKEB ke kode baku**: seberapa lengkap jabatan pokok, jenjang, instansi pembina, sumber kebutuhan, dan alias instansi sudah memiliki kode baku. *Tertaut* = sudah berkode; *Terverifikasi* = kodenya cocok dengan butir aktif pada salinan referensi. Label *belum disinkron* berarti salinan referensi jenis itu belum diterima. **Tautkan otomatis** mengisi kode yang masih kosong dengan mencocokkan nama ke referensi (kode, nama, lalu alias yang disetujui Dashboard). Kode yang sudah terisi tidak pernah ditimpa; untuk mengubahnya gunakan [Master JF & Sumber](/panduan/19-master-jf). Alias instansi yang sudah berkode baku tetapi belum dipetakan ke referensi instansi BKN (nama di Excel berbeda dengan nama BKN) sekaligus dipetakan ke instansi BKN berkode sama. Instansi dengan kode sementara Dashboard yang belum ada di referensi BKN tetap berlabel *belum dipetakan*.
- **Salinan referensi baku**: jenis referensi yang sudah disalin dari Dashboard. **Sinkron sekarang** mengambil perubahan terbaru; sinkron juga berjalan otomatis setiap malam.
- **Nilai lokal belum terpetakan**: nama instansi dari SIMONKEB yang belum cocok dengan referensi. **Usulkan ke DSB** mengirimnya sebagai usulan alias (juga otomatis setiap malam). Setelah disetujui admin Dashboard, nama itu terpetakan pada sinkron berikutnya.

SIMONKEB tidak menambah butir referensi sendiri.

## Log & pengaturan

Tabel log mencatat setiap panggilan SIMONKEB ke Dashboard: waktu, metode, jalur, status, durasi, dan galat. Log tidak menyimpan token atau isi data. Isian **Retensi log (hari)** (bawaan 90) menentukan berapa lama log disimpan; log yang lebih lama dihapus otomatis setiap malam.

## Rekap ukom dan pembinaan

Setiap malam (03.45) SIMONKEB menyalin rekap uji kompetensi dan rekap pembinaan per instansi dari Dashboard. Salinan diganti utuh setiap kali; bila penyalinan gagal di tengah jalan, salinan sebelumnya tetap dipakai. Hasilnya tampil sebagai kolom konteks di [Perbandingan Kebutuhan JF](/panduan/20-perbandingan-jf). Angka kecil yang disamarkan Dashboard tampil sebagai "disamarkan" atau "≥", tidak pernah 0. Klien SIMONKEB di Dashboard perlu izin baca `ukom` dan `pembinaan`.

## Bezetting dari Dashboard

Setelah koneksi aktif, aktifkan sumber **Bezetting Dashboard** di menu **Master JF & Sumber**. Bezetting kemudian ditarik otomatis setiap hari pada jam yang diatur di tab Koneksi, selama koneksi dan sumbernya sama-sama aktif. Hasilnya tampil di [Perbandingan Kebutuhan JF](/panduan/20-perbandingan-jf).

Bezetting dicocokkan lewat **kode baku** instansi, jabatan, dan jenjang, bukan lewat nama. Karena itu instansi pembina, jabatan pokok, dan jenjang harus sudah memiliki kode baku. Jumlah PNS dan PPPK dijumlahkan. Baris yang belum terpetakan di Dashboard atau kodenya belum ada di master SIMONKEB dilewati dan dilaporkan, tanpa membuat jabatan atau jenjang baru. Instansi yang belum ada di SIMONKEB otomatis dibuatkan alias berkode.

Bezetting **disalin** ke SIMONKEB, bukan dibaca langsung dari Dashboard setiap kali halaman dibuka. Halaman tetap berjalan saat Dashboard tidak dapat dihubungi, tetapi salinan hanya diperbarui pada jam tarik. Agar salinan tidak menyimpang dari Dashboard:

- Angka yang sebelumnya ada tetapi **tidak ada lagi** di Dashboard dicatat **0** sebagai versi baru; angka lama tetap tersimpan sebagai riwayat. Baris yang ada di Dashboard tetapi jumlahnya kosong tidak dinolkan, dan tarikan yang tidak memuat baris sama sekali tidak menolkan apa pun.
- Setelah setiap tarikan, **total salinan** per jabatan × jenjang dibandingkan dengan **total Dashboard**. Selisih biasanya berasal dari baris yang instansinya belum terpetakan di Dashboard atau kodenya belum ada di master SIMONKEB.
- Di bawah isian jam tarik pada tab Koneksi tampil catatan tarikan terakhir per instansi pembina: tanggal data, waktu tarik, jumlah angka yang dinolkan, baris tak cocok, tabel selisih (bila ada), dan pesan galat bila tarikan terakhir gagal. Catatan ini tampil kuning bila salinan berumur 2 hari atau lebih, tarikan terakhir gagal, atau ada selisih.
