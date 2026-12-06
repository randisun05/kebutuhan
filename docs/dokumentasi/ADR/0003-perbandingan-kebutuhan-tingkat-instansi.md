# ADR-0003: Perbandingan kebutuhan vs bezetting Dashboard di tingkat instansi

- **Status:** Approved
- **Tanggal:** 2026-12-06 (keputusan pengguna opsi (a), diteruskan induk)

## Konteks

Monitoring, ABK, Usulan, dan Peringatan dini menghitung kebutuhan vs existing per **posisi** (unit kerja × jabatan lokal) memakai tabel `pegawais`. Bezetting Dashboard hanya per **instansi × kelompok jabatan × jenjang**, sebagian disamarkan (kurang dari 5), dan KEB tidak punya pemetaan unit/jabatan lokal ke kode Dashboard untuk 656 instansi yang baru dimuat (belum ada unit, jabatan, ABK). Mengganti existing per unit dengan angka instansi menghasilkan perbandingan yang salah.

## Opsi

1. (a) Bandingkan di tingkat instansi saja: kebutuhan instansi (rekomendasi/penetapan, ditambah ABK bila ada) vs bezetting Dashboard per jabatan × jenjang.
2. (b) Biarkan per unit dari data lokal; Dashboard hanya kartu informasi.
3. Memetakan otomatis unit/jabatan lokal ke kode Dashboard.

## Keputusan

Opsi 1. Diimplementasikan di `BandingInstansiService` (commit `49a156e`):

- Kebutuhan = sumber fakta jenis `kebutuhan` menurut urutan sumber (`sumber_data.urutan`), per jabatan pokok × jenjang. Tanpa nama sumber ditulis di kode.
- Status per sel: `kurang` (pasti), `belum_pasti` (kebutuhan melebihi angka diketahui, ada sel disamarkan), `cukup`, `lebih`, `tanpa_kebutuhan`.
- Instansi tanpa satu pun baris Dashboard: "belum ada data" (bukan 0); tanpa ID SIASN: pesan tersendiri.
- Bila instansi punya data Dashboard tetapi tidak ada baris untuk jabatan × jenjang tertentu, dianggap 0 pasti. **[ASUMSI]** bahwa Dashboard memuat semua kombinasi yang ada (sel kecil muncul sebagai baris disamarkan); perlu konfirmasi pemilik DSB.
- Tampil di Monitoring instansi, kartu Dashboard KEB, dan aturan peringatan `jf_kurang_dashboard` (hanya kekurangan pasti).
- Tidak dicampur ke hitungan per unit.

## Konsekuensi

- Positif: perbandingan benar secara dimensi; tidak ada angka nol palsu; jejak sel disamarkan jelas.
- Negatif: hanya instansi yang punya rekomendasi berkode SIASN yang tampil; ABK lokal (per unit) tidak ikut; hasil dua cara (per unit dan per instansi) dapat berbeda dan harus dibaca terpisah.
- Perubahan di masa depan (mis. pemetaan unit ke Dashboard) memerlukan ADR baru yang menggantikan ini.
