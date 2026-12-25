# Skenario Uji Coba SIMONKEB

Satu cerita utuh dari instansi kosong sampai formasi terisi, memakai berkas yang sudah disediakan. Semua nama, NIP, dan nomor surat adalah contoh.

**Cerita:** Pemerintah Kabupaten Uji Coba punya 6 unit kerja dan 8 pejabat fungsional (JF). Menurut beban kerja, jabatan fungsionalnya butuh 13 orang. Anda akan memadankan datanya, menghitung kebutuhan, mengusulkan kekurangan, menetapkan 4 formasi, lalu memantau 3 pejabat baru.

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

Perintah itu mengisi data demo beserta akun pada tabel berikutnya. Skenario ini menambah instansi baru di samping data demo, jadi **jalankan perintah yang sama untuk mengulang dari awal**. Pastikan `APP_ENV=local`, `LOGIN_MANUAL=true`, dan `MENU_UMUM=true` di `.env`; tanpa yang terakhir, menu ABK sampai formasi tidak tampil.

### Pengganti Dashboard

SIMONKEB tidak menyimpan pegawai per orang. Jumlah pegawai yang ada (existing) datang dari Dashboard, dan **hanya untuk jabatan fungsional**. Agar uji coba tidak bergantung pada Dashboard, pengelola server menjalankan perintah berikut pada langkah bertanda **server**. Datanya tiruan, dan perintahnya menolak berjalan di luar `APP_ENV=local`.

| Perintah | Langkah | Artinya |
| --- | --- | --- |
| `php scripts/uji-existing.php referensi` | 1.1 | Daftar ID instansi dan jabatan tersedia untuk dipilih |
| `php scripts/uji-existing.php awal` | 3.1 | Kondisi awal: 8 pejabat fungsional |
| `php scripts/uji-existing.php mutasi` | 5.3 | Satu Pranata Komputer Terampil sudah pindah bidang di SIASN |
| `php scripts/uji-existing.php seleksi` | 10.3 | Tiga pejabat baru hasil seleksi sudah tercatat di SIASN |

Pada pemakaian sebenarnya, angka ini ditarik dari Dashboard setiap malam.

## Akun

| Peran | Email | Password | Instansi | Tersedia |
| --- | --- | --- | --- | --- |
| Administrator | `admin@simonkeb.test` | `password` | Semua | Dari data demo |
| Verifikator BKN | `bkn@simonkeb.test` | `password` | Semua | Dari data demo |
| Validator KemenPANRB | `kemenpan@simonkeb.test` | `password` | Semua | Dari data demo |
| Pimpinan | `pimpinan@simonkeb.test` | `password` | Semua, hanya baca | Dari data demo |
| **Operator uji** | `operator-uji@simonkeb.test` | `UjiCoba2027` | Pemerintah Kabupaten Uji Coba | **Dibuat pada langkah 1.7** |
| Operator lain | `kab-sjt@simonkeb.test` | `password` | Pemerintah Kabupaten Sejahtera | Dari data demo |
| Operator lain | `kot-mdn@simonkeb.test` | `password` | Pemerintah Kota Madani | Dari data demo |
| Operator lain | `prov-nsn@simonkeb.test` | `password` | Pemerintah Provinsi Nusantara | Dari data demo |
| Operator lain | `kl-adm@simonkeb.test` | `password` | Kementerian Administrasi Contoh | Dari data demo |

Agar tidak bolak-balik keluar-masuk, buka tiap peran di profil peramban atau jendela penyamaran yang berbeda.

> Password ini diketahui umum. Jangan pakai akun demo di server yang dapat diakses publik.

## Tahap 1: siapkan instansi, jabatan, dan akun

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 1.1 | server | Jalankan `php scripts/uji-existing.php referensi`. | "Referensi ID instansi dan jabatan tiruan siap dipilih." |
| 1.2 | admin | **Instansi** → **Tambah**. Kode `UJI-KAB`, nama `Pemerintah Kabupaten Uji Coba`, jenis *Pemerintah Kabupaten*. Pada ID Instansi SIASN klik **Pilih** → *Pemerintah Kabupaten Uji Coba*. Simpan. | Instansi muncul di daftar. |
| 1.3 | admin | Tambah instansi lagi dengan kode `UJI-KAB`. | Ditolak: kode sudah dipakai. |
| 1.4 | admin | **Jabatan** → **Tambah**. Kode `JF-STAT-1`, nama `Statistisi Ahli Pertama`, jenis *Fungsional*, kategori *Keahlian*, jenjang `Ahli Pertama`, kelas `8`, batas usia pensiun `58`, ID jabatan SIASN **Pilih** → *Statistisi Ahli Pertama*. Simpan. | Jabatan muncul di daftar. |
| 1.5 | admin | Ubah 4 jabatan dan pilih ID jabatan SIASN yang namanya sama: `JF-ASDM-1`, `JF-ASDM-2`, `JF-PRAKOM-1`, `JF-PRAKOM-T`. | Keempatnya tersimpan. |
| 1.6 | admin | Ubah jabatan `JF-AK-1`, pilih ID jabatan SIASN *Statistisi Ahli Pertama*, Simpan. | Ditolak: ID sudah dipakai jabatan Statistisi. |
| 1.7 | admin | **Pengguna** → **Tambah**. Nama `Operator Uji Coba`, email dan password operator uji pada tabel akun, peran *Operator Instansi*, instansi *Pemerintah Kabupaten Uji Coba*. Simpan. | Pengguna muncul di daftar. |
| 1.8 | operator-uji | Masuk dengan akun baru. | Dashboard terbuka, semua angka 0. Menu Instansi, Jabatan, Pengguna, dan Log Audit tidak ada. |

![Membuat akun operator uji (1.7)](gambar/02-pengguna.png)

## Tahap 2: impor unit kerja

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 2.1 | operator-uji | **Organisasi & Unit Kerja** → **Impor Excel**, pilih `01-unit-kerja.xlsx`, klik **Impor ke Pemerintah Kabupaten Uji Coba**. | "6 ditambahkan, 0 diperbarui". Unit tampil bertingkat walau urutan baris di berkas acak. |
| 2.2 | operator-uji | Impor `salah/unit-kerja-salah.xlsx`. | "0 ditambahkan, 2 diperbarui. 4 baris gagal": nama kosong, kode kosong, eselon "V" tidak dikenal, dan kode induk "UC-999" tidak ditemukan. Eselon UC-012 menjadi kosong. |
| 2.3 | operator-uji | Impor ulang `01-unit-kerja.xlsx`. | "0 ditambahkan, 6 diperbarui". Tetap 6 unit, dan eselon UC-012 kembali III. |
| 2.4 | operator-uji | Impor `salah/bukan-excel.txt` (pada jendela pemilih berkas, tampilkan semua jenis berkas). | Ditolak karena jenis berkasnya salah. |

![Hasil impor unit kerja (2.1)](gambar/03-unit-kerja.png)

![Daftar baris yang gagal (2.2)](gambar/04-unit-salah.png)

## Tahap 3: padankan unit dengan data Dashboard

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 3.1 | server | Jalankan `php scripts/uji-existing.php awal`. | "Existing Pemerintah Kabupaten Uji Coba (tahap awal): 8 JF." |
| 3.2 | operator-uji | Buka **Padanan Unit SIASN**. | 3 unit di Dashboard, 3 belum dipadankan (8 JF belum terhitung). |
| 3.3 | operator-uji | Pada *Badan Kepegawaian dan Pengembangan SDM* dan *Bid. Pengadaan dan Informasi Kepegawaian*, klik **pakai usulan**, lalu **Simpan**. | Keduanya bertanda *dipadankan*. |
| 3.4 | operator-uji | *Bidang Aptika* tidak punya usulan. Pilih *Bidang Aplikasi Informatika*, lalu **Simpan**. | 0 belum dipadankan. |
| 3.5 | operator-uji | Buka **Monitoring Kebutuhan**. | Existing 8, kebutuhan 0. |

![Usulan padanan unit (3.2)](gambar/05-padanan-unit.png)

## Tahap 4: susun dan finalkan ABK

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 4.1 | operator-uji | **Manajemen ABK** → **Impor**, pilih `02-abk.xlsx`. | "8 ABK baru, 0 diperbarui, 14 uraian tugas". Semua berstatus draft. |
| 4.2 | operator-uji | **Tambah ABK**: unit *Bidang Aplikasi Informatika*, jabatan *Statistisi Ahli Pertama*, tahun `2027`. Tugas 1: `Menyusun publikasi statistik`, volume 12 per bulan, norma 600. Tugas 2: `Menganalisis data sektoral`, volume 100 per tahun, norma 600. Simpan sebagai draft. | Kebutuhan terhitung **2** (146.400 ÷ 75.000 = 1,95). |
| 4.3 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan masih **0**, karena ABK draft tidak dihitung. |
| 4.4 | operator-uji | Di **Manajemen ABK**, klik ikon gembok pada ke-9 ABK. | Semua berstatus final. Kebutuhan 16, sesuai tabel hitungan pada dokumen skenario. |
| 4.5 | operator-uji | Impor `salah/abk-salah.xlsx`. | "4 baris gagal": kode unit salah, volume bukan angka, periode "triwulan" tidak sah, dan satu ABK sudah final sehingga tidak ditimpa. |

![Form ABK Statistisi (4.2)](gambar/07-abk-form.png)

![Semua ABK sudah final (4.4)](gambar/08-abk-final.png)

Hitungan ABK yang harus muncul:

| Unit | Jabatan | Hitung | Kebutuhan | Existing |
| --- | --- | --- | --- | --- |
| Badan Kepegawaian dan Pengembangan SDM | Analis SDM Aparatur Ahli Pertama | 3,88 | 4 | 2 |
| Bidang Pengadaan dan Informasi Kepegawaian | Analis SDM Aparatur Ahli Muda | 1,98 | 2 | 2 |
| Bidang Pengadaan dan Informasi Kepegawaian | Pranata Komputer Terampil | 0,96 | 1 | 0 |
| Bidang Aplikasi Informatika | Pranata Komputer Ahli Pertama | 3,32 | 3 | 1 |
| Bidang Aplikasi Informatika | Pranata Komputer Terampil | 0,96 | 1 | 3 |
| Bidang Aplikasi Informatika | Statistisi Ahli Pertama | 1,95 | 2 | 0 |
| **Jumlah jabatan fungsional** | | | **13** | **8** |
| Badan Kepegawaian dan Pengembangan SDM | Kepala Dinas / Kepala Badan | 0,96 | 1 | belum ada data |
| Sekretariat BKPSDM | Kepala Subbagian Umum dan Kepegawaian | 0,96 | 1 | belum ada data |
| Bidang Pengadaan dan Informasi Kepegawaian | Kepala Bidang | 0,96 | 1 | belum ada data |
| **Jumlah semua** | | | **16** | |

Dashboard hanya mengirim jabatan fungsional, jadi existing 3 jabatan pimpinan tidak diketahui. Ketiganya tidak ikut angka monitoring, sehingga kebutuhan di monitoring 13, bukan 16.

## Tahap 5: pantau dan pindahkan pegawai

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 5.1 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan 13, existing 8, kurang 7, lebih 2, jabatan kosong 2. Penyaring kondisi *Belum ada data existing* menampilkan 3 posisi (jabatan pimpinan). |
| 5.2 | operator-uji | Buka **Redistribusi Pegawai**. | Saran: pindahkan 1 *Pranata Komputer Terampil* dari Bidang Aplikasi Informatika ke Bidang Pengadaan dan Informasi Kepegawaian. |
| 5.3 | server | Pegawai itu dipindahkan di SIASN, bukan di SIMONKEB. Jalankan `php scripts/uji-existing.php mutasi`. | "Existing Pemerintah Kabupaten Uji Coba (tahap mutasi): 8 JF." |
| 5.4 | operator-uji | Buka lagi **Monitoring Kebutuhan**. | Kurang menjadi 6, lebih 1, jabatan kosong 1. |

![Monitoring sebelum mutasi (5.1)](gambar/09-monitoring-awal.png)

![Saran redistribusi (5.2)](gambar/10-redistribusi.png)

## Tahap 6: buat dan ajukan usulan

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 6.1 | operator-uji | **Usulan Kebutuhan** → **Buat Usulan**. Tahun `2027`, jenis PNS, perihal `Usulan Kebutuhan ASN 2027 Uji Coba`, surat pengantar `surat-pengantar-contoh.pdf`. Simpan. | Usulan berstatus Draft. |
| 6.2 | operator-uji | Langsung klik **Ajukan Usulan** tanpa mengisi rincian. | Ditolak: usulan belum memiliki rincian. |
| 6.3 | operator-uji | Klik **Tarik dari ABK**. | "6 rincian jabatan ditarik". Diusulkan: Analis SDM Ahli Pertama 2, Pranata Komputer Ahli Pertama 2, Statistisi 2, dan 3 jabatan pimpinan masing-masing 1. |
| 6.4 | operator-uji | Hapus 3 baris jabatan pimpinan (Kepala Dinas / Kepala Badan, Kepala Bidang, Kepala Subbagian) dengan tanda silang merah. | Tersisa 3 baris, total usul 6. |
| 6.5 | operator-uji | Klik **Ajukan Usulan**. | Status Diajukan Instansi dan rincian terkunci. |

![Rincian usulan siap diajukan (6.4)](gambar/11-usulan-rincian.png)

Analis SDM diusulkan 2 karena kebutuhan 4 − existing 2 − formasi belum terisi 0. Jabatan pimpinan ikut ditarik karena existing-nya belum ada datanya dan dihitung 0; jabatan itu tidak diisi lewat formasi, jadi barisnya dihapus.

## Tahap 7: verifikasi BKN

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 7.1 | bkn | Periksa lonceng notifikasi, lalu buka **Usulan Kebutuhan** → **Perlu tindakan** → usulan tadi. | Ada notifikasi usulan baru. Tombol Tetapkan tidak ada. |
| 7.2 | bkn | **Mulai Verifikasi**, lalu **Kembalikan untuk Perbaikan** tanpa catatan. | Ditolak: catatan wajib diisi. |
| 7.3 | bkn | Kembalikan dengan catatan `Lengkapi keterangan.` | Status Dikembalikan. |
| 7.4 | operator-uji | Buka usulan, isi kolom Keterangan pada satu baris, **Simpan rincian**, lalu **Ajukan Usulan**. | Catatan BKN terlihat di bagian atas. Status kembali Diajukan Instansi. |
| 7.5 | bkn | **Mulai Verifikasi**. Isi rekomendasi Analis SDM `3`, lalu **Beri Pertimbangan Teknis**. | Ditolak: jumlah harus antara 0 dan 2. |
| 7.6 | bkn | Isi rekomendasi: Analis SDM 2, Pranata Komputer 2, Statistisi `1`. **Beri Pertimbangan Teknis**. | Status Pertimbangan Teknis BKN, total rekomendasi 5. |

![Pengisian rekomendasi BKN (7.6)](gambar/12-bkn-rekomendasi.png)

## Tahap 8: penetapan KemenPANRB

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 8.1 | kemenpan | Buka usulan, **Mulai Validasi**, lalu **Tetapkan Kebutuhan** tanpa nomor SK. | Ditolak: nomor dan tanggal SK wajib diisi. |
| 8.2 | kemenpan | Ubah Ditetapkan untuk Analis SDM menjadi `1`. Nomor SK `UJI/SK/001/2027`, tanggal 15 Januari 2027, berkas `berkas-sk-contoh.pdf`. **Tetapkan Kebutuhan**. | Status Ditetapkan, total 4 formasi: Analis SDM 1, Pranata Komputer 2, Statistisi 1. |
| 8.3 | operator-uji | Periksa notifikasi, buka **Penetapan**, unduh berkas SK. | Penetapan tampil dan berkas terunduh. Kolom Formasi di monitoring berjumlah 4. |

![Penetapan KemenPANRB (8.2)](gambar/13-penetapan.png)

## Tahap 9: usulan kedua tidak menghitung dua kali

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 9.1 | operator-uji | Buat usulan tahun `2028`, perihal `Usulan Kebutuhan ASN 2028 Uji Coba`, lalu **Tarik dari ABK**. | "5 rincian jabatan ditarik": Analis SDM 1, Statistisi 1, dan 3 jabatan pimpinan. Pranata Komputer Ahli Pertama tidak muncul lagi karena 2 formasinya sudah ditetapkan. |
| 9.2 | operator-uji | **Ajukan Usulan**. | Status Diajukan Instansi. |
| 9.3 | bkn | Buka usulan 2028, **Tolak Usulan** dengan catatan `Tunggu formasi 2027 terisi.` | Status Ditolak. Operator tidak punya tombol untuk mengajukannya lagi. |

![Rincian usulan 2028 (9.1)](gambar/14-usulan-kedua.png)

## Tahap 10: catat hasil seleksi

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 10.1 | operator-uji | **Pengisian Formasi**: isi Terisi Analis SDM `2`, **Simpan perubahan**. | Ditolak: melebihi formasi yang ditetapkan (1). |
| 10.2 | operator-uji | Isi Terisi: Analis SDM `1`, Pranata Komputer `2`, Statistisi `0`. Simpan. | Terisi 3 dari 4, belum terisi 1. Existing di monitoring masih 8. |
| 10.3 | server | Pejabat baru sudah tercatat di SIASN. Jalankan `php scripts/uji-existing.php seleksi`. | "Existing Pemerintah Kabupaten Uji Coba (tahap seleksi): 11 JF." |
| 10.4 | operator-uji | Buka **Monitoring Kebutuhan**. | Kebutuhan 13, existing 11, kurang 3, lebih 1, jabatan kosong 1. Kolom Formasi tersisa 1. |

![Pengisian formasi (10.2)](gambar/15-formasi.png)

![Monitoring akhir (10.4)](gambar/16-monitoring-akhir.png)

Selisih kebutuhan dan existing hanya 2, tetapi kekurangannya 3. Ini benar: kelebihan di satu jabatan tidak menutupi kekurangan di jabatan lain.

## Tahap 11: hak akses, laporan, dan jejak

| No | Akun | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 11.1 | kab-sjt | Buka alamat usulan 2027 tadi langsung di peramban (`/usulan/` diikuti nomornya). | Ditolak: tidak memiliki akses. |
| 11.2 | pimpinan | Buka **Monitoring Kebutuhan** → *Pemerintah Kabupaten Uji Coba*, lalu ketik alamat `/usulan/create`. | Monitoring terbuka. Halaman buat usulan ditolak. |
| 11.3 | operator-uji | Ketik alamat `/users`. | Ditolak: tidak memiliki akses. |
| 11.4 | operator-uji | Buka **Laporan**, unduh satu laporan sebagai Excel dan PDF. | Kedua berkas terunduh dan hanya memuat instansi uji. |
| 11.5 | admin | Buka **Log Audit**. | Memuat penambahan instansi, jabatan, pengguna, dan ABK di atas beserta pelakunya. |
| 11.6 | admin | **Instansi** → hapus *Pemerintah Kabupaten Uji Coba*. | Ditolak karena sudah punya usulan; sarannya nonaktifkan saja. |

## Setelah selesai

Kirim `Lembar-Periksa.xlsx` yang sudah diisi. Untuk langkah yang GAGAL, tulis di kolom catatan: pesan yang muncul, akun yang dipakai, dan sertakan tangkapan layar.

Belum tercakup karena perlu akses di luar aplikasi: tarikan Dashboard yang sebenarnya, login SSO ke server BKN, email sungguhan, dan uji beban.

## Untuk pengembang

- Angka di atas diperiksa otomatis oleh `tests/Feature/SkenarioUjiCobaTest.php` memakai berkas yang sama.
- Data existing tiruan ada di `database/seeders/ExistingUjiCoba.php`; penyimpanannya memakai kode tarikan Dashboard yang asli.
- Ubah isi berkas di `scripts/buat-berkas-uji.php`, lalu jalankan `php scripts/buat-berkas-uji.php`. Lembar periksa dibuat dari tabel di dokumen ini.
- `node scripts/uji-coba.mjs` menjalankan skenario di peramban, memperbarui gambar, dan membuat ulang PDF.
