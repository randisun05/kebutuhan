---
judul: Administrasi sistem
ringkas: Referensi instansi & jabatan, pengguna, log audit, dan pedoman regulasi.
bagian: Administrasi
urutan: 60
peran: [admin]
menu: [/instansi, /jabatan, /users, /audit, /pedoman]
---

## Urutan penyiapan awal

1. Tambah **instansi**.
2. Lengkapi **referensi jabatan**, terutama BUP.
3. Buat **pengguna** untuk setiap instansi dan peran.
4. Bila diperlukan, pasang [integrasi SIASN dan SSO](/panduan/17-integrasi).
5. Minta operator mulai mengisi data sesuai [tutorial](/panduan/00-tutorial).

### Urutan pengisian data

Data saling bergantung, jadi isi dari atas ke bawah. Bila urutannya terbalik, impor menolak barisnya.

| Urutan | Data | Membutuhkan | Cara mengisi |
| --- | --- | --- | --- |
| 1 | Instansi, jabatan | - | Form (administrator) |
| 2 | Unit kerja | Instansi | Form, Excel, atau SIASN |
| 3 | Pegawai (existing) | Unit kerja, jabatan | Form, Excel, atau SIASN |
| 4 | ABK, lalu difinalkan | Unit kerja, jabatan | Form atau Excel |
| 5 | Usulan | ABK final; pegawai agar kekurangannya benar | **Tarik dari ABK** atau form |
| 6 | Rekomendasi BKN, penetapan | Usulan yang diajukan | Diisi BKN dan KemenPANRB pada usulan |
| 7 | Pengisian formasi | Penetapan | Form |

Pegawai dan ABK (3 dan 4) boleh ditukar. [Rekomendasi JF MASN](/panduan/18-rekom-jf) berdiri sendiri dan boleh diisi kapan saja.

## Uji coba dan pelatihan

Tersedia **paket uji coba** di folder `docs/pengujian/uji-coba/` pada kode aplikasi *(server)*:

- berkas Excel siap impor, termasuk yang sengaja salah;
- daftar akun untuk setiap peran;
- skenario langkah demi langkah dengan angka yang harus muncul;
- lembar periksa Excel untuk mencatat hasil.

Jalankan di server uji coba dengan database terpisah.

> Akun demo memakai password yang diketahui umum. Jangan mengisi data demo di server sungguhan.

## Instansi

Tambah/ubah instansi (kode, nama, jenis, provinsi) dan **ID Instansi/Satuan Kerja SIASN**. Ikon struktur pada baris instansi membuka manajemen organisasinya.

![Form instansi](/img/panduan/instansi-form.png)

**Kode (1)** ikut dipakai pada nomor usulan. **ID Instansi SIASN (3)** wajib diisi sebelum sinkron unor.

## Referensi jabatan

Isi kode, nama, jenis, kategori/jenjang (jabatan fungsional), **kelas jabatan**, **BUP** (menentukan TMT pensiun), kualifikasi pendidikan, **ID jabatan SIASN** (untuk pemetaan sinkron), dan **estimasi belanja pegawai per orang per tahun** (untuk estimasi anggaran). Jabatan yang sudah dipakai tidak dapat dihapus — nonaktifkan saja.

![Form jabatan](/img/panduan/jabatan-form.png)

**Kode (1)** dipakai saat impor Excel, **BUP (2)** menentukan pensiun, **ID jabatan SIASN (3)** untuk sinkron, dan **estimasi belanja (4)** untuk anggaran.

## Pengguna

Tambah pengguna dengan nama, **NIP**, email, password awal, peran, dan instansi (wajib untuk operator instansi). Pengguna yang dinonaktifkan tidak dapat masuk.

![Form pengguna](/img/panduan/pengguna-form.png)

> **NIP wajib diisi untuk semua pengguna yang login lewat SSO SIASN**, karena SSO hanya mencocokkan akun berdasarkan NIP. Pengguna tanpa NIP hanya dapat masuk lewat email + password, dan itu pun hanya bila login manual diaktifkan (pengaturan `LOGIN_MANUAL` di server).

## Log audit

**Log Audit** mencatat perubahan data master, organisasi, pegawai, ABK, rekomendasi JF MASN, pengguna, serta login SSO: siapa, kapan, data apa, dan nilai lama → baru. Perubahan status usulan tidak ada di sini, melainkan di **Riwayat** masing-masing usulan.

![Log audit](/img/panduan/audit.png)

## Pedoman & regulasi

Halaman **Pedoman & Regulasi** merangkum dasar hukum (UU ASN, PP Manajemen PNS/PPPK, PermenPANRB Anjab-ABK, dll.), rumus, kategori PEJ, dan BUP.
