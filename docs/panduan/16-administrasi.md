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

**Log Audit** mencatat perubahan data master, organisasi, pegawai, ABK, pengguna, serta login SSO: siapa, kapan, data apa, dan nilai lama → baru. Perubahan status usulan tidak ada di sini, melainkan di **Riwayat** masing-masing usulan.

![Log audit](/img/panduan/audit.png)

## Pedoman & regulasi

Halaman **Pedoman & Regulasi** merangkum dasar hukum (UU ASN, PP Manajemen PNS/PPPK, PermenPANRB Anjab-ABK, dll.), rumus, kategori PEJ, dan BUP.
