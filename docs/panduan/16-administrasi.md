---
judul: Administrasi sistem
ringkas: Referensi instansi & jabatan, pengguna, log audit, dan pedoman regulasi.
bagian: Administrasi
urutan: 60
peran: [admin]
menu: [/instansi, /jabatan, /users, /audit, /pedoman]
---

## Menu untuk semua pegawai

Bawaannya, aplikasi hanya menampilkan menu JF Manajemen ASN. Menu untuk semua pegawai, seperti ABK, usulan, penetapan, formasi, dan monitoring unit, disembunyikan. Untuk menampilkannya, klik **Tampilkan menu semua pegawai** di bagian paling bawah menu samping; klik tombol yang sama untuk menyembunyikannya lagi.

- Berlaku untuk **semua pengguna**, dan perubahannya tercatat di Log Audit.
- Data tidak dihapus, dan hak akses tiap peran tidak berubah. Halamannya masih dapat dibuka lewat tautan lama, misalnya dari notifikasi.
- Selama disembunyikan, Peringatan Dini hanya memeriksa kekurangan JF. Peringatan lain dibiarkan apa adanya sampai menunya ditampilkan lagi.

## Instansi

Tambah/ubah instansi (kode, nama, jenis, provinsi) dan **ID Instansi/Satuan Kerja SIASN**. Ikon struktur pada baris instansi membuka manajemen organisasinya.

Di form instansi, **Jalur kebutuhan** menentukan dasar kebutuhan (*Standar* dari ABK atau *Manual dari existing* dengan kebutuhan sementara; lihat [Monitoring](/panduan/10-monitoring)). Opsi **perlu persetujuan administrator** membuat isian kebutuhan sementara oleh operator menunggu persetujuan lebih dulu.

## Referensi jabatan

Isi kode, nama, jenis, kategori/jenjang (jabatan fungsional), **kelas jabatan**, **BUP** (menentukan TMT pensiun), kualifikasi pendidikan, **ID jabatan SIASN** (untuk pemetaan sinkron; pada jabatan fungsional dipilih dari referensi Dashboard lewat tombol **Pilih**, bukan diketik; satu ID hanya boleh dipakai satu jabatan, bila sudah dipakai jabatan lain muncul pesan yang menyebut jabatannya), dan **estimasi belanja pegawai per orang per tahun** (untuk estimasi anggaran). Jabatan yang sudah dipakai tidak dapat dihapus — nonaktifkan saja.

Instansi yang **dinonaktifkan** menjadi arsip: datanya tetap tersimpan, tetapi tidak ikut angka Dashboard, Monitoring, Laporan, dan Histori maupun daftar data.

**Kaitan ke JF MASN (opsional).** Untuk jabatan fungsional, isi **Jabatan pokok JF MASN** dan **Jenjang JF MASN** (keduanya sekaligus, dan jenjang harus berlaku untuk jabatan pokok itu). Contoh: "Analis ... Ahli Pertama" dikaitkan ke *Analis SDM Aparatur, jenjang Pertama*. Kaitan ini yang memungkinkan ABK dan pegawai jabatan tersebut disejajarkan dengan rekomendasi dan penetapan di modul [Rekomendasi JF MASN](/panduan/18-rekomendasi-jf). Jabatan tanpa kaitan tetap berfungsi normal dan diabaikan di perbandingan. Pilihan hanya muncul untuk jenis jabatan fungsional.

## Pengguna

Tambah pengguna dengan nama, **NIP**, email, password awal, peran, dan instansi (wajib untuk operator instansi). Pengguna yang dinonaktifkan tidak dapat masuk.

> **NIP wajib diisi untuk semua pengguna yang login lewat SSO SIASN**, karena SSO hanya mencocokkan akun berdasarkan NIP. Pengguna tanpa NIP hanya dapat masuk lewat email + password, dan itu pun hanya bila login manual diaktifkan (pengaturan `LOGIN_MANUAL` di server).

## Log audit

**Log Audit** mencatat perubahan data master, organisasi, pegawai, ABK, pengguna, serta login SSO: siapa, kapan, data apa, dan nilai lama → baru.

## Paket uji coba

Untuk menguji aplikasi atau melatih pengguna, administrator dapat memakai paket di folder `docs/pengujian/uji-coba/` pada kode aplikasi: skenario 53 langkah beserta akun, berkas impor, dan lembar periksa Excel. Jalankan hanya di server uji coba dengan database khusus uji.

## Pedoman & regulasi

Halaman **Pedoman & Regulasi** merangkum dasar hukum (UU ASN, PP Manajemen PNS/PPPK, PermenPANRB Anjab-ABK, dll.), rumus, kategori PEJ, dan BUP.
