# ADR-0002: KEB tidak menyalin data pribadi ASN dari Dashboard

- **Status:** Approved
- **Tanggal:** 2026-12-06 (keputusan pengguna, diteruskan induk; tercatat di `INTEGRASI.md` C2)

## Konteks

Dashboard menyediakan tiga tingkat data JF: agregat (`/jf/bezetting`, `/jf/pensiun`, scope `jf-agregat`), ringkasan satu NIP (`/jf/ringkas/{nip}`, scope `jf-ringkas`), dan daftar per orang (`/jf/asn`, scope `jf`; `/jf/daftar`, scope `jf-detail`). KEB sempat dipertimbangkan menyalin seluruh daftar ASN JF agar existing JF per instansi tersedia. Penyalinan memperbesar permukaan risiko (kebocoran, data usang yang berbeda dari Dashboard, tanggung jawab pelindungan data pribadi) padahal sumber kebenaran sudah ada di Dashboard. **[PERLU DILENGKAPI TIM]**: rujukan regulasi pelindungan data pribadi yang dipakai; repo tidak memuatnya dan paket ini tidak mengarangnya.

## Opsi

1. Salin seluruh ASN JF ke KEB (scope `jf`).
2. Tidak menyalin; simpan hanya angka agregat, tampilkan detail per orang secara baca-tembus saat dibutuhkan.
3. Tidak ada data per orang sama sekali.

## Keputusan

Opsi 2 (keputusan pengguna 6 Des 2026, "tidak perlu menyalin"):

- Scope `jf` **dicabut** dari klien KEB; `/jf/asn` tidak dipakai.
- Existing JF per instansi × jabatan × jenjang berasal dari agregat `/jf/bezetting`, disimpan sebagai angka saja. Sel yang disamarkan disimpan NULL, tampil "<5", total ditandai "minimal", tidak pernah dijumlah 0.
- Pensiun agregat dari `/jf/pensiun`. Pensiun per orang tidak tersedia dari sumber dan tidak diada-adakan.
- Detail per orang hanya lewat layar baca-tembus `/pegawai-jf` (scope `jf-detail`, filter instansi wajib, 25 per halaman, tanpa simpan, audit siapa dan instansi).
- Pencarian satu NIP untuk pengisian formulir (scope `jf-ringkas`) tidak menulis NIP ke log; nama di sesi hanya berupa sidik sha1.
- Pegawai non-JF dan unit kerja tetap manual.

## Konsekuensi

- Positif: tidak ada data pribadi dari Dashboard di basis data KEB; tidak ada ketidaksinkronan salinan; audit akses jelas.
- Negatif: layar detail bergantung pada ketersediaan dan batas laju Dashboard (60/menit, 1.000/hari per klien); existing JF hanya agregat dan sebagian disamarkan; ABK/usulan per unit tidak bisa memakai angka Dashboard (lihat ADR-0003).
- **Penyimpangan yang diketahui, kini diselesaikan:** tabel `jf_asn` jalur lama (API pembina, impor ujikom) berisi NIP serta nama (20.843 baris pada basis data pengembangan lokal). Pengguna memutuskan menghapusnya (7 Des 2026, KEB-05 final): kode jalur JF lama sudah dihapus (KEB-05 final); migrasi `2026_12_07_000000_hapus_jf_asn_data_pribadi` yang menghapus tabelnya **menunggu aba-aba induk** dan belum dijalankan di basis data lokal maupun produksi. Tes `TanpaDataPribadiJfTest` menjaga agar tidak ada tabel/kolom NIP atau nama ASN baru di luar `users`, `pegawais`, dan tabel contoh pemetaan referensi.
- Pengujian memakai `Http::fake` dengan data palsu; tes memeriksa NIP tidak muncul di log dan tabel pegawai tidak bertambah (`DaftarPegawaiJfTest`).

- **Pembaruan 7 Des 2026:** pegawai non-JF "bukan bagian kita"; KEB tidak menyimpan pegawai sama sekali. Tabel `pegawais` dipensiunkan bertahap setelah dependennya pindah ke agregat Dashboard (ADR-0005); `users.nip` (akun login) tetap.
- **Pembaruan 7 Des 2026 (final):** tabel `pegawais` dan sinkron SIASN per orang sudah dihapus (ADR-0006).
