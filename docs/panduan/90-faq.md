---
judul: Pertanyaan umum (FAQ)
ringkas: Jawaban cepat untuk kendala yang sering ditemui.
bagian: Bantuan
urutan: 90
peran: [semua]
menu: []
---

### Kebutuhan jabatan saya 0 padahal ABK sudah diisi?

Pastikan ABK berstatus **final**. ABK draft tidak dihitung. Bila ada beberapa tahun, yang dipakai ABK final tahun terbaru.

### Angka existing tidak berubah setelah saya menambah pegawai?

Pastikan pegawai berstatus **aktif** dan unit/jabatannya benar. Monitoring diperbarui otomatis tiap 30 detik; klik ↻ untuk segera memperbarui.

### Mengapa unit saya muncul di "tidak bergerak"?

Tidak ada peristiwa pegawai (masuk, keluar, mutasi, ganti jabatan) yang menyentuh unit tersebut dalam periode yang dipilih. Bila memang ada perubahan di SIASN, jalankan [sinkron SIASN](/panduan/05-siasn).

### Login SSO SIASN berhasil di BKN tetapi ditolak SIMONKEB?

NIP Anda belum terdaftar sebagai pengguna atau akun Anda nonaktif. SSO hanya mencocokkan NIP, bukan email. Hubungi administrator.

### Form email dan password tidak muncul di halaman login?

Login manual sedang dimatikan administrator. Gunakan **Masuk dengan SSO SIASN**.

### Tombol "Ajukan Usulan" tidak berfungsi?

Usulan harus memiliki minimal satu rincian dengan jumlah > 0, dan perubahan rincian harus disimpan dulu (**Simpan rincian**).

### Bagaimana mengusulkan ulang usulan yang dikembalikan?

Buka usulan, perbaiki sesuai catatan terakhir (terlihat di bagian atas dan di riwayat), simpan, lalu klik **Ajukan Usulan** lagi.

### Formasi sudah diisi tetapi existing tidak bertambah?

Kolom *Terisi* hanya mencatat realisasi formasi. Tambahkan pegawai barunya di **Data Pegawai (Existing)**.

### Pegawai baru tidak muncul setelah sinkron SIASN?

Sinkron dengan kolom NIP kosong hanya memperbarui PNS yang sudah tercatat. Tempel NIP pegawai baru pada kolom NIP ([caranya](/panduan/05-siasn)).

### Impor pegawai atau ABK gagal karena kode unit atau jabatan tidak valid?

Unit kerja dan jabatan harus sudah ada sebelum pegawai dan ABK diimpor. Lihat [urutan pengisian data](/panduan/16-administrasi).

### Angka Rekomendasi JF MASN tidak muncul di monitoring?

Memang terpisah. Monitoring menghitung dari ABK final dan data pegawai; [Rekomendasi JF MASN](/panduan/18-rekom-jf) hanya catatan bezetting, rekomendasi, dan penetapan.

### Apakah aplikasi lain bisa mengambil data SIMONKEB?

Saat ini lewat unduhan Excel/PDF; API belum tersedia. Lihat [Integrasi dengan aplikasi lain](/panduan/17-integrasi).
