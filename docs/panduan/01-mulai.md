---
judul: Mulai menggunakan SIMONKEB
ringkas: Login (akun atau SSO SIASN), tampilan utama, menu, bantuan, dan notifikasi.
bagian: Dasar
urutan: 1
peran: [semua]
menu: [/dashboard, /login]
---

SIMONKEB (Sistem Informasi Monitoring Penyusunan Kebutuhan ASN) mengelola penyusunan kebutuhan ASN **dari hulu ke hilir**: data organisasi dan pegawai existing → Analisis Jabatan & Analisis Beban Kerja (ABK) → proyeksi → usulan instansi → pertimbangan teknis BKN → penetapan KemenPANRB → pengisian formasi, lalu memonitor kondisi kebutuhan vs existing secara real-time.

Baru pertama kali? Mulai dari [Posisi Instansi](/panduan/12-posisi-instansi). Untuk alur ABK sampai formasi semua pegawai, ikuti [Tutorial lengkap](/panduan/00-tutorial).

## Masuk ke aplikasi

Ada dua cara masuk, dan administrator menentukan mana yang aktif:

1. **SSO SIASN** — klik **Masuk dengan SSO SIASN**, masuk dengan akun SIASN Anda di halaman BKN, lalu Anda otomatis kembali ke SIMONKEB. Tombol ini hanya muncul bila SSO sudah diaktifkan.
2. **Email dan password** — isi email dan password akun SIMONKEB, lalu klik **Masuk**. Lupa password? Klik **Lupa password?** dan ikuti tautan yang dikirim ke email. Cara ini bisa **dimatikan** administrator (misalnya hanya dipakai untuk pengujian); bila dimatikan, form email/password dan menu lupa password tidak tampil.

> Login SSO dicocokkan **hanya berdasarkan NIP**. Login berhasil bila NIP Anda sudah terdaftar dan aktif sebagai pengguna SIMONKEB; email akun SIASN tidak dipakai. Bila muncul pesan "NIP … belum terdaftar", minta administrator menambahkan akun dengan NIP Anda.

Bila akun Anda memakai autentikasi dua faktor (2FA), setelah password Anda akan diminta kode 6 digit dari aplikasi autentikator. Login lewat SSO SIASN tidak meminta 2FA lagi karena BKN sudah memakai MFA.

![Halaman login](/img/panduan/login.png)

## Tampilan utama

Setelah masuk, Anda berada di [Posisi Instansi](/panduan/12-posisi-instansi), yaitu keterisian JF Manajemen ASN di tiap instansi.

Bila administrator menampilkan menu semua pegawai, halaman pertamanya adalah **Dashboard**:

- **Kotak peringatan penting** (merah) — peringatan kritis/tinggi terbaru dari sistem peringatan dini.
- **Kartu angka** — kebutuhan (hasil ABK final), existing, kekurangan, kelebihan (gemuk), jabatan kosong, dan pensiun ≤ 5 tahun.
- **Grafik** kebutuhan vs existing per instansi dan kurang vs lebih per jenis jabatan.
- **Progres usulan** per status dan **penetapan terbaru**.

Kartu **Dari ekosistem (Dashboard PUSBIN)** merangkum uji kompetensi dan pembinaan dari Dashboard PUSBIN: seluruh instansi, atau satu instansi bila difilter atau Anda operator instansi. Kartu ini informasi saja dan tidak masuk hitungan kebutuhan.

Angka di dashboard diperbarui otomatis setiap 30 detik (lihat tanda *Real-time · diperbarui …*). Klik ikon ↻ untuk memperbarui saat itu juga.

![Dashboard](/img/panduan/dashboard.png)

## Menu dan navigasi

Menu di sisi kiri: **JF Manajemen ASN** dan **Referensi**. Bila menu semua pegawai ditampilkan ([caranya](/panduan/16-administrasi)), ada juga **Monitoring**, **Hulu: Organisasi & Data**, **Hulu: ABK & Perencanaan**, dan **Hilir: Usulan s.d. Penetapan**. Menu yang tampil menyesuaikan peran Anda — lihat [Peran dan hak akses](/panduan/02-peran).

Di pojok kanan atas:

- **Bantuan (?)** — membuka bagian panduan yang sesuai dengan halaman yang sedang Anda buka.
- **Lonceng** — notifikasi (usulan yang perlu tindakan, peringatan penting). Klik notifikasi untuk langsung membuka halamannya.
- **Nama Anda** — keamanan akun (ganti password, 2FA) dan **Keluar**.

Badge angka di menu **Usulan Kebutuhan** menunjukkan usulan yang menunggu tindakan Anda, dan badge merah di **Peringatan Dini** menunjukkan peringatan kritis/tinggi yang masih aktif.

## Istilah penting

| Istilah | Arti |
| --- | --- |
| Kebutuhan | Jumlah pegawai yang dibutuhkan menurut ABK **final** tahun terbaru |
| Existing / bezetting | Jumlah pegawai aktif saat ini |
| Posisi | Kombinasi unit kerja × jabatan, satuan terkecil perhitungan |
| Kurang / kosong | Existing < kebutuhan / existing = 0 padahal dibutuhkan |
| Lebih (gemuk) | Existing > kebutuhan |
| Formasi belum terisi | Formasi yang sudah ditetapkan tetapi belum diisi hasil seleksi |
