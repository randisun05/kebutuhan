---
judul: Integrasi SIASN
ringkas: Menarik unit organisasi (unor) dan data utama PNS dari SIASN BKN.
bagian: Hulu — organisasi & data
urutan: 12
peran: [admin, operator_instansi]
menu: [/siasn]
---

Integrasi SIASN memperbarui data existing langsung dari BKN sehingga tidak perlu input ulang.

> Integrasi aktif setelah administrator mengisi kredensial web service SIASN (dari BKN) di konfigurasi server. Status koneksi terlihat di kartu **Status koneksi**.

![Integrasi SIASN](/img/panduan/siasn.png)

## Urutan sinkronisasi yang disarankan

1. **Pilih ID Instansi SIASN** pada data instansi (administrator, dipilih dari referensi Dashboard) agar hanya unor instansi Anda yang ditarik.
2. **Sinkron unit organisasi (unor)** — unor SIASN dibuat/diperbarui menjadi unit kerja lengkap dengan hierarkinya.
3. **Petakan jabatan** — isi *ID jabatan SIASN* di referensi jabatan, atau pastikan nama jabatannya sama persis dengan SIASN.
4. **Sinkron data pegawai** — kosongkan kolom NIP untuk semua PNS aktif instansi, atau tempel daftar NIP tertentu.

Kartu **Pemetaan kode** menunjukkan berapa unit dan jabatan yang sudah terpetakan.

## Apa yang diperbarui

Untuk setiap NIP: nama, unit kerja, jabatan, golongan, pendidikan, tanggal lahir, TMT jabatan, dan status aktif (pegawai berstatus pensiun/berhenti/wafat di SIASN otomatis dinonaktifkan). Mutasi hasil sinkron tercatat di riwayat pegawai dengan keterangan *Sinkronisasi SIASN*.

Pegawai **baru** hanya ditambahkan bila unor dan jabatannya sudah terpetakan; bila belum, NIP tersebut dicatat sebagai gagal beserta alasannya.

## Riwayat sinkronisasi

Setiap proses tercatat: waktu, jenis, status (berjalan/selesai/gagal), jumlah berhasil & gagal, serta daftar pesan per NIP (klik tombol daftar). Sinkron yang gagal juga memunculkan [peringatan dini](/panduan/13-peringatan).

Administrator dapat mengaktifkan **sinkron otomatis setiap malam**.

## Pemetaan unit organisasi (unor) SIASN

Unor di SIASN yang belum punya padanan unit kerja dicatat otomatis saat sinkron data pegawai dan tampil di kartu **Pemetaan unit organisasi (unor) SIASN**. Administrator maupun operator instansi dapat memilih **unit kerja** yang sesuai lalu **Simpan**; beberapa unor boleh dipetakan ke satu unit. Setelah itu jalankan **Sinkronkan** data pegawai lagi.

## Laporan hasil sinkron

Setiap sinkronisasi menghasilkan **notifikasi** (lonceng, dan email bila diaktifkan) berisi jumlah berhasil, gagal, serta jabatan dan unor yang belum dipetakan:

- Sinkron **terjadwal** dilaporkan ke administrator dan operator instansi yang bersangkutan.
- Sinkron **manual** dilaporkan ke pengguna yang menjalankannya.

Jabatan atau unor yang belum dipetakan juga memunculkan peringatan dini *Jabatan/unor SIASN belum dipetakan*.

## Pemetaan jabatan SIASN

Saat sinkron data pegawai, jabatan di SIASN dicocokkan ke jabatan SIMONKEB lewat **ID jabatan SIASN** yang diisi di referensi jabatan, lalu lewat **nama jabatan yang sama**. Jabatan yang belum ada padanannya dicatat otomatis di kartu **Pemetaan jabatan SIASN** pada halaman ini, lengkap dengan jumlah pegawai yang terdampak.

1. Gunakan kolom **Cari** atau centang **Belum dipetakan** untuk menyaring daftar.
2. Administrator memilih **jabatan SIMONKEB** yang sesuai untuk setiap baris, lalu klik **Simpan**. Bila ada jabatan dengan nama yang mirip, aplikasi menampilkan **Saran** beserta tingkat kemiripannya; klik saran itu untuk memilihnya, lalu periksa dan simpan. Operator instansi hanya dapat melihat.
3. Jalankan **Sinkronkan** data pegawai lagi: pegawai yang sebelumnya gagal karena jabatan belum dipetakan kini diproses.

Pemetaan berlaku untuk semua instansi. Memilih *belum dipetakan* menghapus pemetaan.

![Pemetaan jabatan SIASN](/img/panduan/siasn.png)

