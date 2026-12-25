# Dokumen pengujian SIMONKEB

| Dokumen | Isi | Pembaruan |
| --- | --- | --- |
| [`uji-coba/SKENARIO.md`](uji-coba/SKENARIO.md) | Paket untuk penguji: akun, berkas impor, 53 langkah, dan lembar periksa | `php scripts/buat-berkas-uji.php`, lalu `node scripts/uji-coba.mjs` |
| [`LAPORAN-PENGUJIAN.md`](LAPORAN-PENGUJIAN.md) (juga HTML dan PDF) | Hasil 70 skenario per fitur yang dijalankan skrip di peramban, termasuk hak akses dan galat | `node scripts/pengujian-manual.mjs` |
| `LAPORAN-PENGUJIAN.docx`, `Dokumentasi-Pengujian-SIMONKEB.docx` | **Arsip** pengujian 8 dan 13 November 2026 (sebelum v1.4.0); tidak ikut diperbarui | - |

Semua skrip memerlukan `MENU_UMUM=true` (menu untuk semua pegawai) dan mengubah data. Jalankan hanya pada database uji yang baru di-seed.
