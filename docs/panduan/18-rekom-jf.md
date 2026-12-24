---
judul: Rekomendasi JF MASN (data historis)
ringkas: Bezetting, rekomendasi BKN, dan penetapan MenPAN per instansi dan jenjang, hasil impor Excel tim data.
bagian: Hilir — usulan s.d. penetapan
urutan: 32
peran: [semua]
menu: [/rekom-jf]
---

Menu **Rekomendasi JF MASN** menyimpan rekap Excel tim data untuk jabatan **Analis, Pranata, dan Asesor SDM Aparatur** serta **Auditor Manajemen ASN**. Satu baris adalah satu instansi dan satu jabatan.

> Data ini **hanya untuk dilihat** dan berdiri sendiri. Angkanya tidak ikut dihitung di ABK, usulan, monitoring, maupun proyeksi.

## Membaca halaman

![Halaman Rekomendasi JF MASN](/img/panduan/rekom-jf.png)

1. Saring dengan nama instansi, jabatan, jenis instansi, pokja, status, atau tahun surat rekomendasi terakhir **(1)**. Kartu ringkasan ikut berubah.
2. Klik **Excel (2)** untuk mengunduh data sesuai penyaring.
3. Klik panah **(3)** untuk melihat angka per jenjang serta nomor dan tanggal surat.

| Kolom | Arti |
| --- | --- |
| Bezetting | Jumlah pegawai yang ada menurut rekap |
| Rekom BKN | Kebutuhan hasil perhitungan yang direkomendasikan BKN |
| Bezetting − rekom | Angka minus berarti masih kurang pegawai |
| Penetapan MenPAN | Jumlah yang ditetapkan MenPAN |
| Penetapan − rekom | Bukan nol berarti penetapan berbeda dari rekomendasi |

Tanda **-** berarti belum ada datanya, bukan nol.

> Total ketiga kartu tidak bisa langsung dibandingkan, karena tidak semua baris sudah punya rekomendasi dan penetapan. Jumlah baris yang terisi tertulis di bawah angkanya.

Operator instansi hanya melihat baris instansinya sendiri, tanpa kolom catatan internal tim data.

## Mengimpor data (administrator)

1. Siapkan berkas **Rekap Kebutuhan JFMASN** (.xlsx, maksimal 20 MB). Yang dibaca hanya sheet **Input Data (Instansi Baru)**; susunan kolomnya jangan diubah.
2. Pilih berkas **(1)**, lalu klik **Impor (2)**.
3. Bila sudah ada data sebelumnya, setujui penggantian.
4. Periksa pesan hasil impor: jumlah baris, instansi yang cocok, dan baris yang perlu diperiksa.

![Impor rekap JF MASN](/img/panduan/rekom-jf-impor.png)

> Impor **mengganti seluruh data** sebelumnya, jadi selalu pakai berkas yang lengkap. Bila sheet atau judul kolom tidak sesuai, impor dibatalkan dan data lama tetap utuh.

Yang dilakukan aplikasi saat mengimpor:

- Hasil rumus yang galat (`#N/A`, `#VALUE!`) dikosongkan.
- Total dan tahun dihitung ulang dari angka jenjang dan tanggal surat.
- Bila satu sel berisi beberapa surat, semuanya disimpan dan tahun yang dipakai adalah surat terakhir.
- Tautan Google Drive tidak ikut diimpor.

### Menghubungkan ke instansi

Baris dihubungkan ke menu **Instansi** berdasarkan nama. Singkatan *Kab.*, *Kep.*, dan *Prov.* dikenali. Bila operator tidak melihat data instansinya, samakan nama di menu **Instansi** dengan nama di Excel, lalu impor ulang. Aplikasi tidak menambah instansi baru.

### Impor lewat server

Bila unggahan gagal karena ukuran berkas, naikkan `upload_max_filesize` dan `post_max_size` PHP, atau jalankan *(server)*:

```bash
php artisan rekom-jf:impor "/lokasi/Rekap Kebutuhan JFMASN.xlsx"
```
