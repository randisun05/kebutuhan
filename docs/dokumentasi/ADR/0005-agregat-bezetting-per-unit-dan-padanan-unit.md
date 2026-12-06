# ADR-0005: Agregat bezetting per unit dari Dashboard dan padanan unit

- **Status:** Diterima (7 Des 2026, keputusan pengguna lewat induk)
- **Konteks:** KEB-05 final (ADR-0002) menghapus penyimpanan data pribadi ASN, termasuk pegawai non-JF ("bukan bagian kita"). ABK, usulan, dan peringatan per unit tetap butuh angka eksisting per unit kerja. Dashboard menyediakan `GET /api/v1/jf/bezetting-unit` (scope `jf-agregat-unit`): jumlah JF per instansi x unor x jabatan x jenjang, tanpa penyamaran, tanpa NIP/nama.
- **Keputusan:**
  1. KEB boleh menyalin **agregat** itu ke `bezetting_unit_dashboard` (instansi_siasn_id, unor_id, unor_nama, jabatan, jenjang, jumlah, waktu salin). Ini diizinkan oleh ADR-0002 karena bukan data pribadi; tes menjaga agar tidak ada kolom NIP/nama.
  2. Penarikan per instansi KEB ber-ID SIASN (parameter wajib Dashboard), halaman `after_id`, malam hari (04.05) dan manual `integrasi:tarik-unit`. Satu instansi diganti hanya bila seluruh halamannya berhasil; gagal sebagian mempertahankan salinan lama; 429/401/403 menghentikan putaran.
  3. Kunci unit = `instansi_siasn_id + unor_id`, bukan nama (nama tidak unik per unor_id). Padanan ke `unit_kerjas` disimpan di `padanan_unit_siasn`, dibuat manual oleh admin/operator; kemiripan nama hanya usulan. Unit tanpa padanan tampil "belum dipadankan", bukan 0.
  4. Aturan data kosong: eksisting tanpa data Dashboard/padanan = "belum ada data", bukan 0.
- **Konsekuensi:** eksisting per unit hanya mencakup JF (Dashboard tidak menyalurkan non-JF). Fitur per orang di KEB (redistribusi pegawai, tautan pegawai-formasi, proyeksi pensiun per orang, kualitas data pegawai) tidak punya pengganti agregat dan dilaporkan terpisah ke induk.
- **Pembaruan 7 Des 2026:** sumber `lokal` dan saklar `eksisting:sumber` dihapus bersama tabel `pegawais` (ADR-0006); agregat Dashboard satu-satunya sumber.
