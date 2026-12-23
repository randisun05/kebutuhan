# Cara memperbarui panduan pengguna

Panduan pengguna SIMONKEB tersimpan di `docs/panduan/*.md` dan tampil di aplikasi (menu **Panduan Pengguna**,
tombol **Bantuan** di setiap halaman, dan unduhan PDF). Panduan ikut ter-deploy bersama kode, jadi
**setiap perubahan fitur wajib disertai pembaruan panduan dalam commit/PR yang sama.**

## Yang otomatis

Bagian berikut dibangkitkan dari kode saat halaman dibuka, jadi **jangan ditulis manual**. Pakai penandanya:

| Penanda | Sumber |
| --- | --- |
| `{{ tabel_peran }}` | `App\Enums\Role` |
| `{{ akses_menu }}` | `resources/js/Components/Sidebar.vue` |
| `{{ status_usulan }}`, `{{ aksi_usulan }}` | `App\Enums\UsulanStatus`, `App\Services\UsulanWorkflow` |
| `{{ aturan_peringatan }}`, `{{ ambang_peringatan }}` | `App\Services\PeringatanService::ATURAN`, `config/simonkeb.php` |
| `{{ jenis_laporan }}` | `App\Services\LaporanService::JENIS` |
| `{{ konstanta_abk }}`, `{{ kategori_pej }}`, `{{ informasi_jabatan }}`, `{{ jenis_jabatan }}`, `{{ prioritas_usulan }}` | `App\Support\Referensi` |
| `{{ versi }}` | judul teratas `docs/panduan/perubahan.md` |

Penanda baru ditambahkan di `App\Services\PanduanService::blokDinamis()`.

## Yang dijaga test (CI gagal bila dilanggar)

`tests/Feature/PanduanTest.php` memastikan:

1. **Setiap menu di sidebar punya halaman panduan** (path menu tercantum di front matter `menu` salah satu berkas).
2. Semua penanda dikenal dan terganti, peran di front matter valid.
3. Semua gambar yang dirujuk ada di `public/img/panduan`.
4. Semua tautan antarhalaman `/panduan/...` menuju halaman yang ada.
5. `perubahan.md` memiliki versi `vX.Y.Z` yang valid.

## Langkah saat mengubah fitur

1. Ubah/tambah berkas di `docs/panduan/`. Format front matter:

   ```yaml
   ---
   judul: Judul halaman
   ringkas: Satu kalimat ringkasan.
   bagian: Monitoring & analitik   # pengelompokan di daftar panduan
   urutan: 40                      # urutan tampil
   peran: [semua]                  # atau [admin, operator_instansi, ...]
   menu: [/monitoring]             # path menu yang dijelaskan (dipakai tombol Bantuan)
   ---
   ```

2. Tambahkan entri di **atas** `docs/panduan/perubahan.md` dengan versi baru (`## vX.Y.Z — YYYY-MM-DD`).
   Pengguna yang belum membacanya akan melihat pemberitahuan "Ada pembaruan aplikasi".
   Naikkan versi: *patch* untuk perbaikan, *minor* untuk fitur baru, *major* untuk perubahan alur besar.
3. Bila tampilan berubah, perbarui semua gambar (sekitar 1,5 menit).
   **Skrip ini mengubah data**, jadi pakai hanya database demo:

   ```bash
   php artisan migrate:fresh --seed     # menghapus seluruh isi database!
   npm run bkn:tiruan                   # terminal lain: server tiruan BKN
   php artisan serve                    # terminal lain
   npm run panduan:gambar
   ```

   Daftar gambar, contoh tutorial, dan nomor penanda ada di `scripts/panduan-gambar.mjs`; diagram di
   `scripts/panduan-diagram.mjs`. Bila urutan nomor diubah, sesuaikan nomor **(1)**, **(2)** di teks panduan.
4. Jalankan `php artisan test` sebelum push.

## Server tiruan BKN

`npm run bkn:tiruan` meniru web service SIASN, SSO, dan API JF Pembina dengan data fiktif, untuk mencoba integrasi
tanpa kredensial. Arahkan `.env` lokal ke sana, lalu jalankan `php artisan config:clear` dan mulai ulang `php artisan serve`:

```ini
APP_URL=http://127.0.0.1:8000
QUEUE_CONNECTION=sync
SIASN_ENABLED=true
SIASN_BASE_URL=http://127.0.0.1:9100
SIASN_APIM_URL=http://127.0.0.1:9100/oauth2/token
SIASN_APIM_USERNAME=tiruan
SIASN_APIM_PASSWORD=tiruan
SIASN_SSO_URL=http://127.0.0.1:9100/auth/realms/public-siasn/protocol/openid-connect/token
SIASN_SSO_CLIENT_ID=tiruan
SIASN_SSO_USERNAME=tiruan
SIASN_SSO_PASSWORD=tiruan
SIASN_SSO_LOGIN=true
SIASN_OIDC_URL=http://127.0.0.1:9100/auth/realms/public-siasn
SIASN_OIDC_CLIENT_ID=tiruan
JFPEMBINA_ENABLED=true
JFPEMBINA_BASE_URL=http://127.0.0.1:9100
JFPEMBINA_APIM_URL=http://127.0.0.1:9100/oauth2/token
JFPEMBINA_SSO_URL=http://127.0.0.1:9100/auth/realms/public-siasn/protocol/openid-connect/token
```

Hapus baris `JFPEMBINA_CLIENT_ID`, `JFPEMBINA_CLIENT_SECRET`, dan `JFPEMBINA_AUTH_TOKEN` yang kosong agar nilai `SIASN_*` terpakai.
ID instansi pada data tiruan adalah `INST-CONTOH-01`. Untuk mencoba SSO, isi NIP salah satu pengguna dengan
`199001012015031001`, atau jalankan server dengan `SSO_NIP=<NIP pengguna>`. Jangan dipakai di produksi.
