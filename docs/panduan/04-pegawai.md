---
judul: Data pegawai existing
ringkas: Input manual, impor Excel, riwayat mutasi, dan status aktif pegawai.
bagian: Hulu — organisasi & data
urutan: 11
peran: [admin, operator_instansi]
menu: [/pegawai, /pegawai-jf, /padanan-unit, /kualitas-data]
---

**Eksisting JF (dari Dashboard)** (menu *Hulu → Eksisting JF*) menampilkan daftar pegawai JF per instansi yang dibaca langsung dari Dashboard, tanpa disalin ke SIMONKEB. Seluruh eksisting JF kini bersumber dari Dashboard; menu *Pegawai lokal (lama)* di bawahnya hanya memuat data lama yang sedang dipensiunkan secara bertahap.

## Padanan Unit SIASN

Agregat JF per unit kerja disalin dari Dashboard setiap malam (tanpa data per orang). Di menu **Padanan Unit SIASN**, administrator atau operator instansi memasangkan tiap unit menurut Dashboard dengan unit kerja di SIMONKEB. Kuncinya ID instansi dan ID unit SIASN, bukan nama. Aplikasi hanya mengusulkan padanan dari kemiripan nama; Anda yang menekan **Simpan**. Unit yang belum dipadankan tampil *belum dipadankan* dan tidak dihitung sebagai nol. Perubahan padanan tercatat di Log Audit.

Data pegawai aktif lokal adalah angka **existing** pada monitoring selama tahap peralihan. Ada tiga cara memperbaruinya: **manual**, **impor Excel**, dan **sinkron SIASN** (lihat [Integrasi SIASN](/panduan/05-siasn)).

## Menambah atau mengubah pegawai

1. Buka **Data Pegawai (Existing)** → **Tambah**.
2. Pilih instansi, unit kerja, jabatan; isi NIP (18 digit), nama, status (PNS/PPPK), golongan, pendidikan.
3. Isi **tanggal lahir** — dipakai menghitung **TMT pensiun** otomatis dari batas usia pensiun (BUP) jabatan.
4. Untuk pegawai baru hasil seleksi, pilih **Diangkat dari formasi** (opsional). Jumlah *terisi* di [Pengisian Formasi](/panduan/09-penetapan) bertambah otomatis, dan berkurang lagi bila pegawai dinonaktifkan atau dihapus.
5. Saat mengubah unit/jabatan/status, isi **Keterangan perubahan** (misalnya nomor SK mutasi) agar tercatat di riwayat.

Pegawai yang pensiun/berhenti cukup **dinonaktifkan** (hilangkan centang *Aktif*), jangan dihapus, agar histori tetap utuh.

## Isian otomatis dari NIP

Di formulir tambah/ubah, ketik NIP 18 digit (atau tekan **Cari**). **Nama, jabatan, dan instansi** dicari di Dashboard; jenjang ditampilkan bersama jabatan.

- **Pegawai JF** (NIP ditemukan): nama, instansi, dan jabatan mengikuti Dashboard dan **dikunci**. Unit kerja, golongan, pendidikan, dan tanggal tetap diisi di SIMONKEB.
- Saat mengubah pegawai lama yang isinya berbeda dari Dashboard, isian tidak berubah sampai Anda menekan **Pakai data Dashboard**.
- Kolom yang tidak punya padanan di SIMONKEB tetap dipilih manual. Pegawai non-JF diisi manual seluruhnya.
- Penguncian berlaku di formulir. Impor Excel dan sinkron SIASN juga **tidak mengubah kolom terkunci**: kolom lain tetap diperbarui, dan yang dilewati dilaporkan pada hasil impor atau riwayat sinkronisasi.
- Perubahan data di Dashboard tidak masuk otomatis; tekan **Cari** lalu simpan.
- Jabatan dan instansi dicocokkan lewat kode SIASN. Bila belum ada padanannya, Anda diberi tahu dan memilih sendiri; master baru tidak dibuat otomatis.
- Bila NIP tidak ditemukan (bukan JF MASN atau tidak aktif), isi manual. Pegawai ditandai **perlu diverifikasi**; tanda hilang bila pencarian berikutnya menemukannya dan data disimpan.
- Operator instansi hanya melihat data NIP yang menurut Dashboard berada di instansinya.
- Pencarian dibatasi 10 kali per menit dan 100 kali per hari per pengguna. Bila Dashboard terganggu atau izin belum diberikan, isian manual tetap bisa dipakai.

## Daftar pegawai JF MASN dari Dashboard

Di halaman **Data Pegawai**, tautan **Daftar pegawai JF MASN dari Dashboard** membuka daftar pegawai JF satu instansi (NIP, nama, jabatan, jenjang, status) yang **diambil langsung dari Dashboard saat halaman dibuka**. Daftar ini tidak disimpan di SIMONKEB. Filter jabatan dan jenjang tersedia, dan daftar tampil per halaman kecil. Operator instansi hanya melihat instansinya sendiri; setiap pembukaan halaman tercatat di Log Audit (siapa dan instansi, tanpa isi daftar).

## Impor dari Excel

Menu **Impor Excel** → pilih instansi → unggah berkas dengan kolom `nip, nama, kode_unit, kode_jabatan, status_kepegawaian, golongan, pendidikan, tanggal_lahir, tmt_jabatan`. NIP yang sudah ada diperbarui (mutasi tercatat di riwayat), NIP baru ditambahkan. Baris yang gagal ditampilkan beserta alasannya.

## Riwayat pegawai

Di halaman ubah pegawai terdapat **Riwayat jabatan & mutasi**: masuk/aktif, keluar/nonaktif, mutasi unit, dan pergantian jabatan — lengkap dengan waktu, keterangan, dan siapa/sumber perubahannya (manual, impor, SIASN). Riwayat inilah yang dipakai [Histori Existing](/panduan/12-histori).

## Filter

Filter berdasarkan unit (termasuk sub-unit), jenis jabatan, status aktif, atau **Pensiun ≤ 5 th** untuk melihat pegawai yang segera mencapai BUP.

## Kualitas data

Menu **Kualitas Data** memeriksa otomatis pegawai aktif satu instansi dan menampilkan jumlah temuan beserta contohnya (klik ikon pensil untuk langsung memperbaiki):

| Pemeriksaan | Tingkat |
| --- | --- |
| NIP bukan 18 digit angka | Tinggi |
| Tanggal lahir kosong (pensiun dan proyeksi tidak terhitung) | Tinggi |
| Tanggal lahir tidak wajar (umur < 17 atau > 75 tahun) | Tinggi |
| Masih aktif padahal sudah melewati TMT pensiun | Tinggi |
| Ditempatkan di unit kerja nonaktif | Sedang |
| Memakai jabatan nonaktif | Sedang |
| Kemungkinan data ganda (nama dan tanggal lahir sama) | Sedang |
| Golongan atau pendidikan kosong | Rendah |
| PNS belum pernah atau lama tidak disinkron SIASN (bila integrasi aktif) | Rendah |

Pemeriksaan ini hanya informasi dan tidak memblokir fitur apa pun.

Setiap pemeriksaan menampilkan beberapa contoh. Klik **Lihat semua temuan** untuk daftar lengkap dengan halaman dan **filter unit kerja**, atau **Unduh semua temuan** untuk mengekspor seluruh temuan instansi ke Excel.

![Kualitas data](/img/panduan/kualitas-data.png)
