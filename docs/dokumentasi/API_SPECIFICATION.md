# Spesifikasi API SIMONKEB

Dokumen ini memisahkan (A) API Dashboard yang **dipakai** KEB, (B) API yang **disediakan** KEB, dan (C) penyedia eksternal lain. Semua isi diambil dari kode (`app/Services/Pusbin`, `app/Services/Dashboard`, `app/Services/Siasn`, `routes/`), `INTEGRASI.md` A6, dan `docs/API-DASHBOARD.md`. Kontrak mesin-baca resmi DSB ada di proyek DSB: `skripsi/pusbin-laravel/docs/openapi.yaml` (**bukan** di repo ini; bila berbeda dari dokumen ini, OpenAPI DSB yang berlaku). Penanda: **[FAKTA]**, **[ASUMSI]**, **[PERLU DILENGKAPI TIM]**.

## A. API Dashboard (DSB) yang dipakai KEB

### A.1 Koneksi, autentikasi, dan batas

| Hal | Nilai | Sumber |
| --- | --- | --- |
| Base URL | Disimpan di tabel `api_connections` (kolom `base_url`, kunci `pusbin`), diatur admin di menu Integrasi. Dipakai tanpa akhiran `/`; semua jalur diawali `/api/v1`. Alamat nyata: **[PERLU DILENGKAPI TIM]** (tidak ada di repo; lokal pengembangan memakai host loopback). | `ApiConnections::http` |
| Autentikasi | Header `Authorization: Bearer pusbin_<token>`, `Accept: application/json`. Token dibuat admin DSB (satu klien per aplikasi per lingkungan), disimpan terenkripsi di `api_connections.token`, tidak pernah ditampilkan ulang atau dicatat. | `ApiConnections`, `INTEGRASI.md` A6 |
| Timeout | `api_connections.timeout` (detik, minimal 1). | `ApiConnections::http` |
| Saklar | `api_connections.is_active`; semua tarikan terjadwal hanya berjalan bila aktif. | `ApiConnections::aktif` |
| Log panggilan | `ApiConnections::catat` menulis metode, path tetap, status, durasi, galat singkat. Tidak memuat isi, NIP, atau nilai filter. | `ApiRequestLog` |
| Batas laju sisi DSB | `jf-detail`: 60/menit dan 1.000/hari per klien (Pengaturan Sistem DSB). `jf-ringkas`: 30/menit dan 300/hari per klien (bawaan DSB). Lainnya: **[PERLU DILENGKAPI TIM]** (lihat OpenAPI DSB). 429 membawa `Retry-After`. | OpenAPI DSB (dibaca dari `pusbin-laravel/docs/openapi.yaml`), `JfDetailController` |
| Batas laju sisi KEB | Pencarian NIP: 10/menit dan 100/hari per pengguna. Layar `/pegawai-jf`: `throttle:30,1`. | `RingkasNipService`, `routes/web.php` |

### A.2 Penanganan galat, fallback, dan retry (aturan baku)

| Respons | Arti | Perilaku KEB |
| --- | --- | --- |
| 200 | Sukses (untuk kirim: periksa `rejected`; HTTP 200 tidak berarti semua diterima) | Proses; `rejected>0` dicatat. |
| 401/403 | Token/izin/IP/scope salah | Kirim: status `gagal`, dijadwal ulang bertahap. Tarik: berhenti, catat; layar `/pegawai-jf` menampilkan "belum diberi izin". |
| 404 | Alamat/sumber tak ada | Permanen: berhenti, catat. |
| 409 | Konflik kunci idempoten | Kiriman `ditolak`, tidak diulang; "Kirim ulang" membuat kunci baru. |
| 422 | Data salah | Perbaiki data; kirim ulang dengan `versi` naik. |
| 429 | Kena batas laju | Tunggu `Retry-After` (bawaan 60 detik); layar menampilkan pesan batas tercapai. |
| 5xx / jaringan | Gangguan sementara | Ulang cepat 2 kali (jeda 500 ms) hanya untuk koneksi putus; selebihnya jadwal ulang outbox: 1, 5, 15, 30, 60, 120, 240, 480 menit, maksimal 9 percobaan. |

**Fallback:** tarikan agregat yang gagal mempertahankan salinan lama (ganti utuh dalam transaksi). Layar baca-tembus yang gagal menampilkan pesan status (`belum_aktif`, `batas`, `gangguan`, `tanpa_id`) tanpa menghentikan halaman. Fitur inti KEB berjalan tanpa Dashboard.

### A.3 Endpoint yang DIAMBIL (GET)

Semua mengikuti paginasi kursor `?after_id=<n>&limit=<≤500>`; jawaban `{data:[...], meta:{next_after_id, has_more, generated_at, ...}}`. `id` hanya kursor, bukan kunci tetap.

| Endpoint | Scope | Dipakai oleh | Isi/parameter | Disimpan di |
| --- | --- | --- | --- | --- |
| `GET /api/v1/ping` | (tanpa scope data) | Uji koneksi | - | tidak disimpan |
| `GET /api/v1/referensi`, `/referensi/{jenis}`, `/referensi/{jenis}/alias` | `referensi` | `SinkronReferensi` (02.00), `ReferensiCariController` | butir referensi (kode, nama, aktif, induk, atribut) dan alias | `referensi_jenis`, `referensi_item`, `referensi_alias` |
| `GET /api/v1/jf/bezetting` | `jf-agregat` | `DashboardJfSyncService` (02.30) dan `RekapDashboardService` bezetting (03.50) | `instansi_pembina_kode`, `per` (tanggal snapshot, opsional), `after_id`, `limit`. Baris: `instansi_siasn_id`, `instansi_nama`, `kel_jabatan_siasn_id`, `kel_jabatan_nama`, `jabatan_siasn_id`, `jenjang_kode`, `jenjang_nama`, `jenis_asn`, `jumlah` (null bila disamarkan <5), `disamarkan`, `terpetakan`. Meta: `total_baris`, `total_jumlah`, `belum_terpetakan`. | `kebutuhan_fakta` (berversi) dan `bezetting_dashboard` |
| `GET /api/v1/jf/pensiun` | `jf-agregat` | `RekapDashboardService` pensiun (03.55) | `instansi_siasn_id`, `kel_jabatan_siasn_id`, `jenjang_kode`, `tahun_pensiun`, `jumlah` (null bila disamarkan), `disamarkan` | `pensiun_dashboard` |
| `GET /api/v1/ukom/rekap` | `ukom` | `RekapDashboardService` (03.45) | per instansi × periode: daftar, batal, hadir, lulus, tidak lulus, tingkat lulus | `rekap_ukom` |
| `GET /api/v1/pembinaan/rekap` | `pembinaan` | `RekapDashboardService` (03.45) | per instansi: kegiatan diikuti, peserta hadir/terdaftar, konsultasi, terakhir dibina | `rekap_pembinaan` |
| `GET /api/v1/jf/ringkas/{nip}` | `jf-ringkas` | `RingkasNipService` (formulir pegawai) | Data minimum satu NIP (nama, instansi, jabatan). NIP tidak ditulis ke log (path dicatat sebagai `/api/v1/jf/ringkas/{nip}`). | tidak disimpan; ke formulir saja |
| `GET /api/v1/jf/daftar` | `jf-detail` | `DaftarJfService` (`/pegawai-jf`) | `instansi_siasn_id` **wajib**, `jabatan_siasn_id`, `jenjang_kode`, `after_id`, `limit` (KEB memakai 25; maks DSB 50). Baris: `nip`, `nama`, `instansi_siasn_id`, `jabatan_siasn_id`, `jabatan`, `jenjang_kode`, `jenjang`, `status` (`aktif`/`tidak_aktif`). | **tidak disimpan** (hanya memori permintaan) |
| `GET /api/v1/ingest/{dataset}/status` | status dataset | `integrasi:rekonsiliasi` (05.00) | status penerimaan dataset | status di tabel integrasi |

**Tidak dipakai:** `GET /api/v1/jf/asn` (scope `jf`, dicabut dari klien KEB; ADR-0002).

Contoh respons agregat (data palsu):

```json
{
  "data": [
    { "id": 1, "instansi_siasn_id": "KODE-INS-1", "instansi_nama": "Instansi Contoh",
      "kel_jabatan_siasn_id": "KEL-A", "kel_jabatan_nama": "Analis Contoh",
      "jenjang_kode": "MU", "jenjang_nama": "Ahli Muda", "jenis_asn": "PNS",
      "jumlah": null, "disamarkan": true, "terpetakan": true }
  ],
  "meta": { "count": 1, "next_after_id": null, "has_more": false, "generated_at": "2026-12-06T00:00:00+07:00" }
}
```

Aturan pengolahan: `jumlah: null` disimpan NULL, tidak pernah 0. Pencocokan lewat kode baku, bukan nama.

### A.4 Endpoint yang DIKIRIM (POST)

`POST /api/v1/ingest/{dataset}`, body `{"items":[...]}`, maksimal 500 item per batch, header `Idempotency-Key` (satu per batch, bermakna). Jawaban `{status: ok|partial, received, accepted, rejected, errors[{item, field, message}]}`.

| Dataset | Kunci unik | Field utama | Penyusun payload |
| --- | --- | --- | --- |
| `rekomendasi-jf` | `instansi_siasn_id` + `kel_jabatan_siasn_id` + `instansi_pembina_kode` | `status_rekom`, `jenis_rekom`, `status_menpan`, `surat[]` (jenis, nomor, tanggal), `versi` | `App\Integrasi\Sumber\RekomendasiJf` |
| `kebutuhan-jf` | `instansi_siasn_id` + `kel_jabatan_siasn_id` + `jenjang_kode` + `sumber_kebutuhan_kode` | `nilai` (null = dicabut), `tanggal_data`, `versi` | `App\Integrasi\Sumber\KebutuhanJf` |

Pemicu: setelah impor/ubah (outbox) dan rekonsiliasi harian; perintah `integrasi:kirim` tiap menit mengirim yang jatuh tempo. Sumber bezetting yang berasal dari Dashboard tidak dikirim balik (`sumber_data.kirim_ke_dashboard`). Dataset tambahan dapat dikonfigurasi di konsol Integrasi (tabel `integrasi_dataset`).

## B. API yang disediakan KEB

**[FAKTA]** KEB **tidak** menyediakan API untuk aplikasi lain: tidak ada `routes/api.php` (isi `routes/`: `web.php`, `integrasi.php`, `console.php`). Pertukaran data keluar dilakukan KEB **mendorong** ke Dashboard (A.4), bukan dengan membuka endpoint.

Satu-satunya endpoint mesin yang dibuka KEB:

| Endpoint | Auth | Isi |
| --- | --- | --- |
| `GET /health` | Tanpa login; `throttle:60,1` | `{status, waktu, versi, database, scheduler, antrean:{menunggu,gagal}}`; 503 bila DB tak terjangkau; `perlu_perhatian` bila scheduler terlambat atau ada job gagal. Tanpa data sensitif. |

Rute web lain (Inertia, sesi cookie + CSRF) bukan API publik. Rute `/integrasi/*` hanya admin (gate `kelola-integrasi`).

## C. Penyedia eksternal lain

### C.1 SIASN BKN

**[FAKTA]** `config/siasn.php`: mode `production`/lainnya menentukan URL; APIM (`SIASN_APIM_*`) dan SSO (`SIASN_SSO_*`) menghasilkan token berumur (`ttl` bawaan 3600 dan 43200 detik). Endpoint dapat diganti lewat env: `data_utama` (`/pns/data-utama/{nip}`), `ref_unor` (`/referensi/ref-unor`). Timeout 60 detik; verifikasi SSL aktif bawaan. Whitelist IP server di BKN diperlukan (`docs/DEPLOY.md` §8). Login SSO memakai OIDC (`SIASN_OIDC_*`), callback `/auth/siasn/callback` (throttle 20/menit), pencocokan akun hanya NIP. Rincian kontrak SIASN: **[PERLU DILENGKAPI TIM]** (dokumentasi BKN tidak ada di repo).

### C.2 API pembina BKN (jalur lama)

**[FAKTA]** `app/Services/JfPembina/JfPembinaClient` memakai `JFPEMBINA_*` untuk menyinkronkan data JF; akan dihentikan (KEB-05). Kontrak: **[PERLU DILENGKAPI TIM]**.

### C.3 Google Gemini

Lihat `AI_ENGINE_SPEC.md`.

## D. Daftar periksa kontrak saat mengubah integrasi

1. Ubah kontrak di DSB lebih dulu (lewat induk), lalu KEB.
2. Tambah/ubah tes dengan `Http::fake` dan data palsu.
3. Perbarui dokumen ini, `docs/API-DASHBOARD.md`, dan baris C2 di `INTEGRASI.md`.
4. Pastikan tidak ada NIP/nama/token pada log dan tes.
