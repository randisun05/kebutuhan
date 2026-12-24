# Skenario Uji Coba SIMONKEB

Satu cerita utuh dari instansi kosong sampai formasi terisi, memakai berkas yang sudah disediakan. Semua nama, NIP, dan nomor surat adalah contoh.

**Cerita:** Pemerintah Kabupaten Uji Coba punya 6 unit kerja dan 13 pegawai. Menurut beban kerja, kabupaten ini butuh 16 orang. Anda akan menghitungnya, mengusulkan kekurangannya, menetapkan 5 formasi, lalu mencatat 3 pegawai baru.

| Isi paket | Kegunaan |
| --- | --- |
| `SKENARIO.md` / `SKENARIO.pdf` | Langkah dan hasil yang diharapkan (dokumen ini) |
| `Lembar-Periksa.xlsx` | Langkah yang sama, dengan kolom LULUS/GAGAL dan catatan untuk diisi penguji |
| `berkas/` | Berkas impor yang benar dan PDF contoh |
| `berkas/salah/` | Berkas yang sengaja salah, untuk memastikan aplikasi menolaknya |

## Persiapan

> **Pakai server uji coba dengan database khusus uji.** Perintah di bawah menghapus seluruh isi database. Jangan pernah menjalankannya pada data sungguhan.

```bash
php artisan migrate:fresh --seed
```

Perintah itu mengisi data demo beserta akun pada tabel berikutnya. Skenario ini menambah instansi baru di samping data demo, jadi **jalankan perintah yang sama untuk mengulang dari awal**. Pastikan `LOGIN_MANUAL=true` di `.env`.

## Akun

| Peran | Email | Password | Instansi | Tersedia |
| --- | --- | --- | --- | --- |
| Administrator | `admin@simonkeb.test` | `password` | Semua | Dari data demo |
| Verifikator BKN | `bkn@simonkeb.test` | `password` | Semua | Dari data demo |
| Validator KemenPANRB | `kemenpan@simonkeb.test` | `password` | Semua | Dari data demo |
| Pimpinan | `pimpinan@simonkeb.test` | `password` | Semua, hanya baca | Dari data demo |
| **Operator uji** | `operator-uji@simonkeb.test` | `UjiCoba2027` | Pemerintah Kabupaten Uji Coba | **Dibuat pada langkah 1.4** |
| Operator lain | `kab-sjt@simonkeb.test` | `password` | Pemerintah Kabupaten Sejahtera | Dari data demo |
| Operator lain | `kot-mdn@simonkeb.test` | `password` | Pemerintah Kota Madani | Dari data demo |
| Operator lain | `prov-nsn@simonkeb.test` | `password` | Pemerintah Provinsi Nusantara | Dari data demo |
| Operator lain | `kl-adm@simonkeb.test` | `password` | Kementerian Administrasi Contoh | Dari data demo |

Agar tidak bolak-balik keluar-masuk, buka tiap peran di profil peramban atau jendela penyamaran yang berbeda.

> Password ini diketahui umum. Jangan pakai akun demo di server yang dapat diakses publik.

## Tahap 1: siapkan instansi, jabatan, dan akun

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 1.1 | admin | **Instansi** → **Tambah**. Kode `UJI-KAB`, nama `Pemerintah Kabupaten Uji Coba`, jenis *Pemerintah Kabupaten*. Simpan. | Instansi muncul di daftar. |
| 1.2 | admin | Tambah instansi lagi dengan kode `UJI-KAB`. | Ditolak: kode sudah dipakai. |
| 1.3 | admin | **Jabatan** → **Tambah**. Kode `JF-STAT-1`, nama `Statistisi Ahli Pertama`, jenis *Fungsional*, kategori *Keahlian*, jenjang `Ahli Pertama`, kelas `8`, batas usia pensiun `58`. Simpan. | Jabatan muncul di daftar. |
| 1.4 | admin | **Pengguna** → **Tambah**. Nama `Operator Uji Coba`, email dan password operator uji pada tabel akun, peran *Operator Instansi*, instansi *Pemerintah Kabupaten Uji Coba*. Simpan. | Pengguna muncul di daftar. |
| 1.5 | operator-uji | Masuk dengan akun baru. | Dashboard terbuka, semua angka 0. Menu Instansi, Jabatan, Pengguna, dan Log Audit tidak ada. |

![Membuat akun operator uji (1.4)](gambar/02-pengguna.png)

## Tahap 2: impor unit kerja

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 2.1 | operator-uji | **Organisasi & Unit Kerja** → **Impor Excel**, pilih `01-unit-kerja.xlsx`, klik **Impor ke Pemerintah Kabupaten Uji Coba**. | "6 ditambahkan, 0 diperbarui". Unit tampil bertingkat walau urutan baris di berkas acak. |
| 2.2 | operator-uji | Impor `salah/unit-kerja-salah.xlsx`. | "0 ditambahkan, 2 diperbarui. 4 baris gagal": nama kosong, kode kosong, eselon "V" tidak dikenal, dan kode induk "UC-999" tidak ditemukan. Eselon UC-012 menjadi kosong. |
| 2.3 | operator-uji | Impor ulang `01-unit-kerja.xlsx`. | "0 ditambahkan, 6 diperbarui". Tetap 6 unit, dan eselon UC-012 kembali III. |

![Hasil impor unit kerja (2.1)](gambar/03-unit-kerja.png)

![Daftar baris yang gagal (2.2)](gambar/04-unit-salah.png)

## Tahap 3: isi data pegawai

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 3.1 | operator-uji | **Data Pegawai (Existing)** → **Impor Excel**, pilih `02-pegawai.xlsx`, klik **Impor**. | "12 ditambahkan, 0 diperbarui". |
| 3.2 | operator-uji | Impor `salah/pegawai-salah.xlsx`. | "4 baris gagal": NIP 17 digit, kode unit salah, kode jabatan salah, nama kosong. Tidak ada pegawai yang bertambah. |
| 3.3 | operator-uji | Impor `salah/bukan-excel.txt` (pada jendela pemilih berkas, tampilkan semua jenis berkas). | Ditolak karena jenis berkasnya salah. |
| 3.4 | operator-uji | **Tambah**: unit *Bidang Pengadaan dan Informasi Kepegawaian*, jabatan *Analis Sumber Daya Manusia Aparatur Ahli Muda*, NIP `198903032014022012`, nama `Qori Percobaan`, tanggal lahir 3 Maret 1989. Simpan. | Total 13 pegawai aktif. |

![Impor pegawai yang salah (3.2)](gambar/05-pegawai-salah.png)

## Tahap 4: susun dan finalkan ABK

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 4.1 | operator-uji | **Manajemen ABK** → **Impor**, pilih `03-abk.xlsx`. | "8 ABK baru, 0 diperbarui, 14 uraian tugas". Semua berstatus draft. |
| 4.2 | operator-uji | **Tambah ABK**: unit *Bidang Aplikasi Informatika*, jabatan *Statistisi Ahli Pertama*, tahun `2027`. Tugas 1: `Menyusun publikasi statistik`, volume 12 per bulan, norma 600. Tugas 2: `Menganalisis data sektoral`, volume 100 per tahun, norma 600. Simpan sebagai draft. | Kebutuhan terhitung **2** (146.400 ÷ 75.000 = 1,95). |
| 4.3 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan masih **0**, karena ABK draft tidak dihitung. |
| 4.4 | operator-uji | Di **Manajemen ABK**, klik ikon gembok pada ke-9 ABK. | Semua berstatus final. Kebutuhan 16, sesuai tabel hitungan pada dokumen skenario. |
| 4.5 | operator-uji | Impor `salah/abk-salah.xlsx`. | "4 baris gagal": kode unit salah, volume bukan angka, periode "triwulan" tidak sah, dan satu ABK sudah final sehingga tidak ditimpa. |

![Form ABK Statistisi (4.2)](gambar/07-abk-form.png)

![Semua ABK sudah final (4.4)](gambar/08-abk-final.png)

Hitungan ABK yang harus muncul:

| Unit | Jabatan | Hitung | Kebutuhan | Existing |
| --- | --- | --- | --- | --- |
| Badan Kepegawaian dan Pengembangan SDM | Kepala Dinas / Kepala Badan | 0,96 | 1 | 1 |
| Badan Kepegawaian dan Pengembangan SDM | Analis SDM Aparatur Ahli Pertama | 3,88 | 4 | 2 |
| Sekretariat BKPSDM | Kepala Subbagian Umum dan Kepegawaian | 0,96 | 1 | 1 |
| Bidang Pengadaan dan Informasi Kepegawaian | Kepala Bidang | 0,96 | 1 | 1 |
| Bidang Pengadaan dan Informasi Kepegawaian | Analis SDM Aparatur Ahli Muda | 1,98 | 2 | 2 |
| Bidang Pengadaan dan Informasi Kepegawaian | Pranata Komputer Terampil | 0,96 | 1 | 0 |
| Bidang Aplikasi Informatika | Pranata Komputer Ahli Pertama | 3,32 | 3 | 1 |
| Bidang Aplikasi Informatika | Pranata Komputer Terampil | 0,96 | 1 | 3 |
| Bidang Aplikasi Informatika | Statistisi Ahli Pertama | 1,95 | 2 | 0 |
| **Jumlah** | | | **16** | **11** |

Dua Pengadministrasi Perkantoran di Dinas Komunikasi dan Informatika tidak punya ABK, sehingga total existing 13.

## Tahap 5: pantau dan pindahkan pegawai

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 5.1 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan 16, existing 13, kurang 7, lebih 4, jabatan kosong 2, pensiun ≤ 5 tahun 2. Penyaring kondisi *Belum ada ABK* menampilkan 1 posisi (Pengadministrasi Perkantoran). |
| 5.2 | operator-uji | Buka **Redistribusi Pegawai**. | Saran: pindahkan 1 *Pranata Komputer Terampil* dari Bidang Aplikasi Informatika ke Bidang Pengadaan dan Informasi Kepegawaian. |
| 5.3 | operator-uji | **Data Pegawai** → ubah `Joko Percobaan`: unit menjadi *Bidang Pengadaan dan Informasi Kepegawaian*, keterangan `SK Mutasi UJI/01`. Simpan, lalu buka lagi datanya. | Mutasi dan keterangannya tercatat di riwayat pegawai. |
| 5.4 | operator-uji | Buka lagi **Monitoring Kebutuhan**. | Kurang menjadi 6, lebih 3, jabatan kosong 1. |

![Monitoring sebelum mutasi (5.1)](gambar/09-monitoring-awal.png)

![Saran redistribusi (5.2)](gambar/10-redistribusi.png)

## Tahap 6: buat dan ajukan usulan

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 6.1 | operator-uji | **Usulan Kebutuhan** → **Buat Usulan**. Tahun `2027`, jenis PNS, perihal `Usulan Kebutuhan ASN 2027 Uji Coba`, surat pengantar `surat-pengantar-contoh.pdf`. Simpan. | Usulan berstatus Draft. |
| 6.2 | operator-uji | Langsung klik **Ajukan Usulan** tanpa mengisi rincian. | Ditolak: usulan belum memiliki rincian. |
| 6.3 | operator-uji | Klik **Tarik dari ABK**. | "4 rincian jabatan ditarik dari hasil ABK". Diusulkan: Analis SDM Ahli Pertama 3, Kepala Badan 1, Pranata Komputer Ahli Pertama 2, Statistisi 2. |
| 6.4 | operator-uji | Hapus baris **Kepala Dinas / Kepala Badan** dengan tanda silang merah. | Tersisa 3 baris, total usul 7. |
| 6.5 | operator-uji | Klik **Ajukan Usulan**. | Status Diajukan Instansi dan rincian terkunci. |

![Rincian usulan siap diajukan (6.4)](gambar/11-usulan-rincian.png)

Mengapa Analis SDM diusulkan 3: kebutuhan 4 − existing 2 + akan pensiun 1 (Citra) − formasi belum terisi 0. Kepala Badan ikut ditarik karena pejabatnya (Budi) akan pensiun, tetapi jabatan pimpinan tidak diisi lewat formasi, jadi barisnya dihapus.

## Tahap 7: verifikasi BKN

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 7.1 | bkn | Periksa lonceng notifikasi, lalu buka **Usulan Kebutuhan** → **Perlu tindakan** → usulan tadi. | Ada notifikasi usulan baru. Tombol Tetapkan tidak ada. |
| 7.2 | bkn | **Mulai Verifikasi**, lalu **Kembalikan untuk Perbaikan** tanpa catatan. | Ditolak: catatan wajib diisi. |
| 7.3 | bkn | Kembalikan dengan catatan `Lengkapi keterangan.` | Status Dikembalikan. |
| 7.4 | operator-uji | Buka usulan, isi kolom Keterangan pada satu baris, **Simpan rincian**, lalu **Ajukan Usulan**. | Catatan BKN terlihat di bagian atas. Status kembali Diajukan Instansi. |
| 7.5 | bkn | **Mulai Verifikasi**. Isi rekomendasi Analis SDM `4`, lalu **Beri Pertimbangan Teknis**. | Ditolak: jumlah harus antara 0 dan 3. |
| 7.6 | bkn | Isi rekomendasi: Analis SDM 3, Pranata Komputer 2, Statistisi `1`. **Beri Pertimbangan Teknis**. | Status Pertimbangan Teknis BKN, total rekomendasi 6. |

![Pengisian rekomendasi BKN (7.6)](gambar/12-bkn-rekomendasi.png)

## Tahap 8: penetapan KemenPANRB

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 8.1 | kemenpan | Buka usulan, **Mulai Validasi**, lalu **Tetapkan Kebutuhan** tanpa nomor SK. | Ditolak: nomor dan tanggal SK wajib diisi. |
| 8.2 | kemenpan | Ubah Ditetapkan untuk Analis SDM menjadi `2`. Nomor SK `UJI/SK/001/2027`, tanggal 15 Januari 2027, berkas `berkas-sk-contoh.pdf`. **Tetapkan Kebutuhan**. | Status Ditetapkan, total 5 formasi: Analis SDM 2, Pranata Komputer 2, Statistisi 1. |
| 8.3 | operator-uji | Periksa notifikasi, buka **Penetapan**, unduh berkas SK. | Penetapan tampil dan berkas terunduh. Kolom Formasi di monitoring berjumlah 5. |

![Penetapan KemenPANRB (8.2)](gambar/13-penetapan.png)

## Tahap 9: usulan kedua tidak menghitung dua kali

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 9.1 | operator-uji | Buat usulan tahun `2028`, perihal `Usulan Kebutuhan ASN 2028 Uji Coba`, lalu **Tarik dari ABK**. | 3 rincian: Analis SDM 1, Kepala Badan 1, Statistisi 1. Pesan menyebut 2 rincian dikurangi formasi yang belum terisi dan 1 jabatan dilewati (Pranata Komputer). |
| 9.2 | operator-uji | **Ajukan Usulan**. | Status Diajukan Instansi. |
| 9.3 | bkn | Buka usulan 2028, **Tolak Usulan** dengan catatan `Tunggu formasi 2027 terisi.` | Status Ditolak. Operator tidak punya tombol untuk mengajukannya lagi. |

![Rincian usulan 2028 (9.1)](gambar/14-usulan-kedua.png)

## Tahap 10: catat hasil seleksi

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 10.1 | operator-uji | **Pengisian Formasi**: isi Terisi Analis SDM `3`, **Simpan perubahan**. | Ditolak: melebihi formasi yang ditetapkan (2). |
| 10.2 | operator-uji | Isi Terisi: Analis SDM `1`, Pranata Komputer `2`, Statistisi `0`. Simpan. | Terisi 3 dari 5, belum terisi 2. Existing di monitoring masih 13. |
| 10.3 | operator-uji | Impor pegawai `04-pegawai-hasil-seleksi.xlsx`. | "3 ditambahkan, 0 diperbarui". |
| 10.4 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan 16, existing 16, kurang 3, lebih 3, jabatan kosong 1. Kolom Formasi tersisa 2. |

![Pengisian formasi (10.2)](gambar/15-formasi.png)

![Monitoring akhir (10.4)](gambar/16-monitoring-akhir.png)

Kebutuhan dan existing sama-sama 16, tetapi tetap ada kekurangan 3. Ini benar: kelebihan di satu jabatan tidak menutupi kekurangan di jabatan lain.

## Tahap 11: rekomendasi JF MASN

Data ini terpisah dari usulan di atas; angkanya tidak saling memengaruhi.

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 11.1 | bkn | **Rekomendasi JF MASN** → **Impor Excel**, pilih `05-rekom-jf.xlsx`. | "4 baris ditambahkan, 0 diperbarui, 0 tidak berubah." |
| 11.2 | operator-uji | Buka **Rekomendasi JF MASN**. | Hanya 2 baris milik kabupatennya, walau di berkas tertulis "Kab.". Baris Kota Percobaan tidak terlihat dan tombol Impor tidak ada. |
| 11.3 | kemenpan | Cari `Uji Coba`, ubah baris *Analis SDM Aparatur*. Isi penetapan Pertama 3, Muda 3, Madya 1 tanpa nomor surat. Simpan. | Ditolak: nomor surat MenPAN wajib diisi. Kolom selain penetapan tidak dapat diubah. |
| 11.4 | kemenpan | Isi nomor surat `UJI/MENPAN/01`, tanggal `10/12/2026`. Simpan. | Penetapan 7, status MenPAN Ditetapkan, berlabel manual. |
| 11.5 | bkn | Impor `06-rekom-jf-pembaruan.xlsx`. | "1 baris ditambahkan, 1 diperbarui, 1 tidak berubah. 1 baris yang pernah diubah manual tidak ditimpa. 1 catatan perlu diperiksa." Rekom Pertama Analis tetap 4, bukan 5. |
| 11.6 | bkn | Impor `salah/rekom-jf-tanpa-kolom-instansi.xlsx`. | Ditolak: format berkas tidak dikenali. Data tidak berubah. |
| 11.7 | bkn | Impor `salah/rekom-jf-isi-salah.xlsx`. | "1 baris ditambahkan" dengan 2 catatan: status "Sudah Beres" dan bezetting "dua" diabaikan. |

![Catatan setelah impor pembaruan (11.5)](gambar/17-rekom-jf.png)

## Tahap 12: hak akses, laporan, dan jejak

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 12.1 | kab-sjt | Buka alamat usulan 2027 tadi langsung di peramban (`/usulan/` diikuti nomornya). | Ditolak: tidak memiliki akses. |
| 12.2 | pimpinan | Buka **Monitoring Kebutuhan** → *Pemerintah Kabupaten Uji Coba*, lalu ketik alamat `/usulan/create`. | Monitoring terbuka. Halaman buat usulan ditolak. |
| 12.3 | operator-uji | Ketik alamat `/users`. | Ditolak: tidak memiliki akses. |
| 12.4 | operator-uji | Buka **Laporan**, unduh satu laporan sebagai Excel dan PDF. | Kedua berkas terunduh dan hanya memuat instansi uji. |
| 12.5 | admin | Buka **Log Audit**. | Memuat penambahan instansi, jabatan, pengguna, pegawai, ABK, dan rekomendasi JF di atas beserta pelakunya. |
| 12.6 | admin | **Instansi** → hapus *Pemerintah Kabupaten Uji Coba*. | Ditolak karena sudah punya usulan; sarannya nonaktifkan saja. |

## Setelah selesai

Kirim `Lembar-Periksa.xlsx` yang sudah diisi. Untuk langkah yang GAGAL, tulis di kolom catatan: pesan yang muncul, akun yang dipakai, dan sertakan tangkapan layar.

Belum tercakup karena perlu akses di luar aplikasi: sinkron SIASN dan login SSO ke server BKN, email sungguhan, dan uji beban.

## Untuk pengembang

- Seluruh angka di atas diperiksa otomatis oleh `tests/Feature/SkenarioUjiCobaTest.php` memakai berkas yang sama.
- Ubah isi berkas di `scripts/buat-berkas-uji.php`, lalu jalankan `php scripts/buat-berkas-uji.php`. Lembar periksa dibuat dari tabel di dokumen ini.
- `node scripts/uji-coba.mjs` menjalankan skenario di peramban, memperbarui gambar, dan membuat ulang PDF.
