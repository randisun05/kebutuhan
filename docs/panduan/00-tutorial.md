---
judul: "Tutorial lengkap: dari data kosong sampai penetapan"
ringkas: Ikuti satu contoh nyata, langkah demi langkah dan bergambar, dari menambah unit kerja sampai formasi terisi.
bagian: Dasar
urutan: 0
peran: [semua]
menu: []
untuk: umum
---

Tutorial ini mengikuti **satu contoh** dari awal sampai akhir: *Pusat Data dan Informasi* memiliki 1 Pranata Komputer, padahal menurut beban kerjanya membutuhkan 3 orang. Kita akan menghitung kebutuhannya, mengusulkannya, sampai formasinya ditetapkan.

![Alur kerja SIMONKEB](/img/panduan/alur.png)

| Bagian | Dikerjakan oleh | Hasil |
| --- | --- | --- |
| Langkah 1–2 | Operator instansi | Unit kerja tercatat dan terhubung ke data Dashboard |
| Langkah 3–4 | Operator instansi | ABK final: kebutuhan 3 orang |
| Langkah 5–6 | Operator instansi | Usulan 2 orang diajukan |
| Langkah 7 | Verifikator BKN | Pertimbangan teknis 2 orang |
| Langkah 8 | Validator KemenPANRB | Penetapan 2 formasi dengan nomor SK |
| Langkah 9–10 | Operator instansi | Hasil seleksi tercatat dan terpantau |

> Angka merah pada gambar sesuai dengan nomor dalam kurung di teks, misalnya **(1)**. Semua nama, NIP, dan nomor SK pada gambar adalah contoh. Kerjakan latihan di server uji coba, jangan pada data sungguhan.

## Sebelum mulai

Pastikan administrator sudah menyiapkan:

1. **Instansi** Anda di menu **Instansi**, lengkap dengan **ID Instansi SIASN**.
2. **Jabatan** yang dipakai di menu **Jabatan**, lengkap dengan **ID jabatan SIASN**.
3. **Akun Anda** di menu **Pengguna**, dengan peran *Operator Instansi* dan instansi yang benar.
4. **Sambungan ke Dashboard** di menu [Integrasi](/panduan/21-integrasi). Jumlah pegawai yang ada (*existing*) disalin dari sana setiap malam.

Caranya ada di [Administrasi sistem](/panduan/16-administrasi). Cara masuk ada di [Mulai menggunakan SIMONKEB](/panduan/01-mulai).

## Langkah 1: tambah unit kerja

1. Buka **Organisasi & Unit Kerja** → **Tambah Unit**.
2. Pilih **Unit induk (1)**. Biarkan *tanpa induk* bila unit ini yang tertinggi.
3. Isi **Kode (2)**, misalnya `UK-050`. Kode ini dipakai saat impor Excel, jadi buat unik dalam satu instansi.
4. Isi **Nama unit kerja (3)**, jabatan pimpinan, dan eselon.
5. Klik **Simpan (4)**.

![Form tambah unit kerja](/img/panduan/tutorial-01-unit.png)

Unitnya banyak? Gunakan [impor Excel](/panduan/03-organisasi).

## Langkah 2: padankan unit dengan data Dashboard

SIMONKEB tidak meminta Anda memasukkan pegawai. Jumlah pejabat fungsional per unit datang dari Dashboard; Anda cukup menunjukkan unit mana yang dimaksud.

1. Buka **Padanan Unit SIASN**. Setiap baris adalah satu unit menurut Dashboard **(1)**.
2. Pilih unit kerja yang sama di SIMONKEB **(2)**. Bila namanya mirip, klik **pakai usulan**.
3. Klik **Simpan (3)**. Tandanya berubah menjadi *dipadankan*.

![Memadankan unit](/img/panduan/tutorial-02-padanan.png)

> Unit yang belum dipadankan tampil **belum ada data existing**, bukan nol. Dashboard hanya mengirim jabatan fungsional, jadi existing jabatan pimpinan dan pelaksana juga *belum ada data*. Lihat [Eksisting JF dan Padanan Unit](/panduan/04-pegawai).

## Langkah 3: susun ABK

1. Buka **Manajemen ABK** → **Tambah ABK**, lalu pilih unit kerja dari langkah 1 dan jabatan *Pranata Komputer Ahli Pertama*.
2. Isi **Tahun ABK (1)**.
3. Klik **+ Baris (2)** untuk setiap uraian tugas, lalu isi volume, periode, dan norma waktunya **(3)**.
4. Lihat **kebutuhan pegawai (4)** yang langsung terhitung.

![Form ABK, tab uraian tugas](/img/panduan/tutorial-03-abk.png)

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

![Detail ABK yang sudah final](/img/panduan/tutorial-04-abk-final.png)

Kartu di atas menunjukkan kebutuhan **3**, existing **1**, selisih **−2**.

> Langkah ini paling sering terlewat. **ABK draft tidak dihitung** di monitoring dan tidak ikut ditarik ke usulan.

## Langkah 5: buat usulan

1. Periksa dulu **Redistribusi Pegawai**: mungkin kekurangan bisa ditutup dengan memindahkan pegawai dari unit lain ([caranya](/panduan/07-perencanaan)).
2. Buka **Usulan Kebutuhan** → **Buat Usulan**.
3. Isi **Tahun anggaran (1)**, **Jenis ASN (2)**, dan **Perihal (3)**.
4. Unggah **Surat pengantar (4)** berformat PDF, maksimal 10 MB. Boleh menyusul selama usulan belum diajukan.
5. Klik **Simpan (5)**.

![Form buat usulan](/img/panduan/tutorial-05-usulan.png)

## Langkah 6: isi rincian lalu ajukan

1. Klik **Tarik dari ABK (1)**, lalu **Ya, tarik**. Aplikasi menambahkan **semua** jabatan instansi yang kekurangan. Hapus baris yang tidak ingin diusulkan dengan tanda silang merah; pada contoh ini tersisa satu. **Periksa terutama jabatan yang existing-nya belum ada data:** aplikasi menghitungnya 0, sehingga jabatan pimpinan yang sebenarnya sudah terisi ikut tersaran.
2. Periksa kolom **Diusulkan (2)**. Isinya: kebutuhan 3 − existing 1 − formasi belum terisi 0 = **2**.
3. Bila mengubah rincian, klik **Simpan rincian (3)**.
4. Jabatan lain dapat ditambah manual lewat formulir di bawah tabel **(4)**.
5. Klik **Ajukan Usulan (5)**.

![Rincian usulan](/img/panduan/tutorial-06-rincian.png)

6. Isi catatan bila perlu, lalu klik **Ya, lanjutkan**. Setelah ini usulan terkunci dan Verifikator BKN menerima notifikasi.

![Konfirmasi pengajuan](/img/panduan/tutorial-07-ajukan.png)

## Langkah 7: verifikasi dan pertimbangan teknis (BKN)

1. Verifikator BKN membuka **Usulan Kebutuhan (1)** → **Perlu tindakan (2)** → klik nomor usulan **(3)**.

![Daftar usulan yang perlu tindakan](/img/panduan/tutorial-08-perlu-tindakan.png)

2. Klik **Mulai Verifikasi**.
3. Isi **Rekomendasi BKN (1)** untuk setiap jabatan, paling banyak sebesar jumlah yang diusulkan.
4. Klik **Beri Pertimbangan Teknis (2)**.

![Layar verifikator BKN](/img/panduan/tutorial-09-bkn.png)

Bila ada yang kurang, verifikator memilih **Kembalikan untuk Perbaikan (3)** dan wajib menulis catatan. **Tolak Usulan (4)** mengakhiri usulan; usulan yang ditolak tidak dapat diajukan ulang.

Operator melihat catatan pengembalian **(1)** di bagian atas usulan. Perbaiki, klik **Simpan rincian**, lalu **Ajukan Usulan (2)** lagi.

![Usulan yang dikembalikan](/img/panduan/tutorial-10-dikembalikan.png)

## Langkah 8: validasi dan penetapan (KemenPANRB)

1. Validator membuka usulan dari tab **Perlu tindakan**, lalu klik **Mulai Validasi**.
2. Isi kolom **Ditetapkan (1)**, paling banyak sebesar rekomendasi BKN.
3. Isi **Nomor SK (2)** dan **Tanggal SK (3)**. Keduanya wajib.
4. Unggah **Berkas SK (4)** berformat PDF bila ada.
5. Klik **Tetapkan Kebutuhan (5)**.

![Layar penetapan](/img/panduan/tutorial-11-tetapkan.png)

Semua tahap kini bertanda centang, dan operator menerima notifikasi.

![Usulan yang sudah ditetapkan](/img/panduan/tutorial-12-ditetapkan.png)

## Langkah 9: catat hasil seleksi

1. Buka **Pengisian Formasi**. Gunakan penyaring **(1)** untuk menampilkan yang belum terisi penuh.
2. Isi kolom **Terisi (2)** dengan jumlah orang yang sudah diangkat. Pada contoh: 1 dari 2.
3. Klik **Simpan perubahan (3)**.

![Pengisian formasi](/img/panduan/tutorial-13-formasi.png)

> Kolom *Terisi* hanya mencatat realisasi formasi. Angka *existing* baru naik setelah pegawai barunya tercatat di SIASN dan disalin lewat Dashboard pada malam berikutnya.

## Langkah 10: pantau hasilnya

Buka **Monitoring Kebutuhan** → klik instansi → klik unit. Pada contoh ini pegawai baru sudah tersalin: existing 2 dari kebutuhan 3, dan masih ada 1 formasi yang belum terisi.

![Monitoring unit](/img/panduan/tutorial-14-monitoring.png)

## Selanjutnya

- Ingin berlatih dengan berkas contoh yang lebih lengkap? Minta **paket uji coba** kepada administrator ([keterangan](/panduan/16-administrasi)).
- Banyak data? Pelajari [impor unit kerja](/panduan/03-organisasi) dan [impor ABK](/panduan/06-abk).
- Hubungkan dengan sistem lain: [Integrasi dengan Dashboard](/panduan/21-integrasi).
- Ada kendala? Lihat [Pertanyaan umum](/panduan/90-faq).
