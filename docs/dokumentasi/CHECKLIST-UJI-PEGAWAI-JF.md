# Checklist uji layar `/pegawai-jf` (baca-tembus ke Dashboard)

Untuk induk dan pengguna sebelum aba-aba menjalankan migrasi penghapusan `jf_asn`. Tidak ada nilai rahasia di berkas ini.

## A. Konfigurasi yang dibutuhkan

| Di mana | Nama | Keterangan |
| --- | --- | --- |
| Tabel `api_connections` (menu Integrasi), kunci `pusbin` | `base_url`, `token`, `timeout`, `is_active` | Bukan `.env`. Token berprefiks `pusbin_`, harus memuat scope `jf-detail`. Isi/ubah lewat menu Integrasi, jangan ditampilkan. |
| `.env` | `APP_URL`, `DB_*`, `SESSION_*` (bawaan aplikasi) | Tidak ada variabel `.env` khusus untuk layar ini. |
| Data instansi (menu Instansi) | `siasn_instansi_id` | Wajib terisi pada instansi yang diuji; tanpa itu layar menampilkan status "tanpa ID". |
| Dashboard (DSB) | server menyala, `/api/v1/jf/daftar` aktif, IP server KEB diizinkan | Batas 60/menit dan 1000/hari per token. |

Variabel `.env` jalur lama (`JFPEMBINA_*`, `UJIKOM_DB_*`, `STARTER_IMPOR_UJIKOM`) sudah tidak dipakai; boleh dihapus dari `.env` server.

## B. Prasyarat sebelum menyalakan server (oleh induk)

1. DSB menyala dan `GET /api/v1/jf/daftar` menjawab untuk token KEB (induk yang memeriksa).
2. Koneksi `pusbin` aktif, **Uji koneksi** di menu Integrasi hijau.
3. Minimal satu instansi berkode `siasn_instansi_id` yang punya JF di Dashboard.
4. Akun uji: satu administrator dan satu operator instansi (instansi berbeda dari instansi yang diuji admin).

## C. Langkah uji dan hasil yang diharapkan

| # | Langkah | Hasil yang diharapkan |
| --- | --- | --- |
| 1 | Admin buka Pegawai, klik tautan **Daftar pegawai JF** | Halaman terbuka, ada pilihan instansi. |
| 2 | Pilih instansi ber-ID SIASN | Tabel pegawai JF dari Dashboard tampil (maks 25 baris per halaman), ada kursor "berikutnya". |
| 3 | Filter jabatan dan jenjang | Tabel menyempit sesuai filter. |
| 4 | Pilih instansi tanpa `siasn_instansi_id` | Pesan "instansi belum punya ID SIASN"; tidak ada panggilan ke Dashboard. |
| 5 | Operator buka halaman sama, coba ganti `instansi_id` di URL ke instansi lain | Tetap menampilkan instansinya sendiri (dipaksa). |
| 6 | Matikan token/koneksi (atau pakai token tanpa `jf-detail`) | Pesan status ("belum aktif" atau "gangguan") tanpa galat 500. |
| 7 | Buka halaman >30 kali dalam semenit | Dibatasi (HTTP 429). |
| 8 | Periksa **Log Audit** | Ada catatan akses (instansi dan halaman saja); **tidak** ada NIP/nama di log. |
| 9 | Periksa Integrasi, Log panggilan | Ada `GET /api/v1/jf/daftar` dengan status; tidak ada isi respons. |
| 10 | Periksa basis data lokal | Tidak ada baris baru di `pegawais` atau tabel lain akibat membuka halaman. |
| 11 | Muat ulang tab Monitoring instansi | Kartu bezetting, pensiun, dan perbandingan instansi tetap tampil. |

Lulus bila langkah 1-11 sesuai. Setelah itu induk memberi aba-aba: `php artisan migrate` (menghapus `jf_asn`, `jf_asn_sync_runs`, `jf_asn_sync_items`, kolom `ref_instansi_bkn.jf_asn_total` dan `jf_synced_at`, serta saklar lama di `pengaturan`). Rollback (`migrate:rollback --step=1`) hanya membuat ulang struktur kosong; data pribadi dipulihkan dari cadangan bila perlu.
