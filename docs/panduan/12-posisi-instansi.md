---
judul: Posisi Instansi (JF MASN)
ringkas: Posisi tiap instansi untuk JF Manajemen ASN, yaitu kebutuhan yang sudah ditetapkan dibanding pejabat yang ada sekarang.
bagian: JF Manajemen ASN
urutan: 2
peran: [semua, pembina]
menu: [/posisi-instansi]
---

Menu **Posisi Instansi JF** menjawab satu pertanyaan: *dari kebutuhan yang sudah ada, di mana posisi tiap instansi sekarang?* Isinya hanya jabatan fungsional Manajemen ASN: Analis, Pranata, dan Asesor SDM Aparatur, serta Auditor Manajemen ASN.

Tidak ada yang perlu diisi di halaman ini. Angkanya berasal dari data yang sudah ada:

| Angka | Asal |
| --- | --- |
| **Patokan** | Penetapan KemenPANRB. Bila belum ada, dipakai rekomendasi BKN dan diberi keterangan *rekom BKN*. Keduanya dari impor Excel di menu [Rekomendasi JF MASN](/panduan/18-rekomendasi-jf). |
| **Pejabat ada** | Salinan data Dashboard, diperbarui setiap malam. Dashboard mengambilnya dari SIASN. |

![Posisi Instansi](/img/panduan/posisi-instansi.png)

## Membaca daftar

| Kolom | Arti |
| --- | --- |
| **Tahap** | *Sudah ditetapkan*, *Sebagian ditetapkan* (baru sebagian jabatannya), *Menunggu penetapan* (baru ada rekomendasi BKN), atau *Belum ada rekomendasi*. |
| **Terisi** | Persentase patokan yang sudah ada pejabatnya. |
| **Kurang** dan **Lebih** | Dihitung **per jenjang**. Kelebihan Ahli Pertama tidak menutup kekurangan Ahli Madya, sehingga satu instansi dapat kurang dan lebih sekaligus. |
| **Posisi** | Kesimpulannya: *Kurang*, *Terpenuhi*, *Lebih*, *Belum pasti*, *Bezetting belum ada*, atau *Tanpa patokan*. |

Daftar diurutkan dari kekurangan terbanyak. Gunakan penyaring jabatan, tahap, dan keterisian untuk mencari instansi yang perlu didampingi, lalu klik **Excel** untuk mengunduh hasil saringan itu.

Tanda yang perlu diperhatikan:

- **–** berarti belum ada data, bukan nol.
- **Ikon jam putar** pada *Pejabat ada* berarti Dashboard belum punya data instansi itu. Yang tampil adalah bezetting saat rekomendasi, bukan kondisi sekarang.
- **≥** atau *disamarkan* berarti Dashboard menyembunyikan angka kecil. Kekurangannya ditulis *Belum pasti* dan tidak ikut dijumlahkan.
- **belum dipetakan** berarti nama instansi belum dicocokkan dengan referensi BKN. Administrator memetakannya di menu **Alias Instansi**.
- **tanpa patokan** pada *Pejabat ada* adalah pejabat di jabatan yang belum punya rekomendasi maupun penetapan.

## Rincian instansi

Klik **Rincian** untuk melihat angka per jabatan dan jenjang beserta sumber patokannya, dan tautan ke surat rekomendasi serta penetapan. Grafik di bawahnya menunjukkan jumlah pejabat pada akhir setiap bulan selama 12 bulan terakhir. Bulan sebelum data Dashboard pertama kali disalin tampil kosong.

![Rincian posisi satu instansi](/img/panduan/posisi-instansi-rincian.png)

## Siapa melihat apa

- **Operator instansi**: hanya instansinya sendiri.
- **Operator instansi pembina**: hanya jabatan binaannya.
- **Peran lain**: semua instansi.

## Mengubah patokan

Urutan patokan diatur administrator di menu [Master JF & Sumber](/panduan/19-master-jf), tab **Sumber angka**, isian **Urutan patokan**: 1 untuk patokan utama, 2 untuk cadangannya. Perbandingan dengan Dashboard di menu Monitoring dan aturan Peringatan Dini memakai patokan yang sama.
