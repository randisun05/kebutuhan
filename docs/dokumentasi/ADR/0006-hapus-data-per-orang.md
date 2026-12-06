# ADR-0006: Penghapusan data per orang dari KEB

- **Status:** Diterima (7 Des 2026, keputusan pengguna lewat induk)
- **Konteks:** Dashboard (DSB) sudah menangani data per orang: peringatan data usang/pensiun, kualitas data, histori, laporan dan analitik pegawai. Fungsi ganda di KEB menyalin dan mengolah NIP serta nama (tabel `pegawais`), bertentangan dengan ADR-0002.
- **Keputusan:**
  1. KEB tidak menyimpan dan tidak mengolah data per orang. Dihapus: tabel `pegawais`, `pegawai_riwayats`, `siasn_sync_logs`, `siasn_jabatan_peta`, `siasn_unor_peta` (migrasi `2026_12_08_000000`, dijalankan di DB lokal setelah cadangan), input manual, impor Excel, template, ringkas NIP, perintah `siasn:sync`, layar Kualitas Data, Histori, Integrasi SIASN, serta peringatan berbasis pegawai.
  2. Fitur yang tetap berguna memakai agregat Dashboard: existing per unit (`bezetting_unit_dashboard` + `padanan_unit_siasn`), pensiun tingkat instansi per jabatan (`pensiun_dashboard`). Unit belum dipadankan = "belum ada data", bukan 0.
  3. Saklar `eksisting:sumber` dan cabang `lokal` di `MonitoringService` dihapus; Dashboard satu-satunya sumber.
  4. Sinkron struktur unit (unor) langsung dari SIASN dihapus. Struktur unit tetap manual/impor Excel + Padanan Unit. Bila nanti diperlukan lagi, diambil lewat Dashboard, bukan langsung ke SIASN.
  5. `users.nip` (akun login SSO) tetap.
- **Konsekuensi:** pensiun per orang, proyeksi pensiun per orang, dan histori pergerakan tidak tersedia di KEB. Rollback hanya dari cadangan DB (`down()` migrasi membuat struktur kosong).
