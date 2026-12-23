---
judul: Usulan kebutuhan (pengajuan s.d. penetapan)
ringkas: Menyusun usulan, alur verifikasi BKN, validasi dan penetapan KemenPANRB.
bagian: Hilir — usulan s.d. penetapan
urutan: 30
peran: [semua]
menu: [/usulan]
---

Contoh lengkap satu usulan dengan gambar setiap layar ada di [tutorial](/panduan/00-tutorial).

## Alur dan status

{{ status_usulan }}

Setiap tindakan hanya dapat dilakukan pada status dan oleh peran tertentu:

{{ aksi_usulan }}

Semua tindakan tercatat di **Riwayat** usulan beserta catatan dan pelakunya. Pihak yang perlu bertindak menerima **notifikasi**.

## Operator instansi: menyusun dan mengajukan

1. **Usulan Kebutuhan** → **Buat Usulan**: pilih instansi, tahun anggaran, periode, jenis ASN, perihal; unggah surat pengantar (PDF).
2. Di halaman usulan klik **Tarik dari ABK**: jabatan yang kekurangan ditambahkan otomatis dengan jumlah = kekurangan + proyeksi pensiun − formasi yang sudah ditetapkan tetapi belum terisi, dan prioritas awal.
3. Sesuaikan **jumlah**, **prioritas**, kualifikasi pendidikan, dan keterangan; tambah jabatan manual bila perlu. Klik **Simpan rincian**. Angka yang melebihi kekurangan + pensiun ditandai kuning.
4. Klik **Ajukan Usulan**.

![Rincian usulan](/img/panduan/usulan-rincian.png)

Contoh: kebutuhan 5, existing 2, pensiun 0, dan ada 2 formasi yang ditetapkan tetapi belum terisi. Jumlah yang ditarik = 5 − 2 + 0 − 2 = **1**. Bila formasinya 3 atau lebih, jabatan itu dilewati. Pesan setelah penarikan menyebutkan berapa jabatan yang dikurangi atau dilewati.

> Saat formasi terisi, **catat pegawainya** di Data Pegawai sekaligus isi **Terisi** di [Pengisian Formasi](/panduan/09-penetapan). Bila hanya salah satu yang diisi, hitungan kekurangan menjadi keliru.

> Yang dikurangkan hanya formasi yang sudah **ditetapkan**. Usulan lain yang masih diproses, dan jabatan yang ditambah manual, tidak ikut dikurangi. Periksa sendiri agar tidak diusulkan dua kali.

> Menarik ulang akan **menimpa** jumlah, prioritas, dan kualifikasi pada jabatan yang ditarik. Rincian lama yang kekurangannya sudah tertutup formasi tidak dihapus otomatis; hapus sendiri bila tidak diperlukan.

Prioritas yang tersedia:

{{ prioritas_usulan }}

Bila usulan **dikembalikan**, perbaiki sesuai catatan **(1)** lalu ajukan lagi **(2)**.

![Usulan dikembalikan](/img/panduan/usulan-dikembalikan.png)

## Verifikator BKN

1. Buka usulan dari tab **Perlu tindakan**, klik **Mulai Verifikasi**.
2. Isi kolom **Rekomendasi BKN** per jabatan (tidak boleh melebihi jumlah usul).
3. Klik **Beri Pertimbangan Teknis**, atau **Kembalikan untuk Perbaikan** / **Tolak Usulan** dengan catatan wajib.

![Layar verifikator BKN](/img/panduan/usulan-bkn.png)

![Dialog pengembalian dengan catatan](/img/panduan/usulan-kembalikan.png)

## Validator KemenPANRB

1. Klik **Mulai Validasi**.
2. Isi kolom **Ditetapkan** per jabatan (tidak boleh melebihi rekomendasi BKN).
3. Isi **nomor SK, tanggal SK**, unggah berkas SK (PDF), lalu klik **Tetapkan Kebutuhan**.

![Layar penetapan](/img/panduan/usulan-tetapkan.png)

Estimasi belanja pegawai (diusulkan, rekomendasi, ditetapkan) tampil di sisi kanan sebagai bahan pertimbangan anggaran.

![Usulan yang sudah ditetapkan](/img/panduan/usulan.png)
