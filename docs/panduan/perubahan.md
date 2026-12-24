---
judul: Apa yang baru
ringkas: Catatan perubahan aplikasi per versi.
bagian: Bantuan
urutan: 99
peran: [semua]
menu: []
---

Halaman ini mencatat perubahan aplikasi. Membuka halaman ini menandai pembaruan sebagai sudah dibaca.

## v1.6.1 — 2026-12-24

- **Perbaikan:** bila jumlah **Rekomendasi BKN**, **Ditetapkan**, atau **Terisi** melebihi batas, aplikasi kini menampilkan alasannya. Sebelumnya isian ditolak tanpa penjelasan, terutama di **Pengisian Formasi**.
- **Perbaikan:** pesan hasil yang sama kini tetap muncul bila tindakannya diulang.
- **Perbaikan:** memproses banyak usulan dalam satu menit tidak lagi membuat impor Rekomendasi JF, sinkron SIASN, atau deteksi peringatan tertolak.
- **Paket uji coba** baru: berkas impor contoh, akun, dan skenario dari instansi kosong sampai formasi terisi. Lihat [Administrasi sistem](/panduan/16-administrasi).
- Panduan menjelaskan **urutan pengisian data** dan hubungannya; lihat [Administrasi sistem](/panduan/16-administrasi).

## v1.6.0 — 2026-12-24

- **Rekomendasi JF MASN** kini dapat **ditambah, diubah, dan dihapus lewat form**. Impor Excel menjadi salah satu cara input.
- Impor **tidak lagi mengganti seluruh data**: baris baru ditambahkan, yang ada diperbarui, dan baris yang pernah diubah manual tidak ditimpa.
- Tersedia **template Excel** sederhana selain rekap tim data.
- **Verifikator BKN** dapat mengisi dan mengimpor; **Validator KemenPANRB** dapat mengisi bagian penetapan. Lihat [panduannya](/panduan/18-rekom-jf).

## v1.5.0 — 2026-12-24

- **Menu baru: Rekomendasi JF MASN.** Rekap Excel tim data (bezetting, rekomendasi BKN, dan penetapan MenPAN per jenjang) dapat diimpor administrator, lalu dilihat, disaring, dan diunduh. Data ini hanya untuk dilihat dan tidak memengaruhi hitungan kebutuhan. Lihat [panduannya](/panduan/18-rekom-jf).

## v1.4.1 — 2026-12-23

- **Perbaikan:** **Tarik dari ABK** pada usulan kini mengurangi formasi yang sudah ditetapkan tetapi belum terisi, sehingga kebutuhan yang sama tidak diusulkan dua kali. Usulan draft yang rinciannya sudah ditarik sebelumnya perlu ditarik ulang agar angkanya diperbarui.

## v1.4.0 — 2026-12-23

- **Tutorial lengkap** baru: satu contoh dari menambah unit kerja sampai formasi terisi, dengan gambar bernomor di setiap langkah.
- **Panduan integrasi** baru: SIASN, SSO, API JF Pembina, ujikom-pusbin, Excel, dan email, termasuk cara menguji dan mengatasi kendala.
- Semua halaman panduan dilengkapi gambar bernomor dan penjelasan kolom impor Excel.
- Penjelasan sinkron SIASN diperbaiki: tanpa daftar NIP, yang diperbarui hanya PNS yang **sudah tercatat** di SIMONKEB.

## v1.3.2 — 2026-11-08

- **Perbaikan:** pada form **Tambah Unit Kerja**, **Tambah Pegawai**, dan **Tambah ABK** yang dibuka tanpa instansi terpilih, pilihan **Instansi** tidak lagi hilang setelah daftar unit/jabatan dimuat ulang.
- **Pesan kesalahan isian** (misalnya "Nama wajib diisi", "Kode sudah digunakan") kini tampil dalam Bahasa Indonesia.
- Bila login gagal terlalu sering, layar kini menampilkan pesan "Terlalu banyak percobaan masuk" beserta lama menunggu (sebelumnya hanya halaman galat 429).
- Mengubah unit kerja lewat integrasi tanpa mengirim unit induk tidak lagi menimbulkan galat.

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
