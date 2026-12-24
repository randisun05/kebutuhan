---
judul: Rekomendasi JF MASN
ringkas: Bezetting, rekomendasi BKN, dan penetapan MenPAN per instansi dan jenjang; diisi lewat form atau impor Excel.
bagian: Hilir — usulan s.d. penetapan
urutan: 32
peran: [semua]
menu: [/rekom-jf]
---

Menu **Rekomendasi JF MASN** mencatat bezetting, rekomendasi BKN, dan penetapan MenPAN untuk jabatan **Analis, Pranata, dan Asesor SDM Aparatur** serta **Auditor Manajemen ASN**. Satu baris adalah satu instansi dan satu jabatan.

Data dapat dimasukkan lewat **form** atau **impor Excel**. Yang boleh mengisi:

| Peran | Hak |
| --- | --- |
| Administrator, Verifikator BKN | Tambah, ubah, hapus, dan impor |
| Validator KemenPANRB | Mengisi bagian **Penetapan MenPAN** saja |
| Operator instansi | Melihat data instansinya sendiri |
| Pimpinan | Melihat semua data |

> Data ini berdiri sendiri. Angkanya tidak ikut dihitung di ABK, usulan, monitoring, maupun proyeksi.

## Membaca halaman

![Halaman Rekomendasi JF MASN](/img/panduan/rekom-jf.png)

1. Saring dengan nama instansi, jabatan, jenis instansi, pokja, status, atau tahun surat rekomendasi terakhir **(1)**. Kartu ringkasan ikut berubah.
2. Klik **Excel (2)** untuk mengunduh data sesuai penyaring.
3. Klik panah **(3)** untuk melihat angka per jenjang serta nomor dan tanggal surat.

| Kolom | Arti |
| --- | --- |
| Bezetting | Jumlah pegawai yang ada menurut data ini, bukan dari menu Data Pegawai |
| Rekom BKN | Kebutuhan hasil perhitungan yang direkomendasikan BKN |
| Bezetting − rekom | Angka minus berarti masih kurang pegawai |
| Penetapan MenPAN | Jumlah yang ditetapkan MenPAN |
| Penetapan − rekom | Bukan nol berarti penetapan berbeda dari rekomendasi |

Tanda **-** berarti belum ada datanya, bukan nol. Label **manual** berarti baris itu pernah diisi atau diubah lewat form; penyaring **Semua sumber** dapat menampilkan baris manual saja.

> Total ketiga kartu tidak bisa langsung dibandingkan, karena tidak semua baris sudah punya rekomendasi dan penetapan. Jumlah baris yang terisi tertulis di bawah angkanya.

Operator instansi hanya melihat baris instansinya sendiri, tanpa kolom catatan internal tim data.

## Menambah atau mengubah lewat form

1. Klik **Tambah**, atau ikon pensil pada baris yang akan diubah.
2. Pilih **nama instansi (1)** dari daftar bila sudah ada. Jenis, pokja, dan wilayah kerjanya terisi otomatis.
3. Pilih **status rekomendasi (2)**. Bila *Selesai*, nomor surat rekom wajib diisi.
4. Isi **nomor dan tanggal surat (3)**. Untuk rekomendasi tambahan, tulis surat baru di baris berikutnya, jangan menghapus yang lama.
5. Isi **jumlah per jenjang (4)**. Total dihitung otomatis. Kosongkan bila belum ada datanya.
6. Bila sudah ditetapkan, isi angka penetapan dan **surat MenPAN (5)**, lalu klik **Simpan**.

![Form Rekomendasi JF MASN](/img/panduan/rekom-jf-form.png)

**Status MenPAN** terisi sendiri: *Ditetapkan* bila ada nomor surat MenPAN, *On Progress* bila rekomendasi BKN sudah selesai, selain itu *Tidak ada rekomendasi BKN*.

Setiap penambahan, perubahan, dan penghapusan lewat form tercatat di **Log Audit**.

## Mengimpor dari Excel

1. Klik **Impor Excel**.
2. Unduh **Template (1)** lalu isi, atau pakai langsung berkas **Rekap Kebutuhan JFMASN** dari tim data.
3. Pilih berkas **(2)** (.xlsx, maksimal 20 MB), lalu klik **Impor (3)**.
4. Baca pesan hasilnya: berapa baris ditambahkan, diperbarui, dan perlu diperiksa.

![Impor Excel](/img/panduan/rekom-jf-impor.png)

Baris dicocokkan lewat **instansi + jabatan**:

| Keadaan | Yang terjadi |
| --- | --- |
| Belum ada di aplikasi | Ditambahkan |
| Sudah ada | Diperbarui |
| Pernah diisi atau diubah manual | **Tidak ditimpa**; bila isinya berbeda, kolom yang berbeda ditampilkan |
| Ada di aplikasi, tidak ada di berkas | Tetap ada, tidak dihapus |

> Pada **template**, sel kosong tidak mengubah data lama. Pada **rekap tim data**, sel kosong mengosongkan data lama karena rekap dianggap lengkap.

> Bila baris yang diubah manual ingin mengikuti Excel lagi, hapus barisnya lalu impor ulang.

Untuk rekap tim data, yang dibaca hanya sheet **Input Data (Instansi Baru)**; susunan kolomnya jangan diubah. Hasil rumus yang galat (`#N/A`, `#VALUE!`) dikosongkan, total dihitung ulang, dan tautan Google Drive tidak ikut diimpor. Bila format berkas tidak sesuai, impor dibatalkan dan data tidak berubah.

### Menghubungkan ke instansi

Baris dihubungkan ke menu **Instansi** berdasarkan nama. Singkatan *Kab.*, *Kep.*, dan *Prov.* dikenali. Bila operator tidak melihat data instansinya, samakan namanya, lalu simpan ulang barisnya atau impor ulang. Aplikasi tidak menambah instansi baru.

### Impor lewat server

Bila unggahan gagal karena ukuran berkas, naikkan `upload_max_filesize` dan `post_max_size` PHP, atau jalankan *(server)*:

```bash
php artisan rekom-jf:impor "/lokasi/Rekap Kebutuhan JFMASN.xlsx"
```
