---
judul: "Tutorial lengkap: dari data kosong sampai penetapan"
ringkas: Ikuti satu contoh nyata, langkah demi langkah dan bergambar, dari menambah unit kerja sampai formasi terisi.
bagian: Dasar
urutan: 0
peran: [semua]
menu: []
---

Tutorial ini mengikuti **satu contoh** dari awal sampai akhir: *Pusat Data dan Informasi* memiliki 1 Pranata Komputer, padahal menurut beban kerjanya membutuhkan 3 orang. Kita akan menghitung kebutuhannya, mengusulkannya, sampai formasinya ditetapkan.

![Alur kerja SIMONKEB](/img/panduan/alur.png)

| Bagian | Dikerjakan oleh | Hasil |
| --- | --- | --- |
| Langkah 1–2 | Operator instansi | Unit kerja dan pegawai tercatat |
| Langkah 3–4 | Operator instansi | ABK final: kebutuhan 3 orang |
| Langkah 5–6 | Operator instansi | Usulan 2 orang diajukan |
| Langkah 7 | Verifikator BKN | Pertimbangan teknis 2 orang |
| Langkah 8 | Validator KemenPANRB | Penetapan 2 formasi dengan nomor SK |
| Langkah 9–10 | Operator instansi | Hasil seleksi tercatat dan terpantau |

> Angka merah pada gambar sesuai dengan nomor dalam kurung di teks, misalnya **(1)**. Semua nama, NIP, dan nomor SK pada gambar adalah contoh. Kerjakan latihan di server uji coba, jangan pada data sungguhan.

## Sebelum mulai

Pastikan administrator sudah menyiapkan:

1. **Instansi** Anda di menu **Instansi**.
2. **Jabatan** yang dipakai di menu **Jabatan**, lengkap dengan BUP.
3. **Akun Anda** di menu **Pengguna**, dengan peran *Operator Instansi* dan instansi yang benar.

Caranya ada di [Administrasi sistem](/panduan/16-administrasi). Cara masuk ada di [Mulai menggunakan SIMONKEB](/panduan/01-mulai).

## Langkah 1: tambah unit kerja

1. Buka **Organisasi & Unit Kerja** → **Tambah Unit**.
2. Pilih **Unit induk (1)**. Biarkan *tanpa induk* bila unit ini yang tertinggi.
3. Isi **Kode (2)**, misalnya `UK-050`. Kode ini dipakai saat impor Excel, jadi buat unik dalam satu instansi.
4. Isi **Nama unit kerja (3)**, jabatan pimpinan, dan eselon.
5. Klik **Simpan (4)**.

![Form tambah unit kerja](/img/panduan/tutorial-01-unit.png)

Unitnya banyak? Gunakan [impor Excel](/panduan/03-organisasi) atau [sinkron SIASN](/panduan/05-siasn).

## Langkah 2: catat pegawai yang sudah ada

1. Buka **Data Pegawai (Existing)** → **Tambah**.
2. Pilih **Unit kerja (1)** dan **Jabatan (2)**.
3. Isi **NIP (3)** 18 digit dan nama.
4. Isi **Tanggal lahir (4)**. Tanpa ini, pensiun pegawai tidak dapat diproyeksikan.
5. Pastikan **Aktif (5)** menyala, lalu klik **Simpan**. Hanya pegawai aktif yang dihitung sebagai *existing*.

![Form tambah pegawai](/img/panduan/tutorial-02-pegawai.png)

## Langkah 3: susun ABK

1. Buka **Manajemen ABK** → **Tambah ABK**, lalu pilih unit kerja dan jabatan yang sama seperti pada langkah 2.
2. Isi **Tahun ABK (1)**.
3. Klik **+ Baris (2)** untuk setiap uraian tugas, lalu isi volume, periode, dan norma waktunya **(3)**.
4. Lihat **kebutuhan pegawai (4)** yang langsung terhitung.

![Form ABK, tab uraian tugas](/img/panduan/abk-form.png)

Perhitungan contoh di atas:

| Uraian tugas | Volume | Setahun | Norma waktu | Beban kerja setahun |
| --- | --- | --- | --- | --- |
| Mengembangkan aplikasi | 12 per tahun | 12 | 6.000 menit | 72.000 menit |
| Memelihara server | 20 per bulan | 20 × 12 = 240 | 300 menit | 72.000 menit |
| Menangani gangguan | 4 per hari | 4 × 250 = 1.000 | 90 menit | 90.000 menit |
| Mencadangkan data | 1 per minggu | 1 × 50 = 50 | 300 menit | 15.000 menit |
| **Jumlah** | | | | **249.000 menit** |

249.000 ÷ 75.000 menit waktu kerja efektif = 3,32, dibulatkan menjadi **3 orang**.

Lengkapi juga tab **Informasi Jabatan** dan **Waktu Kerja & Proyeksi** (lihat [Manajemen ABK](/panduan/06-abk)), lalu klik **Simpan**.

## Langkah 4: finalkan ABK

Di halaman detail ABK, klik **Finalkan**. Setelah final, tombolnya berubah menjadi **Kembalikan ke draft (1)**.

![Detail ABK yang sudah final](/img/panduan/abk-detail.png)

Kartu di atas menunjukkan kebutuhan **3**, existing **1**, selisih **−2**.

> Langkah ini paling sering terlewat. **ABK draft tidak dihitung** di monitoring dan tidak ikut ditarik ke usulan.

## Langkah 5: buat usulan

1. Periksa dulu **Redistribusi Pegawai**: mungkin kekurangan bisa ditutup dengan memindahkan pegawai dari unit lain ([caranya](/panduan/07-perencanaan)).
2. Buka **Usulan Kebutuhan** → **Buat Usulan**.
3. Isi **Tahun anggaran (1)**, **Jenis ASN (2)**, dan **Perihal (3)**.
4. Unggah **Surat pengantar (4)** berformat PDF, maksimal 10 MB. Boleh menyusul selama usulan belum diajukan.
5. Klik **Simpan (5)**.

![Form buat usulan](/img/panduan/usulan-form.png)

## Langkah 6: isi rincian lalu ajukan

1. Klik **Tarik dari ABK (1)**, lalu **Ya, tarik**. Aplikasi menambahkan **semua** jabatan instansi yang kekurangan. Hapus baris yang tidak ingin diusulkan dengan tanda silang merah; pada contoh ini tersisa satu.
2. Periksa kolom **Diusulkan (2)**. Isinya: kebutuhan 3 − existing 1 + pensiun 0 − formasi belum terisi 0 = **2**.
3. Bila mengubah rincian, klik **Simpan rincian (3)**.
4. Jabatan lain dapat ditambah manual lewat formulir di bawah tabel **(4)**.
5. Klik **Ajukan Usulan (5)**.

![Rincian usulan](/img/panduan/usulan-rincian.png)

6. Isi catatan bila perlu, lalu klik **Ya, lanjutkan**. Setelah ini usulan terkunci dan Verifikator BKN menerima notifikasi.

![Konfirmasi pengajuan](/img/panduan/usulan-ajukan.png)

## Langkah 7: verifikasi dan pertimbangan teknis (BKN)

1. Verifikator BKN membuka **Usulan Kebutuhan (1)** → **Perlu tindakan (2)** → klik nomor usulan **(3)**.

![Daftar usulan yang perlu tindakan](/img/panduan/usulan-inbox.png)

2. Klik **Mulai Verifikasi**.
3. Isi **Rekomendasi BKN (1)** untuk setiap jabatan, paling banyak sebesar jumlah yang diusulkan.
4. Klik **Beri Pertimbangan Teknis (2)**.

![Layar verifikator BKN](/img/panduan/usulan-bkn.png)

Bila ada yang kurang, verifikator memilih **Kembalikan untuk Perbaikan (3)** dan wajib menulis catatan. **Tolak Usulan (4)** mengakhiri usulan; usulan yang ditolak tidak dapat diajukan ulang.

Operator melihat catatan pengembalian **(1)** di bagian atas usulan. Perbaiki, klik **Simpan rincian**, lalu **Ajukan Usulan (2)** lagi.

![Usulan yang dikembalikan](/img/panduan/usulan-dikembalikan.png)

## Langkah 8: validasi dan penetapan (KemenPANRB)

1. Validator membuka usulan dari tab **Perlu tindakan**, lalu klik **Mulai Validasi**.
2. Isi kolom **Ditetapkan (1)**, paling banyak sebesar rekomendasi BKN.
3. Isi **Nomor SK (2)** dan **Tanggal SK (3)**. Keduanya wajib.
4. Unggah **Berkas SK (4)** berformat PDF bila ada.
5. Klik **Tetapkan Kebutuhan (5)**.

![Layar penetapan](/img/panduan/usulan-tetapkan.png)

Semua tahap kini bertanda centang, dan operator menerima notifikasi.

![Usulan yang sudah ditetapkan](/img/panduan/usulan.png)

## Langkah 9: catat hasil seleksi

1. Buka **Pengisian Formasi**. Gunakan penyaring **(1)** untuk menampilkan yang belum terisi penuh.
2. Isi kolom **Terisi (2)** dengan jumlah orang yang sudah diangkat. Pada contoh: 1 dari 2.
3. Klik **Simpan perubahan (3)**.

![Pengisian formasi](/img/panduan/formasi.png)

> Kolom *Terisi* hanya mencatat realisasi formasi. **Data pegawai barunya tetap harus ditambahkan** lewat langkah 2, impor Excel, atau sinkron SIASN; bila tidak, angka existing tidak berubah.

## Langkah 10: pantau hasilnya

Buka **Monitoring Kebutuhan** → klik instansi → klik unit. Pada contoh ini existing masih 1 karena pegawai baru belum ditambahkan ke data pegawai.

![Monitoring unit](/img/panduan/tutorial-03-monitoring.png)

Tambahkan pegawai baru, dan angka existing naik menjadi 2 pada pembaruan berikutnya (paling lama 30 detik).

## Selanjutnya

- Ingin berlatih dengan berkas contoh yang lebih lengkap? Minta **paket uji coba** kepada administrator ([keterangan](/panduan/16-administrasi)).
- Banyak data? Pelajari [impor Excel pegawai](/panduan/04-pegawai) dan [impor ABK](/panduan/06-abk).
- Hubungkan dengan sistem lain: [Integrasi dengan aplikasi lain](/panduan/17-integrasi).
- Ada kendala? Lihat [Pertanyaan umum](/panduan/90-faq).
