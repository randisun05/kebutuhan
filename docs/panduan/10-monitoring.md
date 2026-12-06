---
judul: Monitoring kebutuhan vs existing
ringkas: Membaca kondisi kosong, kurang, gemuk per instansi, unit, dan jabatan secara real-time.
bagian: Monitoring & analitik
urutan: 40
peran: [semua]
menu: [/monitoring]
---

## Cara membaca angka

Satuan perhitungan adalah **posisi** (unit kerja × jabatan). **Kebutuhan** diambil dari ABK final terbaru; bila posisi belum punya ABK final, dipakai **kebutuhan sementara** bila ada. Kekurangan dan kelebihan dihitung per posisi lalu dijumlahkan — kelebihan di satu unit **tidak** menutupi kekurangan di unit lain.

| Kondisi | Arti |
| --- | --- |
| Kurang | Existing di bawah kebutuhan |
| Kosong | Dibutuhkan tetapi belum ada pegawai |
| Lebih (gemuk) | Existing melebihi kebutuhan |
| Ideal | Pemenuhan agregat 90–110% |
| Belum ada ABK | Ada pegawai tetapi jabatannya belum punya ABK final |

## Tiga tingkat rincian

1. **Monitoring Kebutuhan** — rekap per instansi, bisa diurutkan (kekurangan terbesar, kelebihan terbesar, jabatan kosong, persentase).
2. Klik nama instansi — rekap **per unit kerja** bertingkat. Tombol **Total (incl. sub-unit)** / **Unit sendiri** mengganti cara penjumlahan.
3. Klik nama unit — rincian **per jabatan**, dengan opsi *Termasuk sub-unit*.

Pada halaman per instansi, kartu **Analisis AI** (bila diaktifkan) merangkum kondisi, masalah utama, dan rekomendasi tindakan dari angka di halaman tersebut. Lihat [Asisten AI](/panduan/17-asisten-ai).

Semua halaman monitoring diperbarui otomatis setiap 30 detik dan bisa difilter jenis jabatan, kondisi, dan nama jabatan. **Export Excel** mengunduh rincian per posisi.

Kartu **Uji kompetensi dan pembinaan (dari Dashboard)** pada halaman per instansi menampilkan jumlah peserta uji kompetensi yang hadir dan lulus, serta kegiatan, peserta, dan konsultasi pembinaan instansi tersebut. Angkanya disalin dari Dashboard setiap malam, hanya sebagai informasi, dan tidak masuk hitungan kebutuhan. Instansi dicocokkan lewat **ID Instansi SIASN** di data instansi; bila belum diisi, kartu memberi tahu hal itu. Kartu tidak tampil bila rekap belum pernah disalin.

Kartu **Kebutuhan instansi vs bezetting Dashboard** membandingkan, **per instansi** (bukan per unit kerja), kebutuhan JF dari rekomendasi/penetapan dengan bezetting agregat Dashboard per jabatan dan jenjang. Status: **kurang** (pasti di bawah kebutuhan), **belum pasti** (kebutuhan melebihi angka yang diketahui, tetapi ada sel yang disamarkan Dashboard), **cukup/lebih**, atau **tanpa kebutuhan**. Sel kecil tampil **<5** (bukan nol) dan total minimal ditandai **≥N**. Instansi tanpa data bezetting di Dashboard tampil **belum ada data**, tidak dihitung sebagai nol. Perbandingan ini terpisah dari hitungan per unit kerja di halaman yang sama.

Kartu **Bezetting JF dari Dashboard (agregat)** menampilkan jumlah JF instansi itu per jabatan dan jenjang, disalin dari Dashboard setiap malam. Dashboard menyamarkan angka yang kurang dari 5 orang: sel itu tampil **<5** (bukan nol) dan total yang memuatnya tampil **≥N** (minimal). Hanya angka agregat; daftar pegawai dan perhitungan pensiun per orang tidak tersedia dari sumber ini.

Kartu **Proyeksi pensiun JF dari Dashboard (agregat)** menampilkan jumlah JF instansi yang pensiun per tahun menurut Dashboard, dengan aturan penyamaran yang sama (**<5**, **≥N**).

![Monitoring per instansi](/img/panduan/monitoring.png)

## Sumber angka existing

Selama peralihan, existing per unit dapat berasal dari dua sumber: **lokal** (pegawai yang tercatat di SIMONKEB, bawaan) atau **Dashboard** (agregat JF per unit kerja, tanpa data per orang; dipilih administrator server dengan `php artisan eksisting:sumber dashboard`). Pada sumber Dashboard, unit kerja yang belum dipadankan di menu *Padanan Unit SIASN* tampil **belum ada data existing**, bukan nol: posisinya tidak dihitung kosong dan tidak masuk angka kurang/lebih. Pensiun per orang tidak tersedia dari sumber ini.

## Kebutuhan sementara

Agar perhitungan tidak menunggu ABK selesai, administrator dan operator instansi dapat mengisi **kebutuhan sementara** di halaman rincian unit (klik nama unit):

1. Klik **Kebutuhan sementara** (posisi baru) atau ikon pensil pada baris jabatan yang belum punya ABK final.
2. Isi **jumlah** dan **dasar** (misalnya peta jabatan tahun lalu atau kesepakatan pimpinan). Isi **0** untuk menghapus.
3. Angka langsung dipakai di monitoring, usulan, proyeksi, dan redistribusi, dan ditandai *sementara*.

Begitu ABK posisi itu **difinalkan**, hasil ABK otomatis menggantikan kebutuhan sementara. Peringatan *ABK belum ada* tetap muncul sampai ABK selesai disusun.

## Dua jalur kebutuhan

Setiap instansi memakai salah satu jalur, yang diatur administrator di **Ubah Instansi → Jalur kebutuhan**:

| Jalur | Dasar kebutuhan | Peringatan *ABK belum ada* |
| --- | --- | --- |
| **Standar (ABK)** | Hasil ABK final | Tetap dibuat |
| **Manual dari existing** | Kebutuhan sementara yang diisi manual | Tidak dibuat |

Kedua jalur memakai fitur yang sama (monitoring, usulan, proyeksi, redistribusi). Posisi yang sudah punya ABK final selalu memakai hasil ABK, apa pun jalur instansinya.

### Mengisi kebutuhan sementara secara massal

Administrator dan operator instansi dapat mengisi banyak posisi sekaligus:

- **Isi dari existing / formasi** — di halaman monitoring instansi (seluruh instansi) atau halaman rincian unit (unit itu, mengikuti pilihan *Termasuk sub-unit*). Pilih sumber angka:
  - **Jumlah pegawai existing**: pegawai aktif per jabatan, dengan dasar *Existing per tanggal ...*.
  - **Formasi yang sudah ditetapkan**: total *jumlah ditetapkan* per unit dan jabatan dari usulan berstatus *ditetapkan*, dengan dasar *Formasi ditetapkan per tanggal ...*.

  Posisi yang sudah punya ABK final atau kebutuhan sementara **tidak diubah**. Setelah itu ubah angkanya per posisi lewat ikon pensil.

  Sebelum menulis, aplikasi menampilkan **pratinjau**: berapa posisi akan diisi, total kebutuhan, berapa yang dilewati, dan beberapa contoh. Klik **Isi sekarang** untuk melanjutkan.

  Salah isi? Selama 30 hari tombol **Batalkan pengisian terakhir** muncul di halaman monitoring instansi. Baris hasil pengisian itu dihapus, sedangkan baris yang sudah Anda ubah setelahnya **dipertahankan**.
- **Impor Excel** — klik **Template Excel**, isi kolom `kode_unit`, `kode_jabatan`, `jumlah`, dan `dasar`, lalu klik **Impor Excel**. Posisi yang sudah ada diperbarui; jumlah **0** menghapusnya. Baris yang gagal dilaporkan.

![Monitoring instansi: jalur kebutuhan dan isi massal](/img/panduan/monitoring-instansi.png)

### Persetujuan administrator (opsional)

Pada **Ubah Instansi** administrator dapat mengaktifkan *Isian kebutuhan sementara oleh operator perlu persetujuan administrator*. Bila aktif:

- Isian operator (manual, isi massal, maupun impor) berstatus **menunggu persetujuan** dan **belum dipakai** di monitoring, usulan, dan proyeksi. Posisinya ditandai *menunggu persetujuan*.
- Administrator melihat daftarnya di halaman monitoring instansi, lalu memilih **Setujui** atau **Tolak** per baris, atau **Setujui semua / Tolak semua**. Isian yang ditolak dihapus.
- Isian administrator langsung berlaku. Mengubah isian yang sudah disetujui oleh operator mengembalikannya ke status menunggu.

### Perbandingan dengan hasil ABK

Laporan **Perbandingan kebutuhan sementara dengan hasil ABK** (menu Laporan) menampilkan setiap posisi berkebutuhan sementara beserta kebutuhan ABK final-nya bila sudah ada, selisihnya, dan keterangan *ABK final menggantikan*, *masih sementara*, atau *menunggu persetujuan*. Gunakan untuk melihat dampak saat instansi beralih ke jalur standar.

## Kesiapan ABK

Halaman per instansi menampilkan **Kesiapan ABK**: persentase posisi yang memakai ABK final mutakhir, dibanding posisi dengan ABK lama, kebutuhan sementara, atau belum ada dasar sama sekali. Ini hanya informasi dan tidak menghalangi fitur apa pun.
