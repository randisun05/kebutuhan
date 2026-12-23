---
judul: Integrasi SIASN
ringkas: Menarik unit organisasi (unor) dan data utama PNS dari SIASN BKN.
bagian: Hulu — organisasi & data
urutan: 12
peran: [admin, operator_instansi]
menu: [/siasn]
---

Integrasi SIASN memperbarui data existing langsung dari BKN sehingga tidak perlu input ulang.

> Cara mengajukan akses, memasang, dan mengatasi kendala koneksi ada di [Integrasi dengan aplikasi lain](/panduan/17-integrasi).

> Integrasi aktif setelah administrator mengisi kredensial web service SIASN (dari BKN) di konfigurasi server. Status koneksi terlihat di kartu **Status koneksi**.

![Integrasi SIASN](/img/panduan/siasn.png)

## Urutan sinkronisasi yang disarankan

1. **Isi ID Instansi SIASN** pada data instansi (administrator) agar hanya unor instansi Anda yang ditarik.
2. **Sinkron unit organisasi (unor)** — unor SIASN dibuat/diperbarui menjadi unit kerja lengkap dengan hierarkinya.
3. **Petakan jabatan** — isi *ID jabatan SIASN* di referensi jabatan, atau pastikan nama jabatannya sama persis dengan SIASN.
4. **Sinkron data pegawai** — kosongkan kolom NIP untuk memperbarui semua PNS aktif **yang sudah tercatat di SIMONKEB**, atau tempel daftar NIP tertentu.

> Pegawai yang **belum tercatat** (termasuk hasil pengangkatan baru) dan **PPPK** tidak ikut bila kolom NIP kosong. Tempel NIP mereka agar ditarik.

> Bila ID Instansi SIASN kosong, **semua unor** yang diberikan SIASN akan ditarik ke instansi Anda. Isi dulu sebelum sinkron unor.

## Menjalankan sinkronisasi

Nomor mengikuti gambar di atas (gambar dibuat dengan server tiruan dan data contoh).

1. Administrator mengeklik **Uji koneksi (1)** dan memastikan hasilnya berhasil.
2. Pilih **instansi (3)** dan pastikan *ID instansi SIASN* di bawahnya sudah terisi.
3. Pilih jenis *Unit organisasi (unor)* **(4)**, lalu klik **Sinkronkan (6)**. Tunggu sampai riwayat menunjukkan *selesai*.
4. Ganti jenis menjadi *Data pegawai*, isi NIP **(5)** bila perlu (satu per baris atau dipisah koma), lalu klik **Sinkronkan (6)**.
5. Klik ikon ↻ pada **Riwayat sinkronisasi** untuk melihat hasilnya.

Kartu **Pemetaan kode (2)** menunjukkan berapa unit dan jabatan yang sudah terpetakan.

## Apa yang diperbarui

Untuk setiap NIP: nama, unit kerja, jabatan, golongan, pendidikan, tanggal lahir, TMT jabatan, dan status aktif (pegawai berstatus pensiun/berhenti/wafat di SIASN otomatis dinonaktifkan). Mutasi hasil sinkron tercatat di riwayat pegawai dengan keterangan *Sinkronisasi SIASN*.

Pegawai **baru** hanya ditambahkan bila unor dan jabatannya sudah terpetakan; bila belum, NIP tersebut dicatat sebagai gagal beserta alasannya.

## Riwayat sinkronisasi

Setiap proses tercatat: waktu, jenis, status (berjalan/selesai/gagal), jumlah berhasil & gagal, serta daftar pesan per NIP (klik tombol daftar).

![Hasil sinkronisasi pegawai](/img/panduan/siasn-hasil.png)

Pada contoh di atas **(1)**, 3 dari 5 NIP berhasil. Pesan **(2)** menjelaskan dua yang gagal:

- *jabatan … belum dipetakan*: isi ID jabatan SIASN pada referensi jabatan, lalu sinkronkan ulang NIP itu.
- *tidak ditemukan di SIASN*: periksa kembali NIP-nya.

Sinkron yang gagal juga memunculkan [peringatan dini](/panduan/13-peringatan).

Administrator dapat mengaktifkan **sinkron otomatis setiap malam**.
