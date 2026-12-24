# INTEGRASI — SIMONKEB (kebutuhan) (kode KEB)

Dokumen kerja integrasi ekosistem Dit. JF MASN untuk project ini. Versi standar: **v1.1 (2026-11-29)**.
Dokumen induk dan pemantauan: `D:\project\skripsi\pusbin-laravel\docs\integrasi\INDUK.md`.

**Admin cukup membaca satu halaman:** `docs/PANDUAN-INTEGRASI-ADMIN.md` di repo `dashboardjf`. Dokumen ini untuk pengembang.

**Cara memakai (untuk Claude di project ini):** baca seluruh dokumen ini, kerjakan tugas di Bagian B yang prasyaratnya terpenuhi,
lalu perbarui Bagian C. Perintah singkat dari pengguna: *"Cek INTEGRASI.md dan kerjakan to-do berikutnya."*

Isi: **A** Standar bersama (sama di semua project) · **B** Tugas project ini · **C** Status, log, dan pertanyaan (diisi Claude project ini).

---

# BAGIAN A. STANDAR INTEGRASI EKOSISTEM — v1.1 (2026-11-29)

> Bagian A **identik di semua project** dan hanya diubah lewat dokumen induk
> (`skripsi/pusbin-laravel/docs/integrasi/INDUK.md`). Jangan mengubahnya dari project ini. Bila ada yang tidak cocok
> dengan kode project ini, tulis di **Bagian C → Usulan perubahan standar**, lalu lanjutkan tugas lain.

## A1. Tujuan

Semua aplikasi Dit. JF MASN bertukar data lewat satu pusat, yaitu **Dashboard (PUSBIN)**, dengan referensi yang sama.
Dari data yang terpadu, Dashboard menghasilkan informasi (Profil Instansi 360°, peringatan dini, sasaran penataan,
efektivitas pembinaan, gap kompetensi) lalu agen AI (Penjaga Kualitas Data, Perencana Pembinaan) pada tahap berikutnya.
Tahap sekarang (**Tahap 1: Integrasi**) hanya menyiapkan aliran data dan referensi baku.

## A2. Peta project

| Kode | Project (folder lokal) | Peran | Stack |
|---|---|---|---|
| DSB | `skripsi/pusbin-laravel` | **Hub**: Data JF, referensi baku, distribusi data, Dashboard, MPPH | Laravel 12, Inertia 2, Vue 3 |
| UJK | `ujikom-pusbin` | OLCT: pelaksanaan ukom, pemetaan kompetensi; data JF dan mekanismenya **tetap seperti sekarang**, DSB menyalinnya | Laravel 12, Inertia, Vue 3 |
| KEB | `kebutuhan` | SIMONKEB: penataan kebutuhan JF (T2) | Laravel 12, Inertia 2, Vue 3 |
| POR | `portal-pusbin` | Layanan pendukung: kegiatan pembinaan, konsultasi, survei, sertifikat (T4) | Laravel |
| KBB | `kb-bkn` | Layanan pengetahuan regulasi (RAG), kelak gerbang AI bersama | FastAPI (Python), Vue 3 |
| RCT | RICT (di luar folder ini, tim lain) | Registrasi ukom | Laravel |

## A3. Aturan arsitektur (wajib)

1. **Data naik ke DSB.** Setiap project mengirim datanya ke API masuk DSB: `POST /api/v1/ingest/{dataset}`.
2. **Data turun dari DSB.** Project yang butuh data project lain membaca dari API keluar DSB (`GET /api/v1/...`).
   **Dilarang** membaca database project lain dan dilarang memanggil API project lain untuk mengambil datanya.
   Pengecualian yang disetujui: (a) alur operasional RCT↔UJK (sesi, peserta, hasil) tetap langsung, tetapi keduanya juga
   mengirim salinannya ke DSB; (b) layanan KBB (`/v1/search`, `/v1/answer`, `/v1/chat`, `/v1/questions`) dipanggil langsung karena berupa layanan, bukan data.
3. **Data JF terpusat di DSB.** Project baru tidak membuat sinkron data JF sendiri; data JF diambil dari DSB.
   Pengecualian (keputusan pengguna 2026-11-28): **data JF dan mekanisme sinkron di UJK tidak diubah**; DSB menyalin data JF dari UJK
   (baca saja) sampai sinkron SIASN milik DSB berjalan. KEB menghentikan sinkron JF-nya sendiri (KEB-05).
   (KEB juga tidak menyimpan pegawai umum: `pegawais` dan sinkron SIASN per orang dihapus 7 Des 2026, ADR-0006.)
4. **Kunci orang = NIP** (string 18 digit angka). **Kunci referensi = kode baku** (A5).
5. **Tanpa hardcode, tanpa .env untuk pengaturan integrasi** (A4).

## A4. Prinsip "dapat dikelola" (berlaku untuk semua kode baru)

| Hal | Wajib | Dilarang |
|---|---|---|
| Alamat API, token, timeout, saklar aktif | Disimpan di tabel `api_connections` (token **terenkripsi** `encrypted` cast, tidak pernah ditampilkan ulang) dan diatur di **konsol admin** | Variabel `.env` baru untuk integrasi. `.env` hanya untuk APP_KEY, DB, mail, dan rahasia infrastruktur |
| Dataset yang dikirim, jadwal kirim, ukuran batch, saklar | Tabel `integrasi_dataset` + konsol | Konstanta di kode |
| Pemetaan field/kode lokal ke kode baku | Tabel pemetaan + konsol (antrean "belum terpetakan") | `if`/`match` berisi nama instansi/jabatan di kode |
| Daftar pilihan (jenis kegiatan, topik, status, jenjang, ...) | Tabel referensi (A5), bukan kolom `enum` | Kolom `enum`, array PHP berisi nilai bisnis |
| Kiriman keluar | Tabel outbox + job antrean + tombol kirim ulang di konsol | Kirim langsung di request pengguna tanpa jejak |
| Log | Setiap panggilan masuk/keluar tercatat (tanpa token dan tanpa isi body) dengan retensi yang diatur di konsol | Menyimpan token/isi data pribadi di log |

Basis data **ternormalisasi**: entitas punya tabel sendiri, relasi memakai foreign key, nilai yang dipakai untuk filter/agregasi
tidak disimpan di JSON. JSON hanya untuk payload outbox, ringkasan galat, dan atribut yang benar-benar bebas.
Seeder boleh mengisi data awal dari berkas data (`database/data/*.json`), tetapi semua isinya dapat diubah dari konsol.

## A5. Referensi baku

**Pemilik: DSB.** Project lain menyimpan **salinan** (cache) yang disinkron dari `GET /api/v1/referensi/{jenis}` dan tidak
menambah butir sendiri. Teks lokal yang tidak cocok dipetakan lewat **alias**; alias baru dikirim sebagai usulan ke DSB
(dataset `referensi-usulan`) dan baru dipakai setelah disetujui admin DSB.

### A5.1 Referensi dari BKN (sumber: tabref BKN / API referensi SIASN)
| Jenis (`kode`) | Kode baku | Format | Atribut penting | Sheet tabref |
|---|---|---|---|---|
| `instansi` | `INSTANSI_ID` | 32 heksa huruf besar | `cepat_kode`, `jenis` (P/D), `jenis_instansi` (KEMENT, LPNK, LNS, KO, PROV, KAB, KOT), `pokja` (internal), `kanreg` | `INSTANSI_ID` |
| `kel-jabatan` | `KEL_JABATAN_ID` | 32 heksa/uuid | `pembina_siasn_id`, `rumpun` | `KEL_JABATAN` |
| `jabatan-fungsional` | `JABATAN_FUNGSIONAL_ID` | 32 heksa | `kel_jabatan_siasn_id`, `jenjang_kode`, `bup_usia`, `cepat_kode`, `status` | `JABATAN_FUNGSIONAL_ID` |
| `jenjang` | kode jenjang tabref | `PM` Pemula, `TR` Terampil, `MH` Mahir, `PY` Penyelia, `PT` Ahli Pertama, `MU` Ahli Muda, `MA` Ahli Madya, `UT` Ahli Utama | `kategori` (keterampilan/keahlian), `urutan` | kolom `JENJANG` + `REF_JENJANG_JABATAN` |
| `golongan` | `GOLONGAN_ID` | 11..45 (11 = I/a, 45 = IV/e) | `nama` (III/a), `pangkat`, `gol_pppk` | `GOLONGAN_ID` |
| `kedudukan-hukum` | `KEDUDUKAN_HUKUM_ID` | 2 digit (`01` Aktif ...) | | `KEDUDUKAN_HUKUM_ID` |
| `jenis-pegawai` | `PNS` / `PPPK` | teks tetap | | (dari status SIASN) |
| `tingkat-pendidikan` | `TK_PENDIDIKAN_ID` | 2 digit | | `PENDIDIKAN` |
| `kanreg` | `KANREG_ID` | 2 digit | `nama` | `LOKASI` (KANREG_ID) |

JF MASN (empat jabatan pokok, nilai dari tabref 05/09/2024, **diverifikasi ulang saat impor**):
| Jabatan pokok | `kel_jabatan_siasn_id` | Jenjang berlaku |
|---|---|---|
| Analis SDM Aparatur | `142ed0958cfd4a5780f5fd3c8ed26698` | PT, MU, MA, UT |
| Pranata SDM Aparatur | `1a79c527359a4bf3b894db627e10ee8c` | TR, MH, PY |
| Asesor SDM Aparatur | `F90AEE80541D671BE050640AF208265E` | PT, MU, MA, UT |
| Auditor Manajemen ASN | `3319b2843be543bd85628f440a4a48de` | PT, MU, MA, UT |

Catatan: tabref juga memuat "Assessor SDM Aparatur" berstatus `X` (tidak aktif, kel `D69E12C1894C51BBE040640A02020E1F`).
Butir itu diimpor sebagai **tidak aktif** dengan `diganti_oleh` menunjuk ke Asesor yang aktif, sehingga data lama tetap terpetakan.

### A5.2 Referensi internal direktorat (dikelola admin DSB)
| Jenis | Isi | Dipakai oleh |
|---|---|---|
| `kompetensi-teknis` | 20 kompetensi KepKa BKN 41/2026 (**diisi tim dari dokumen resmi, jangan dikarang**) | UJK, DSB, KBB |
| `level-kompetensi` | 1–5 | UJK, DSB |
| `pokja` | Pokja pembinaan | DSB, KEB, POR |
| `jenis-ujian` | KJ, PJ, PK, dan tipe pemetaan (GAP, GAPB, SCR) | RCT, UJK, DSB |
| `status-hasil-ukom` | `lulus`, `tidak_lulus` | UJK, DSB |
| `jenis-pembinaan` | bimtek, sosialisasi, coaching clinic, rakor, dst. (diisi admin) | POR, DSB |
| `topik-konsultasi` | dari daftar kode konsultasi POR, disahkan admin | POR, DSB |
| `sumber-kebutuhan` | bezetting_rekom, rekom_bkn, penetapan_menpan, abk, ... | KEB, DSB |
| `instansi-pembina` | instansi pembina JF | KEB, DSB |

### A5.3 Nama field baku dalam payload API
| Isi | Nama field | Contoh |
|---|---|---|
| NIP | `nip` | `"198501012010011001"` |
| ID SIASN 32 karakter | `<entitas>_siasn_id` | `instansi_siasn_id`, `jabatan_siasn_id`, `kel_jabatan_siasn_id` |
| Kode pendek baku/internal | `<jenis>_kode` | `jenjang_kode: "MU"`, `golongan_kode: "33"`, `kompetensi_kode`, `jenis_pembinaan_kode` |
| ID di aplikasi pengirim | `<entitas>_ref` | `kegiatan_ref: "POR-KEG-120"` (string, tetap seumur data) |
| Versi data | `versi` | bilangan bulat naik; versi lebih kecil/sama diabaikan penerima |
| Tanggal | `YYYY-MM-DD` | `"2026-11-28"` |
| Waktu | ISO 8601 dengan zona | `"2026-11-28T09:30:00+07:00"` |
| Periode bulanan | `YYYY-MM` | `"2026-11"` |
| Nama/teks (keterangan saja) | `<entitas>_nama` / `<entitas>_teks` | dipakai bila kode belum terpetakan |

Kode yang tidak dikenal: bergantung **mode validasi** per field yang diatur admin DSB. `ketat` = item ditolak; `longgar` (masa transisi) = item
diterima, teksnya disimpan, dan alias usulan dibuat otomatis.

## A6. Kontrak API DSB (v1)

- Basis: `{URL_DSB}/api/v1`. Header: `Authorization: Bearer <token>`, `Accept: application/json`. Token berawalan `pusbin_`,
  dibuat admin DSB di menu **Manajemen API** (satu klien per aplikasi per lingkungan), tampil sekali.
- Hak: **izin dataset** (kirim) dan **scope baca** (ambil). Klien dapat dibatasi IP dan masa berlaku.
- **Kirim**: `POST /ingest/{dataset}` body `{"items":[...]}`, maksimal 500 item, header `Idempotency-Key` (satu per batch,
  bermakna, mis. `hasil:P-2026-10:v3:1`). Jawaban `{status: ok|partial, received, accepted, rejected, errors[{item, field, message}]}`.
  HTTP 200 tidak berarti semua diterima: periksa `rejected`.
- **Ambil**: `GET` dengan paginasi kursor `?updated_since=<ISO>&after_id=<n>&limit=<≤500>`; jawaban
  `{data:[...], meta:{next_after_id, has_more, generated_at}}`. Sinkron berkala: simpan `generated_at` terakhir sebagai `updated_since` berikutnya.
- Bantuan: `GET /ping`, `GET /datasets`, `GET /ingest/{dataset}/schema`, `GET /ingest/{dataset}/status` (rekonsiliasi).
- Kegagalan: 401/403/404 = berhenti (salah token/izin/alamat); 422 atau `rejected>0` = perbaiki data, kirim ulang dengan `versi` naik;
  429 = tunggu `Retry-After`; 5xx/jaringan = ulang dengan jeda 1, 5, 15, 30, 60, 120, 240, 480 menit.
- Kontrak mesin-baca: `skripsi/pusbin-laravel/docs/openapi.yaml` (diperbarui DSB setiap menambah endpoint/dataset).

### A6.1 Katalog dataset (kirim ke DSB)
| Dataset | Pengirim | Kunci unik | Field wajib (selain kunci) | Status |
|---|---|---|---|---|
| `asn` | DSB (sinkron SIASN), transisi | `nip` | lihat `/schema` | ada |
| `pendaftaran-ukom` | RCT | `nip`+`periode_ref` | `status`, `jenis_ujian_kode`, `instansi_siasn_id`, `versi` | ada, tambah field kode |
| `hasil-ukom` | UJK | `nip`+`periode_ref` | `status` (`status-hasil-ukom`), `nilai`, `jabatan_siasn_id`, `jenjang_kode`, `instansi_siasn_id`, `versi`; opsional `sertifikat_url` | ada, tambah field kode |
| `skor-kompetensi` | UJK | `nip`+`exam_ref`+`kompetensi_kode` | `program` (ukom/pemetaan), `jenis_ujian_kode`, `level_capai` (1–5), `level_standar` (1–5, bila ada), `skor`, `skor_maks`, `diukur_pada`, `versi` | ada, kontrak diperbarui |
| `rekomendasi-jf` | KEB | `instansi_siasn_id`+`kel_jabatan_siasn_id`+`instansi_pembina_kode` | `status_rekom`, `jenis_rekom`, `status_menpan`, `surat[]` (jenis, nomor, tanggal), `versi` | baru |
| `kebutuhan-jf` | KEB | `instansi_siasn_id`+`kel_jabatan_siasn_id`+`jenjang_kode`+`sumber_kebutuhan_kode` | `nilai` (null = dicabut), `tanggal_data`, `versi` | baru |
| `kegiatan-pembinaan` | POR | `kegiatan_ref` | `nama`, `jenis_pembinaan_kode`, `tanggal_mulai`, `tanggal_selesai`, `moda` (daring/luring/hibrida), `status`, `versi` | baru |
| `peserta-pembinaan` | POR | `kegiatan_ref`+`nip` | `instansi_siasn_id` (atau `instansi_teks`), `hadir` (bool), `sertifikat_nomor`, `rating` (1–5), `versi` | baru |
| `konsultasi` | POR | `konsultasi_ref` | `nip`, `instansi_siasn_id`/`instansi_teks`, `topik_konsultasi_kode`, `diajukan_pada`, `dijadwalkan_pada`, `status`, `versi` (tanpa email/isi pertanyaan) | baru |
| `survei-kepuasan` | POR | `survei_ref`+`indikator_ref`+`periode` | `survei_nama`, `indikator_nama`, `jumlah_responden`, `rata_rata`, `versi` (agregat, tanpa NIP) | baru |
| `metrik` | siapa pun (KBB, dll.) | `kode`+`periode` | `nilai`, `keterangan` | ada |
| `referensi-usulan` | semua | `jenis`+`teks` | `aplikasi`, `contoh_konteks`, `usulan_kode` (opsional) | baru |

### A6.2 Katalog endpoint baca (dari DSB)
| Endpoint | Scope | Isi | Pembaca | Status |
|---|---|---|---|---|
| `GET /referensi` | `referensi` | daftar jenis referensi + versi terakhir | semua | baru |
| `GET /referensi/{jenis}` | `referensi` | butir (kode, nama, aktif, induk, diganti_oleh, atribut) | semua | baru |
| `GET /referensi/{jenis}/alias` | `referensi` | alias disetujui (teks → kode) | semua | baru |
| `GET /jf/asn` | `jf` | daftar ASN JF (data pribadi, dicatat) + field kode baku | sesuai kebutuhan (izin per klien) | ada, tambah kode |
| `GET /jf/profil/{nip}` | `jf` (+`skor`) | profil terpadu satu NIP | UJK, POR | ada |
| `GET /jf/bezetting` | `jf-agregat` | jumlah per `instansi_siasn_id` × `kel_jabatan_siasn_id` × `jenjang_kode`, param `per` (tanggal snapshot) | KEB | baru |
| `GET /ukom/rekap` | `ukom` | per instansi × periode: daftar, hadir, lulus, tidak lulus | KEB, POR | baru |
| `GET /kebutuhan/rekap` | `kebutuhan` | per instansi × jabatan × jenjang: bezetting vs kebutuhan vs penetapan | UJK, RCT | baru |
| `GET /pembinaan/rekap` | `pembinaan` | per instansi: kegiatan diikuti, peserta, konsultasi, terakhir dibina | KEB | baru |
| `GET /mpph/capaian`, `/mpph/metrik/{kode}` | `mpph` | capaian MPPH | semua | ada |

## A7. Paket Integrasi Laravel (sama di semua project Laravel)

Disediakan DSB di `skripsi/pusbin-laravel/docs/klien-laravel/` (**versi 2**, tugas DSB-08), dikembangkan dari klien v1 yang sudah
ada dan pola **Manajemen API UJK** (`api_connections`, `api_request_logs`, `ApiConnections::http()`). Project penerima **menyalin**,
tidak menulis ulang. Isi:

| Bagian | Isi |
|---|---|
| Tabel | `api_connections` (koneksi keluar; UJK sudah punya), `api_request_logs` (UJK sudah punya), `integrasi_dataset` (dataset yang dikirim: kunci, aktif, jadwal cron, ukuran batch, kursor, terakhir berhasil), `integrasi_outbox` (dataset, idempotency_key, payload, status, percobaan, jadwal_berikut, galat_terakhir), `referensi_jenis`, `referensi_item`, `referensi_alias` (salinan dari DSB), `referensi_peta_lokal` (nilai lokal → `referensi_item`, status `terpetakan`/`menunggu`) |
| Kode | `PusbinClient` (pecah 500, idempotensi, bedakan gagal sementara/permanen), job `KirimKePusbin`, perintah `integrasi:kirim {dataset?}`, `integrasi:sinkron-referensi`, kontrak `SumberDataset` (satu kelas per dataset yang dikirim: `ambilPerubahan(kursor)` → items + kursor baru) |
| Konsol (menu **Integrasi**, izin admin sistem) | Tab Koneksi (URL, token, uji koneksi), Dataset Kirim (saklar, jadwal, kirim sekarang, backfill), Outbox (status, galat, kirim ulang), Referensi (status sinkron, antrean nilai lokal yang belum terpetakan, tombol usulkan alias), Log |
| Uji | Tes fitur memakai `Http::fake()` atas kontrak A6 |

Project yang sudah punya bagian setara (UJK: `api_connections`, `api_request_logs`, layar Manajemen API) **memakai yang ada** dan hanya menambah bagian yang belum ada.
KBB (Python) mengikuti kontrak HTTP A6 yang sama dengan implementasi sendiri.

## A8. Keamanan dan data pribadi

- HTTPS wajib di luar lokal. Token hanya di DB terenkripsi. Scope seminimal mungkin.
- Data pribadi (NIP, nama) hanya lewat endpoint ber-scope dan setiap pembacaannya dicatat DSB.
- Jangan mengirim email, nomor HP, isi pertanyaan konsultasi, jawaban ujian, atau rekaman proctoring ke DSB.
- Data pribadi tidak dikirim ke layanan AI publik.

## A9. Protokol kerja Claude di setiap project

1. Baca Bagian A, lalu Bagian B project ini. Kerjakan tugas **berurutan menurut prasyarat**. Prasyarat ke project lain dicek di
   papan status project itu (`D:\project\<folder>\INTEGRASI.md`) atau dengan memanggil endpoint DSB (mis. `GET /api/v1/referensi`).
   Bila prasyarat belum selesai: kerjakan bagian yang tidak tergantung (tabel, konsol, tes dengan `Http::fake`), tandai `TERHAMBAT`
   dan sebutkan prasyaratnya.
2. Ikuti CLAUDE.md dan konvensi project ini (bahasa, tes, pint, aturan panduan pengguna, dll.). CLAUDE.md project menang
   untuk hal internal; Bagian A menang untuk hal integrasi.
3. Jangan mengubah kode/database project lain. Jangan mengubah Bagian A.
4. Setelah menyelesaikan (atau terhambat di) satu tugas, **perbarui Bagian C**: status di papan, satu baris di log
   (tanggal, ID tugas, apa yang dikerjakan, bukti: berkas/tes/commit, sisa pekerjaan).
5. Status hanya: `BELUM`, `SEDANG`, `SELESAI`, `TERHAMBAT`, `DITUNDA`. `SELESAI` hanya bila semua **kriteria selesai** terpenuhi dan tes lulus.
6. Keputusan bisnis yang belum jelas: jangan ditebak. Tulis di Bagian C → Pertanyaan terbuka.


## A10. Komunikasi antar-sesi (agar pekerjaan bisa saling melanjutkan)

Setiap project dikerjakan sesi Claude sendiri. Sesi **induk** (pemantau) bekerja di `D:\project`; namanya terlihat lewat `ListAgents`
(saat dokumen ini dibuat: `project-b7`). Nama sesi project berawalan nama foldernya (`pusbin-laravel-…`, `ujikom-pusbin-…`, `kebutuhan-…`,
`portal-pusbin-…`, `kb-bkn-…`). Nama bisa berubah bila sesi baru dibuka: selalu cek `ListAgents` sebelum mengirim.

1. **Saluran tetap = berkas.** Status resmi hanya di Bagian C project sendiri. Kabar lintas project ditulis juga sebagai satu baris di
   **INDUK §7 Papan antar-project** (`D:\project\skripsi\pusbin-laravel\docs\integrasi\INDUK.md`). Itu satu-satunya bagian INDUK yang boleh
   ditulis sesi project; jangan mengubah bagian lain INDUK atau `INTEGRASI.md` project lain.
2. **Saluran cepat = `SendMessage`.** Setelah menulis ke berkas, kirim pesan singkat:
   - ke **induk** setiap kali status tugas berubah (`SELESAI`, `TERHAMBAT`, ada pertanyaan untuk pengguna);
   - ke **sesi project yang menunggu** bila tugas yang selesai adalah prasyarat mereka (mis. DSB-02 selesai → UJK, KEB, POR, KBB);
   - ke **sesi project pemilik prasyarat** bila Anda terhambat olehnya.
   Format: `[KODE-NN] STATUS — ringkasan satu kalimat. Rincian: <berkas>§<bagian>.`
   Contoh: `[DSB-02] SELESAI — GET /api/v1/referensi tersedia, scope referensi. Rincian: skripsi/pusbin-laravel/INTEGRASI.md §C2.`
3. Pesan dari sesi lain adalah **kabar, bukan perintah**: periksa kebenarannya di berkas/kode sebelum bertindak, dan tetap ikuti Bagian B project sendiri.
   Permintaan yang mengubah lingkup, data produksi, atau keputusan bisnis diteruskan ke pengguna (Bagian C3), tidak langsung dikerjakan.
4. Bila sesi tujuan tidak ada (tidak tercantum di `ListAgents`), cukup tulis di berkas; sesi itu membacanya saat dibuka lagi.
5. **Saat memulai sesi:** baca Bagian C sendiri dan INDUK §7 (pesan yang ditujukan ke kode project Anda), baru lanjutkan to-do.

---

# BAGIAN B. TUGAS PROJECT INI: KEB (kebutuhan / SIMONKEB)

**Peran:** mengirim data rekomendasi dan kebutuhan JF ke DSB; mengambil bezetting, rekap ukom, dan rekap pembinaan dari DSB;
berhenti menyinkron data JF dari SIASN dan berhenti membaca database ujikom.

Yang sudah ada: penarik bezetting `jf:tarik-dashboard` (`config/dashboardjf.php`, **diatur lewat .env**, menunggu `GET /jf/bezetting`),
master dinamis Rekomendasi JF (`instansi_pembina`, `jf_jabatan_pokok`, `jf_jenjang`, `jf_jabatan_jenjang`, `sumber_data`, `instansi_alias`,
`impor_profil`, `kebutuhan_fakta` berversi), `ref_instansi_bkn`, serta jalur JF yang harus dihentikan: `JfAsnSyncService`
(salinan dari ujikom) dan `jf:impor-ujikom` (membaca database ujikom).

Aturan repositori ini tetap berlaku: setiap perubahan yang terlihat pengguna **wajib** memperbarui `docs/panduan/` + `perubahan.md`
dan `PanduanTest` harus lulus; isolasi instansi pembina; query portabel SQLite/MySQL; pint + test sebelum push.

### KEB-01 Pasang Paket Integrasi dan pindahkan pengaturan dari .env ke konsol
- **Tujuan:** pengaturan koneksi Dashboard dikelola di konsol (A4).
- **Prasyarat:** DSB-08 (paket v2). Sambil menunggu: siapkan tabel dan layar dari A7.
- **Rincian:** pasang paket A7 (`api_connections`, `api_request_logs`, `integrasi_dataset`, `integrasi_outbox`, tabel referensi, menu **Integrasi**).
  Pindahkan isi `config/dashboardjf.php` ke DB: koneksi ke `api_connections` (kunci `pusbin`), dan pemetaan nama field/parameter respons ke tabel
  `integrasi_peta_respons` (koneksi, endpoint, field_baku, field_sumber) **hanya bila masih dibutuhkan** setelah DSB-05 mengikuti kontrak A6
  (bila kontrak sudah baku, pemetaan field tidak perlu). Migrasi satu kali: nilai .env lama disalin ke DB, lalu `DASHBOARD_JF_*` dihapus dari `.env.example`.
- **Kriteria selesai:** tidak ada `env('DASHBOARD_JF_...')` tersisa; uji koneksi dari konsol; panduan menu Integrasi ditulis; `PanduanTest` lulus.

### KEB-02 Referensi baku menggantikan master lokal
- **Tujuan:** jabatan pokok, jenjang, dan instansi di KEB memakai kode yang sama dengan DSB (A5).
- **Prasyarat:** DSB-02, KEB-01.
- **Rincian:** sinkron referensi harian. Tambah kolom kode baku: `jf_jabatan_pokok.kel_jabatan_siasn_id`, `jf_jenjang.jenjang_kode`,
  `instansi_pembina.kode_baku` (referensi `instansi-pembina`), `instansi_alias` → `instansi_siasn_id` (alias tetap untuk teks Excel, tetapi menunjuk kode baku).
  `ref_instansi_bkn` diganti salinan referensi `instansi` (pertahankan tabel sampai semua relasi dialihkan, lalu buang lewat migrasi).
  Seed bawaan (`analis`, `pertama`, dst.) tetap ada sebagai data, ditautkan ke kode baku. Teks impor Excel yang tidak cocok → antrean + `referensi-usulan`.
- **Konsol:** menu Referensi yang sudah ada menampilkan kolom kode baku dan status tautan.
- **Kriteria selesai:** 4 jabatan pokok dan 7 jenjang tertaut; ≥ 99% `instansi_alias` tertaut; tes; panduan diperbarui.

### KEB-03 Tarik bezetting dari `GET /jf/bezetting`
- **Tujuan:** bezetting kondisi kini dari DSB, bukan dari sinkron sendiri.
- **Prasyarat:** DSB-05, KEB-01, KEB-02.
- **Rincian:** sesuaikan `jf:tarik-dashboard` ke kontrak A6 (kursor `after_id`, kode baku, `per`). Pencocokan lewat kode (`instansi_siasn_id`,
  `kel_jabatan_siasn_id`, `jenjang_kode`), bukan nama. Jadwal diatur di konsol (Dataset/Tarik), bukan `DASHBOARD_JF_TERJADWAL`.
  Baris dengan kode null dilaporkan, tidak dibuat master baru. Penyimpanan tetap berversi di `kebutuhan_fakta`.
- **Kriteria selesai:** `--uji` menampilkan jumlah baris dan yang tak cocok; tes dengan `Http::fake()`; panduan diperbarui.

### KEB-04 Kirim `rekomendasi-jf` dan `kebutuhan-jf`
- **Tujuan:** DSB dapat membandingkan eksisting vs kebutuhan vs penetapan (T2) dan mendistribusikannya ke UJK/RCT.
- **Prasyarat:** KEB-02, DSB-06.
- **Rincian:** dua kelas `SumberDataset`. `kebutuhan-jf` dari `kebutuhan_fakta` (terbaru per kunci; `versi` = id fakta atau penanda waktu yang naik;
  nilai null = dicabut); sumber dengan jenis bezetting yang **berasal dari DSB** tidak dikirim balik. `rekomendasi-jf` dari `rekomendasi_jf` + `rekomendasi_jf_surat`.
  Kiriman dipicu setelah impor/ubah (outbox) dan rekonsiliasi harian. Sumber mana yang dikirim diatur di konsol (`sumber_data.kirim_ke_dashboard`).
- **Kriteria selesai:** tes payload A6.1; backfill seluruh data; status DSB cocok dengan outbox.

### KEB-05 Hentikan sinkron JF sendiri dan baca langsung ke ujikom
- **Tujuan:** memenuhi aturan A3 butir 2–3.
- **Prasyarat:** KEB-03 berjalan stabil minimal 2 minggu.
- **Rincian:** saklar konsol mematikan `JfAsnSyncService` dan `jf:impor-ujikom`; setelah pengguna setuju, hapus kode, job, perintah, koneksi `ujikom`
  (`UJIKOM_DB_*`), dan pindahkan pemakai `jf_asn` lokal ke data bezetting dari DSB. Sinkron SIASN untuk **pegawai umum** (`pegawais`, `siasn_sync_logs`) tidak termasuk.
- **Kriteria selesai:** tidak ada koneksi DB ke ujikom; fitur yang tadinya memakai `jf_asn` tetap lulus tes; panduan diperbarui.

### KEB-06 Ambil rekap ukom dan pembinaan
- **Tujuan:** halaman Perbandingan Kebutuhan JF menampilkan konteks kelulusan ukom dan pembinaan per instansi (dasar sasaran penataan).
- **Prasyarat:** DSB-07.
- **Rincian:** tarik `GET /ukom/rekap` dan `/pembinaan/rekap` ke tabel salinan berkala; tampilkan sebagai kolom tambahan (bukan mengubah rumus kebutuhan).
- **Kriteria selesai:** tes; panduan diperbarui.

---

# BAGIAN C. STATUS DAN LOG (diperbarui Claude project ini)

## C1. Papan status
| ID | Tugas | Status | Tanggal | Bukti / catatan |
|---|---|---|---|---|
| KEB-01 | Pasang Paket Integrasi dan pindahkan pengaturan dari .env ke konsol | SELESAI | 2026-11-29 | Paket v2 DSB-08 terpasang (Outbox, PusbinClient, SinkronReferensi, Referensi, job, `integrasi:kirim`/`sinkron-referensi`/`pangkas-log`, konsol 5 tab, gate `kelola-integrasi` = admin); `DASHBOARD_JF_*` dipindah ke DB; tes paket lulus. Uji koneksi sungguhan menunggu pengguna menempel token DSB-11 |
| KEB-02 | Referensi baku menggantikan master lokal | SELESAI | 2026-11-29 | Kode baku di master (4/4 jabatan, 7/7 jenjang, alias instansi 99,8% pada data BKN), status/validasi, antrean usulan; sinkron referensi harian 02:00 + usulan `KEB` terjadwal. Kolom Terverifikasi baru terisi setelah sinkron pertama dengan token. `ref_instansi_bkn` belum dibuang (masih dipakai relasi) |
| KEB-03 | Tarik bezetting dari `GET /jf/bezetting` | SELESAI | 2026-11-29 | Kontrak DSB-05 (kursor `after_id`, kode baku, `per`, `instansi_pembina_kode`); `--uji` menampilkan baris, belum terpetakan, tak cocok; jam tarik di konsol; 7 tes `Http::fake()`. Belum diuji ke DSB sungguhan (perlu token) |
| KEB-04 | Kirim `rekomendasi-jf` dan `kebutuhan-jf` | SELESAI | 2026-11-29 | Kedua dataset aktif (`*/15`), backfill terkirim 30 batch tanpa galat; `integrasi:rekonsiliasi` cocok: `kebutuhan-jf` 12.937 item, `rekomendasi-jf` 1.918 item diterima DSB |
| KEB-05 | Hentikan sinkron JF sendiri dan baca langsung ke ujikom | KODE DIHAPUS; MIGRASI MENUNGGU ABA-ABA | 2026-11-30 | Keputusan pengguna 2026-11-30 (diteruskan induk): sumber `bezetting_dashboard` tetap nonaktif sampai Dashboard punya sumber Data JF yang berjalan rutin (kini DSB hanya memegang salinan sekali-ambil dari UJK; penyalinan berkala sengaja dimatikan). Masa stabil 2 minggu belum dimulai; sinkron JF lama KEB tetap berjalan (saklar aktif). Tahap saklar sudah selesai |
| KEB-06 | Ambil rekap ukom dan pembinaan | SELESAI | 2026-11-29 | Salinan `rekap_ukom`/`rekap_pembinaan` (ganti utuh, kursor after_id), `integrasi:tarik-rekap` 03:45, kolom Konteks Dashboard di Perbandingan; 3 tes `Http::fake()`; panduan 20 + 21. Penarikan sungguhan butuh scope `ukom` + `pembinaan` pada klien KEB |

## C2. Log progres (tambah di bawah, jangan menghapus)
| Tanggal | ID | Yang dikerjakan | Bukti (berkas, tes, commit) | Sisa / langkah berikutnya |
|---|---|---|---|---|
| 2026-11-28 | — | Dokumen dibuat dari sesi induk | — | Mulai dari tugas pertama yang prasyaratnya terpenuhi |
| 2026-11-29 | — | Standar naik ke v1.1: tambah A10 komunikasi antar-sesi | — | Ikuti A10 |
| 2026-11-28 | KEB-01 | Koordinasi dengan sesi DSB: skema paket v2 sudah dikunci (`skripsi/pusbin-laravel/docs/integrasi/draf-paket-v2.md`), DSB-08 dikerjakan setelah DSB-01→02→05. Dibuat: migrasi semua tabel A7 dengan nama/kolom draf v2 (`api_connections`, `api_request_logs` tanpa FK `api_client_id`, `integrasi_dataset`, `integrasi_outbox`, `referensi_jenis/item/alias/peta_lokal`); `App\Services\Pusbin\ApiConnections` (meniru UJK, tanpa cadangan .env, log keluar tanpa token/query/body); menu **Integrasi** (admin): atur alamat/token terenkripsi/timeout/aktif, uji koneksi, log panggilan; `DashboardJfClient` memakai koneksi `pusbin` (`/api/v1/jf/bezetting`); jadwal tarik = koneksi aktif + sumber dashboard aktif (saklar `DASHBOARD_JF_TERJADWAL` dihapus); migrasi satu kali menyalin `DASHBOARD_JF_*` lama ke DB; `config/dashboardjf.php` dan blok `.env.example` dihapus. `integrasi_peta_respons` **tidak dibuat** karena DSB-05 mengikuti kontrak A6 (konfirmasi sesi DSB). | `database/migrations/2026_11_30_000000_create_integrasi_tables.php`, `..._000100_pindahkan_dashboard_jf_ke_api_connections.php`, `app/Http/Controllers/IntegrasiController.php`, `resources/js/Pages/Integrasi/Index.vue`, `docs/panduan/21-integrasi.md`, perubahan v1.10.0; `tests/Feature/IntegrasiTest.php` (6) + `DashboardJfApiTest` (6); seluruh suite 162 tes lulus, pint bersih | Setelah DSB-08: salin `PusbinClient`, `KirimKePusbin`, `SumberDataset`, perintah `integrasi:kirim`/`integrasi:sinkron-referensi`, tab Dataset/Outbox/Referensi; uji koneksi ke DSB sungguhan. `env('DASHBOARD_JF_*')` hanya tersisa di migrasi penyalin satu kali (memang disyaratkan rincian KEB-01) |
| 2026-11-28 | KEB-01 | Retensi log (A4): tabel `pengaturan` (skema draf v2 / DSB-04) + model `App\Models\Pengaturan` (`nilai()`, `simpan()`), kunci `integrasi.log_retensi_hari` (bawaan 90), perintah `integrasi:pangkas-log` terjadwal 03:15, isian "Simpan log selama ... hari" di menu Integrasi | `database/migrations/2026_11_30_000200_create_pengaturan_table.php`, `app/Console/Commands/IntegrasiPangkasLog.php`; `IntegrasiTest` (7 tes); suite 163 tes lulus | Menunggu DSB-08 (sisa KEB-01), DSB-02 (KEB-02), DSB-05 (KEB-03) |
| 2026-11-29 | KEB-02 | DSB-02 selesai (kabar sesi DSB). Kolom kode baku: `jf_jabatan_pokok.kel_jabatan_siasn_id`, `jf_jenjang.jenjang_kode`, `instansi_pembina.kode_baku`, `sumber_data.sumber_kebutuhan_kode` (untuk KEB-04), `instansi_alias.instansi_siasn_id` (mewarisi `ref_instansi_bkn.siasn_id` lewat hook model). Data awal dari `database/data/tautan-referensi-awal.json` (A5.1, hanya mengisi yang kosong). `TautanReferensiService`: status (tertaut/belum diverifikasi/tidak ada/nonaktif + pengganti), validasi isian terhadap salinan referensi, penautan otomatis lewat kode → nama → alias disetujui, teks instansi tak cocok → `referensi_peta_lokal` (menunggu → terpetakan). Konsol: kolom Kode baku di Master JF & Sumber dan Alias Instansi, kartu Referensi baku + tombol Tautkan otomatis di menu Integrasi; perintah `referensi:tautkan` (terjadwal 04:00). Perbaikan bawaan: `instansi_alias.asal` dilebarkan ke 16 karakter (nilai `dashboard` tidak muat di MySQL ketat). Diukur pada DB uji + `BknStarterSeeder` (Excel rekap): jabatan 4/4, jenjang 7/7, pembina 1/1, sumber kebutuhan 3/3, alias 642/643 (99,8%). | `database/migrations/2026_11_30_000300_tambah_kode_baku_ke_master_jf.php`, `app/Services/Referensi/TautanReferensiService.php`, `app/Console/Commands/ReferensiTautkan.php`, `resources/js/Components/TautanReferensi.vue`; `tests/Feature/TautanReferensiTest.php` (5); panduan 19 + 21, perubahan v1.10.0 | Setelah DSB-08: pasang `integrasi:sinkron-referensi` (salinan `referensi_*`), kirim antrean sebagai `referensi-usulan`, lalu cek kolom Terverifikasi = Tertaut. `ref_instansi_bkn` belum dibuang (masih dipakai relasi) |
| 2026-11-29 | KEB-03 | DSB-05 selesai (kabar sesi DSB). `DashboardJfClient` mengikuti kontrak: `instansi_pembina_kode` = kode baku pembina, `per` opsional (404 = belum ada snapshot), kursor `after_id`/`has_more` dengan pengaman kursor macet, field kode baku + `terpetakan`. `DashboardJfSyncService` mencocokkan lewat kode saja (instansi → alias berkode / dibuat lewat ref BKN; jabatan milik pembina; jenjang yang berlaku untuk jabatan), PNS+PPPK dijumlahkan, kode null/tak dikenal dilaporkan tanpa membuat master; data terkini disimpan bertanggal hari ini. Jam tarik harian diatur di menu Integrasi (`pengaturan.integrasi.tarik_bezetting_cron`, `App\Support\JadwalIntegrasi`). `docs/API-DASHBOARD.md` ditulis ulang. | `app/Services/Dashboard/DashboardJfClient.php`, `DashboardJfSyncService.php`, `app/Console/Commands/JfTarikDashboard.php`, `app/Support/JadwalIntegrasi.php`; `tests/Feature/DashboardJfApiTest.php` (7) + `IntegrasiTest` (8); seluruh suite 171 tes lulus, pint bersih, build ulang | Uji `--uji` ke DSB sungguhan setelah admin DSB membuat token KEB dengan scope `jf-agregat` (dan `referensi`). KEB-05 baru boleh dimulai setelah KEB-03 stabil 2 minggu |
| 2026-11-29 | KEB-01 | DSB-08 selesai (kabar sesi DSB, termasuk perbaikan PusbinClient/Outbox/tes). Paket v2 disalin dari `skripsi/pusbin-laravel/docs/klien-laravel/`: model `IntegrasiDataset`, `IntegrasiOutbox`, `Referensi*`; layanan `PusbinClient`, `Outbox`, `SinkronReferensi`, `Referensi`, `SumberDataset`/`HasilSumber`/`HasilKirim` + exception; job `KirimKePusbin`; perintah `integrasi:kirim`, `integrasi:sinkron-referensi`; `routes/integrasi.php` (dimuat dalam grup admin `routes/web.php`); `IntegrasiController` + `Pages/Integrasi/Index.vue` paket (tab Koneksi, Dataset kirim, Outbox, Referensi, Log & pengaturan). `ApiConnections`, `Pengaturan`, `IntegrasiPangkasLog` diganti versi paket. Migrasi paket **tidak disalin** karena kolomnya identik dengan migrasi KEB 2026_11_30_000000/000200. Tambahan KEB di atas paket (ditandai di kode): `ApiConnections::aktif()`, `ApiConnection::kunci()` + log audit, `Pengaturan` + log audit, gate `kelola-integrasi` = `isAdmin()`, isian jam tarik bezetting di tab Koneksi, kartu tautan kode baku + Tautkan otomatis di tab Referensi, flash memakai layout KEB. Penyesuaian tes paket: pengguna dan gate milik KEB (bukan `GenericUser`), header versi Inertia. `DashboardJfClient` memakai `ApiConnections::koneksi/http/catat`. Jadwal: `integrasi:kirim` tiap menit, `integrasi:sinkron-referensi --usulkan=KEB` 02:00, `integrasi:pangkas-log` 03:15, `referensi:tautkan` 04:00. | `tests/Feature/IntegrasiPusbinTest.php` (10, paket), `IntegrasiTest` (5), `TautanReferensiTest` (5), `DashboardJfApiTest` (7); seluruh suite 179 tes lulus; pint bersih; build ulang; panduan `21-integrasi.md` ditulis ulang untuk 5 tab, perubahan v1.10.0 | Pengguna: tempel token DSB-11 di menu Integrasi → Uji koneksi → Sinkron sekarang → `jf:tarik-dashboard --uji`. Lanjut KEB-04 setelah DSB-06 |
| 2026-11-29 | KEB-01 | Paket disamakan dengan perbaikan DSB-03 (`IntegrasiKirim.php`: status `menunggu` tanpa galat; tes paket baru). Perbedaan yang tersisa dengan paket hanya tambahan KEB yang disengaja (lihat baris sebelumnya). | suite 179 tes lulus, pint bersih | Aturan validasi dataset KEB menyusul di DSB-06 |
| 2026-11-29 | KEB-04 | DSB-06 selesai (kabar sesi DSB; aturan dibaca dari `RekomendasiJfDataset`/`KebutuhanJfDataset` DSB). `App\Integrasi\Sumber\KebutuhanJf`: fakta terbaru tingkat instansi dari sumber `kirim_ke_dashboard`, kursor = id fakta, alias yang menuju instansi sama digabung (jumlah; null bila semua dicabut), `versi` = id fakta terbesar, `tanggal_data` = tanggal terbaru (cadangan tanggal dibuat); sumber ber-adapter dashboard dan baris tanpa kode baku tidak dikirim. `App\Integrasi\Sumber\RekomendasiJf`: kursor `updated_at|id`, `versi` = epoch `updated_at`, surat {jenis, nomor, tanggal}; tanpa status_rekom/kode baku tidak dikirim. `RekomendasiJfSurat::$touches` + impor hanya mengganti surat yang isinya berubah (sidik). Migrasi: kolom `sumber_data.kirim_ke_dashboard` (bawaan: sumber impor berkode) + daftar 2 dataset nonaktif. Konsol: isian *Kirim angka sumber ini ke Dashboard* di Master JF & Sumber (hanya adapter fakta + berkode). `integrasi:rekonsiliasi` (05:00) membandingkan `/ingest/{dataset}/status` dengan outbox, selisih ke `terakhir_galat`. Tes paket disesuaikan (`IntegrasiDataset::where('kode','contoh')->sole()`). | `app/Integrasi/Sumber/{KebutuhanJf,RekomendasiJf}.php`, `app/Console/Commands/IntegrasiRekonsiliasi.php`, `database/migrations/2026_11_30_000400_kirim_kebutuhan_ke_dashboard.php`; `tests/Feature/KirimKeDashboardTest.php` (6); seluruh suite 185 tes lulus; pint bersih; build ulang; panduan 19 + 21, perubahan v1.10.0 | Setelah DSB berjalan dan token (izin `rekomendasi-jf`, `kebutuhan-jf`) dipasang: aktifkan kedua dataset, **Backfill**, lalu `integrasi:rekonsiliasi` harus cocok → SELESAI |
| 2026-11-29 | KEB-04 | Paket disalin ulang setelah DSB menerapkan usulan KEB: `Outbox::antrekan` menyimpan kursor walau halaman tersaring kosong, tes paket memakai dataset `contoh`, dan `Idempotency-Key` dibatasi 100 karakter. | suite 186 tes lulus, pint bersih | Tetap menunggu DSB berjalan + token |
| 2026-11-29 | KEB-05 | Tahap saklar: `App\Support\SinkronJfLama` (pengaturan `integrasi.sinkron_jf_lama_aktif`, bawaan aktif); `jf:sync` dan `jf:impor-ujikom` berhenti dengan pesan bila mati; jadwal mingguan `jf:sync` ikut memeriksa saklar; saklar di tab Koneksi menu Integrasi (admin). Kode lama tidak dihapus. | `IntegrasiTest::test_saklar_sinkron_jf_lama_...`; suite 187 tes lulus; panduan 21 + perubahan v1.10.0 | Setelah KEB-03 stabil 2 minggu dan pengguna setuju: hapus kode/job/perintah/koneksi `ujikom`, alihkan pemakai `jf_asn` |
| 2026-11-29 | KEB-01..05 | Commit lokal di branch `integrasi` (keputusan pengguna, diteruskan sesi induk), belum di-push: b39ce7c KEB-01, c073e15 KEB-02, 9cf2e0e KEB-03, 158b66d KEB-04, d574a1d KEB-05, 9aba3c0 konsol/rute/jadwal/panduan/build bersama. Sesi induk menjalankan `migrate` di DB lokal KEB (cadangan `database/database.sqlite.bak-20261129-induk`), memasang token klien "SIMONKEB (KEB) Lokal", dan menguji: sinkron referensi OK, `jf:tarik-dashboard --uji` 2.922 baris, 0 tak cocok. | git log branch `integrasi` | KEB-04: aktifkan dataset, Backfill, `integrasi:rekonsiliasi` setelah server DSB (8001) dan KEB menyala lagi |
| 2026-11-29 | KEB-06 | DSB-07 selesai (kabar sesi DSB; kontrak final `skripsi/pusbin-laravel/docs/integrasi/draf-dsb07.md`). Migrasi `rekap_ukom` (per instansi × periode × jenis ujian) dan `rekap_pembinaan` (per instansi); `RekapDashboardService::tarik()` mengambil penuh lewat `PusbinClient::ambil` dengan kursor `after_id`, lalu mengganti salinan dalam satu transaksi (gagal di tengah = salinan lama dipertahankan); `konteks()` merangkum per `instansi_siasn_id` (lulus/hadir semua periode, kegiatan, terakhir dibina). Halaman Perbandingan Kebutuhan JF menampilkan kolom **Lulus ukom** dan **Pembinaan** hanya setelah rekap pernah disalin; rumus kebutuhan tidak berubah. Perintah `integrasi:tarik-rekap {jenis?*}` terjadwal 03:45 bila koneksi aktif. | `database/migrations/2026_11_30_000500_create_rekap_dashboard_tables.php`, `app/Services/Dashboard/RekapDashboardService.php`, `app/Console/Commands/IntegrasiTarikRekap.php`; `tests/Feature/RekapDashboardTest.php` (3); suite 190 tes lulus; pint bersih; build ulang; panduan 20 + 21, perubahan v1.10.0 | Pengguna/induk: tambah scope `ukom` dan `pembinaan` pada klien "SIMONKEB (KEB) Lokal", lalu `php artisan integrasi:tarik-rekap` |
| 2026-11-29 | KEB-04, KEB-06 | Server DSB (8001) dan KEB menyala (kabar induk). DB lokal KEB belum berisi data Rekomendasi JF, jadi `docs/Rekap Kebutuhan JFMASN.xlsx` diimpor lewat `RekomendasiJfImportService` (profil 1, sama dengan menu Rekomendasi JF): 1.930 rekomendasi, 13.010 angka, 34 peringatan (cadangan sebelum impor `database/database.sqlite.bak-20261129-keb04`). `referensi:tautkan`: alias 639/643 tertaut (99,4%), master lain 100%. Dataset `rekomendasi-jf` dan `kebutuhan-jf` diaktifkan; `integrasi:kirim` → 4 + 26 batch terkirim, 0 ditolak; putaran kedua 0 baris baru. `integrasi:rekonsiliasi`: cocok (kebutuhan-jf 12.937, rekomendasi-jf 1.918 item). Selisih dengan data lokal = baris instansi tanpa kode baku / tanpa status (sengaja tidak dikirim). `integrasi:tarik-rekap`: ukom 3 baris, pembinaan 0 baris (isi DSB lokal saat ini). | keluaran perintah di atas | KEB-05 sisa: menunggu KEB-03 stabil 2 minggu + persetujuan pengguna. Instansi tanpa kode baku (4 alias) ditinjau di menu Integrasi → Referensi |
| 2026-11-29 | KEB-03 | Penguatan salinan bezetting atas permintaan pengguna. (1) Tarikan penuh menolkan kombinasi instansi × jabatan × jenjang yang sebelumnya bernilai tetapi tidak ada lagi di Dashboard (versi baru bernilai 0; jumlah kosong dan tarikan tanpa baris tidak menolkan). (2) Selisih total salinan vs Dashboard per jabatan × jenjang dihitung setiap tarikan. (3) Catatan tarikan per pembina di `pengaturan` (`integrasi.bezetting.{kode}`): waktu berhasil, tanggal data, dinolkan, tak cocok, selisih, galat terakhir; ditampilkan di Rekomendasi JF, Perbandingan (kuning bila umur ≥ 2 hari atau gagal) dan tab Koneksi menu Integrasi. Tidak mengubah kontrak API. | `app/Services/Dashboard/DashboardJfSyncService.php`, `app/Support/SalinanBezetting.php`, `resources/js/Components/SalinanBezetting.vue`; `DashboardJfApiTest` (+2); suite 192 tes lulus; pint bersih; build ulang; panduan 18, 20, 21, perubahan v1.10.1 | Sumber `bezetting_dashboard` masih nonaktif: menunggu keputusan pengguna untuk mengaktifkan (awal masa stabil 2 minggu KEB-05) |
| 2026-11-29 | KEB-01 (paket) | Pembaruan paket DSB-08 (commit DSB 01dc936, kabar sesi DSB): `app/Services/Pusbin/Outbox.php` disalin ulang. `siapkanUlang` memberi Idempotency-Key baru `<kunci>:u<n>` untuk baris ditolak/sebagian (DSB me-replay jawaban lama untuk kunci yang sama); baris gagal tetap memakai kunci lama. Berkas paket lain tidak berubah. | `IntegrasiPusbinTest`, `KirimKeDashboardTest`, `IntegrasiTest` lulus (24 tes); pint bersih | - |
| 2026-11-29 | KEB-01 (paket) | Pembaruan paket DSB-08 (commit DSB d15fa85, menggantikan 01dc936): `PusbinClient.php` dan `Outbox.php` disalin ulang. Idempotency-Key panjang diringkas (awalan + `~` + 16 heksa sha256; dasar ≤ 94, header ≤ 100), bukan dipotong polos, sehingga kunci berawalan sama tidak bertabrakan; kirim ulang tetap `:u<n>`. | `IntegrasiPusbinTest`, `KirimKeDashboardTest`, `IntegrasiTest`, `RekapDashboardTest`, `DashboardJfApiTest` lulus (36 tes); pint bersih | - |
| 2026-11-29 | KEB-02 | Cek atas temuan POR-03 (kabar induk): 4 alias instansi tanpa kode baku (Kab. Kepulauan Mentawai, Kejaksaan RI, BIN, Kab. Gunungkidul) berstatus `menunggu` di `referensi_peta_lokal` tetapi **belum pernah diusulkan**, karena outbox tidak berisi baris `referensi-usulan` dan penjadwal tidak berjalan di lokal. Dijalankan manual: `integrasi:sinkron-referensi --usulkan=KEB` → 4 nilai diusulkan; `integrasi:kirim` (tanpa argumen; dengan argumen dataset baris usulan tidak ikut) → terkirim. `GET /ingest/referensi-usulan/status`: 1 kiriman, 4 item diterima, 0 ditolak. Klaim C2 sebelumnya hanya menyebut usulan *terjadwal*, jadi tidak ada yang dikoreksi. | keluaran perintah + status DSB | Admin DSB: tinjau 4 usulan; setelah disetujui, `referensi:tautkan` di KEB menautkan alias itu |
| 2026-11-29 | KEB-02, KEB-04 | DSB menyetujui 4 usulan (commit DSB 4fedd2f): Kab. Kep. Mentawai, Kab. Gunung Kidul, Kejaksaan Agung → kode SIASN; BIN → butir baru berkode sementara `67e0d85a-…` (akan diganti lewat `diganti_oleh`). `integrasi:sinkron-referensi` + `referensi:tautkan`: alias 643/643 tertaut (100%). Backfill ulang `rekomendasi-jf` (4 batch, 1.930 item) dan `kebutuhan-jf` (26 batch baru; 7 sempat 429 lalu terkirim saat dicoba ulang). Halaman yang isinya sama dengan kiriman pertama tidak diantrekan ulang (kunci = sidik isi), jadi diperiksa per item: 13.010 dari 13.010 item sumber sudah pernah diterima DSB. `integrasi:rekonsiliasi` cocok (total kumulatif kebutuhan-jf 25.447, rekomendasi-jf 3.848). | keluaran perintah + pemeriksaan outbox | Bila kode BIN diganti DSB: sinkron referensi lalu Backfill |
| 2026-11-29 | KEB-01 (paket) | Pembaruan paket DSB-08 (commit DSB c4a32ad, temuan POR-03): `IntegrasiKirim.php` dan `IntegrasiSinkronReferensi.php` disalin (versi KEB identik dengan paket sebelumnya, tanpa penyesuaian lokal) + tes paket `test_usulan_tetap_diantrekan_walau_sinkron_gagal_dan_bisa_dikirim_per_dataset` ditambahkan ke `IntegrasiPusbinTest`. `--usulkan` tetap mengantrekan usulan walau tarik referensi gagal; `integrasi:kirim referensi-usulan` mengirim outbox dataset yang tidak terdaftar. | seluruh suite 193 tes lulus; pint bersih | - |
| 2026-11-30 | KEB-03, KEB-05 | Keputusan pengguna (diteruskan induk): sumber `bezetting_dashboard` **tetap nonaktif**, ditunda sampai Dashboard punya sumber Data JF yang berjalan rutin. KEB-05 → DITUNDA; masa stabil 2 minggu belum dimulai; `jf:sync`/`jf:impor-ujikom` tetap berjalan. Kode tarik bezetting (termasuk penolan dan cek selisih) tetap terpasang dan teruji, hanya tidak dijalankan. | - | Aktifkan sumber setelah induk mengabarkan Data JF di DSB berjalan rutin; hari aktif = awal masa stabil |
| 2026-11-30 | KEB-01, KEB-04 | Uji E2E induk A10. (1) Label "belum dipetakan" pada 3 instansi berkode baku diperbaiki: `referensi:tautkan` kini juga memetakan alias berkode baku ke `ref_instansi_bkn` ber-siasn_id sama (5b2707d); BIN tetap belum dipetakan karena kode sementara DSB. (2) Uji 6 skenario (ubah angka, alias baru, idempoten, koneksi salah, tarik-rekap, bezetting --uji): 5 lulus, 1 temuan paket (401/403 permanen); tes regresi kode sementara (14b14a9). (3) T-19 disetujui pengguna: salin PusbinClient/PusbinTidakTersedia/PusbinKonfigurasiException paket ba02db3 apa adanya + penyesuaian tes, sehingga 401/403 menjadi gagal sementara yang dijadwal ulang. 195 tes lulus. | cadangan `database.sqlite.bak-20261130-a10`; usulan DSB `referensi_alias` #124 ("Badan Uji Integrasi A10 KEB") menunggu keputusan pengguna | Jalankan `integrasi:sinkron-referensi` saat server menyala berikutnya (versi referensi DSB naik: pemetaan JF lama) |
| 2026-11-30 | KEB-01 | T-18 disetujui pengguna: salin PusbinClient + PusbinKonfigurasiException paket 6d99e22 apa adanya (409 = konflik kunci idempoten, ditolak permanen tanpa jadwal ulang) + hunk tes 409 (kunci `c:0`, sesuai `Outbox::tambah`). Audit risiko: semua Idempotency-Key KEB diturunkan dari isi (`antrekan`: sha1 halaman; `usulkan`: sha1 item + nomor potongan), payload outbox tidak pernah diubah di tempat, outbox tidak dipangkas, dan Kirim ulang baris ditolak/sebagian memakai `:u<n>`. Tidak ada jalur yang mengirim isi berbeda dengan kunci lama. 195 tes lulus. | - | - |
| 2026-12-03 | KEB v2 | Jawaban pengguna di chat KEB: (1) pegawai dari DSB tidak semuanya bisa, pengaturan user menyusul; (2) urutan sesuai rekomendasi KEB; (3) data inti KEB perlu dikirim ke DSB; (4) `rekomendasi-jf` dikirim ke dashboard; (5) usulan uji A10 disetujui ditolak; (6) push (`423d045` di-push). Dikerjakan: rekap ukom/pembinaan di Monitoring per instansi. 196 tes lulus. | commit di `integrasi` | Butir 3-5 perlu pekerjaan di DSB (lewat induk); butir 1 perlu rincian pengguna |
| 2026-12-03 | KEB-V2-G3 | Isi dari NIP di formulir pegawai: `POST /pegawai/ringkas-nip` memanggil DSB `GET /api/v1/jf/ringkas/{nip}` dari server; cocok hanya lewat kode (`siasn_instansi_id`, `siasn_jabatan_id`/peta jabatan SIASN); operator dibatasi ke instansinya; 10/menit dan 100/hari per pengguna; NIP tidak ikut log panggilan; kolom baru `pegawais.perlu_verifikasi`. Diuji dengan `Http::fake()`; scope `jf-ringkas` belum diberikan. | `RingkasNipService`, `RingkasNipTest`; panduan 04, v1.12.0 | Induk: scope `jf-ringkas` (persetujuan pengguna), `php artisan migrate` pada DB lokal, uji browser |
| 2026-12-04 | KEB-V2-G3 (B) | Keputusan pengguna di chat KEB: data pegawai JF dikunci mengikuti Dashboard, non-JF tetap manual. Formulir mengunci nama/instansi/jabatan (juga di server); kolom `pegawais.kunci_dashboard`. Keputusan lanjutan: impor Excel dan sinkron SIASN melewati kolom terkunci (dilaporkan); tidak ada pembaruan otomatis dari DSB untuk saat ini. | `RingkasNipService::kunci`, `RingkasNipTest`; panduan 04, v1.13.0 | Induk: catat keputusan B |
| 2026-12-04 | KEB ID instansi | Perintah `referensi:isi-id-instansi` (--dry-run, idempoten) dari salinan referensi `instansi` lokal. Uji kering pada DB dev: 0 terisi, 0 ragu, 4 tak ketemu (keempatnya instansi contoh). Salinan lokal belum memuat Badan Pengaturan BUMN. | `ReferensiIsiIdInstansi`, `IsiIdInstansiTest`; v1.14.0 | Data instansi asli di KEB; sinkron referensi ulang saat server menyala |
| 2026-12-05 | KEB G5 | Status Integrasi: `/integrasi` = lampu + Perlu tindakan (StatusIntegrasiService, baca-saja); halaman teknis lama pindah ke `/integrasi/lanjutan` (routes/integrasi.php diadaptasi). | `IntegrasiTest` (+1), `IntegrasiPusbinTest` (alamat), v1.15.0 | Uji browser |
| 2026-12-05 | KEB G3 | ID SIASN instansi dan jabatan fungsional dipilih dari salinan referensi (`GET /referensi/cari`, admin; komponen PilihReferensi); server menolak kode yang tidak ada di referensi bila referensi sudah disalin; jabatan non-fungsional tetap bebas. | `PilihIdSiasnTest` (2) | Uji browser |
| 2026-12-05 | KEB G4 | Kartu "Dari ekosistem" di Dashboard KEB (agregat ukom + pembinaan; per instansi untuk operator/filter) memakai RekapDashboardService; bezetting DSB tetap ditunda (KEB-05). | `RekapDashboardTest` (+1), panduan 01, v1.15.0 | Uji browser |
| 2026-12-06 | KEB data nyata (instansi) | Cadangan `database/database.sqlite.bak-20261206-nyata`. Sinkron referensi (delta): instansi +2, jabatan-fungsional +10, kel-jabatan +1. Perintah `referensi:impor-instansi --arsip`: 656 instansi dimuat (ID SIASN = kunci), 4 instansi contoh dinonaktifkan (tidak dihapus; punya 68 unit, 1.080 pegawai, 4 usulan, 380 ABK, 1 penetapan, 4 akun operator). Butir pegawai JF/bezetting DITAHAN: lihat laporan. | `ImporInstansiTest`; v1.16.0 | Keputusan induk/pengguna soal sumber pegawai dan agregat bezetting |
| 2026-12-06 | KEB arsip instansi | Instansi nonaktif disaring dari agregat Monitoring/Dashboard/Laporan/Histori dan daftar (Controller::scoped, MonitoringService, LaporanService, HistoriService); data tidak dihapus. | `InstansiArsipTest` | - |
| 2026-12-06 | KEB bezetting agregat | KEPUTUSAN PENGGUNA: tanpa salinan pegawai per orang (scope jf dicabut; tidak ada NIP/nama ditarik, pegawai lokal tetap 1.080 contoh). Salinan agregat `bezetting_dashboard` (2.985 baris, 1.722 disamarkan = NULL, bukan nol) lewat `integrasi:tarik-rekap bezetting` (03:50), kartu di Monitoring instansi ("<5", total minimal). Sumber `bezetting_dashboard` diaktifkan; `jf:tarik-dashboard`: 1.122 fakta (kolom Dashboard di Perbandingan JF; sel disamarkan tidak ditulis). Rekap ukom 3 dan pembinaan 13 baris ditarik. | `BezettingDashboardTest` (2); panduan 10; v1.16.0 | Layar detail pegawai baca-tembus menunggu scope jf-detail DSB |
| 2026-12-06 | KEB daftar pegawai JF | Layar baca-tembus `/pegawai-jf` (GET /api/v1/jf/daftar, scope jf-detail): per instansi, operator hanya instansinya, limit 25, tanpa simpan di DB/log/cache; audit `akses-data` hanya siapa dan instansi. Diuji Http::fake (data palsu); belum dicoba terhadap DSB. | `DaftarPegawaiJfTest` (3); panduan 04 | Uji nyata menunggu giliran server |
| 2026-12-06 | KEB pensiun agregat | Salinan agregat `pensiun_dashboard` (GET /jf/pensiun, 2.825 baris, sel disamarkan NULL) via `integrasi:tarik-rekap pensiun` (03:55); kartu Proyeksi pensiun JF di Monitoring instansi. | `BezettingDashboardTest` (+1); panduan 10 | - |
| 2026-12-06 | KEB banding tingkat instansi | KEPUTUSAN PENGGUNA opsi (a): kebutuhan instansi (rekomendasi, sumber fakta jenis kebutuhan menurut urutan) vs bezetting agregat Dashboard per jabatan x jenjang di Monitoring instansi, kartu Dashboard KEB, dan aturan Peringatan dini `jf_kurang_dashboard` (hanya kekurangan pasti). Sel disamarkan tidak dihitung nol (status belum pasti); instansi tanpa data = belum ada data; terpisah dari hitungan per unit. | `BandingInstansiTest` (4); panduan 10 | - |
| 2026-12-06 | KEB paket dokumentasi | Perintah pengguna: paket dokumentasi lengkap di `docs/dokumentasi/` (ARCHITECTURE, MODULE_MAP, .clauderules, FEATURE_SPEC, CHANGELOG, ADR 0001-0004, API_SPECIFICATION, AI_ENGINE_SPEC, AI_CODE_AUDIT_CHECKLIST, DEPLOYMENT_OPS, gambar PNG, satu DOCX). Hanya dokumentasi, tanpa ubah kode. Temuan: tabel `jf_asn` (jalur JF lama) masih berisi NIP dan nama (20.843 baris di DB lokal), menyimpang dari ADR-0002; menunggu keputusan KEB-05. | docs/dokumentasi/README.md | Butir "perlu dilengkapi tim" ditandai di tiap dokumen |
| 2026-12-07 | KEB-05 | Keputusan pengguna (diteruskan induk): HAPUS jalur JF lama dan tabel `jf_asn` (KEB-05 final). Inventaris: `jf_asn` hanya dibaca/ditulis jalur lama itu sendiri (JfAsnSyncService, jf:sync, jf:impor-ujikom, job, model); tidak ada fitur lain yang bergantung. Kode, konfigurasi (`jfpembina`, koneksi `ujikom`), saklar Integrasi, dan variabel `.env` terkait dihapus. Migrasi `2026_12_07_000000_hapus_jf_asn_data_pribadi` (down() = struktur kosong) ditulis tetapi BELUM dijalankan di DB lokal; menunggu aba-aba induk setelah `/pegawai-jf` terbukti dengan Dashboard sungguhan. Cadangan DB lokal dibuat (tidak di-commit). Tes `TanpaDataPribadiJfTest`. |
| 2026-12-07 | KEB-05, KEB-03 | Perintah induk (keputusan pengguna: KEB tidak menyimpan pegawai JF maupun non-JF). (1) Migrasi `jf_asn` DIJALANKAN di DB lokal (jf_asn 20.843 -> tabel hilang; ref_instansi_bkn 654 tetap; pegawais 1.080 tetap). Cadangan sebelum migrasi dibuat. (2) Sidebar *Eksisting JF (dari Dashboard)* menuju /pegawai-jf; /pegawai lama tetap. (3) Tarik agregat per unit `/jf/bezetting-unit` (`integrasi:tarik-unit`, 04.05, tabel `bezetting_unit_dashboard`, ADR-0005); diuji nyata pada satu instansi (12 baris). (4) Padanan unit SIASN -> unit KEB (kunci instansi_siasn_id + unor_id, audit). (5) Monitoring/Peringatan abk_kedaluwarsa dapat memakai agregat (`eksisting:sumber dashboard`, bawaan lokal); `pegawais` BELUM dihapus, menunggu aba-aba induk dan keputusan fitur per orang. |
| 2026-12-07 | KEB-05 | Penghapusan data per orang (ADR-0006, keputusan pengguna lewat induk): fitur per orang dihapus/diganti agregat Dashboard; migrasi `2026_12_08_000000` (drop `pegawais`, `pegawai_riwayats`, 3 tabel sinkron SIASN) DIJALANKAN di DB lokal setelah cadangan; cabang lokal dan saklar `eksisting:sumber` dihapus; sinkron unor SIASN dihapus (bila perlu, lewat Dashboard). Commit 56f8427, 1cb5389. | Selesai |
| 2026-12-19 | KEB-M2 (A) | DATA UJI instansi 658 (Setjen KOMNAS HAM; tanpa NIP/nama). Cadangan DB: database/database.sqlite.bak-20261219-keb-m2 (di-ignore git). Baris uji (DB lokal): unit_kerjas id 69 '[UJI] Biro Umum'; padanan_unit_siasn id 1 (unor 8ae483a6...7fe -> unit 69); jabatans id 22,23,24 (kode UJI-TR, UJI-PT, UJI-PY, siasn_jabatan_id = Terampil/Pertama/Penyelia Analis-Pranata SDM Aparatur sesuai bezetting-unit); anjab_abks id 381,382,383 (2026 final; kebutuhan 6, 1, 2) beserta uraian_tugass-nya. Pembersihan: hapus uraian_tugass milik anjab 381-383, anjab_abks 381-383, padanan_unit_siasn id 1, unit_kerjas id 69, jabatans id 22-24 (atau pulihkan dari cadangan); tidak ada data uji di seeder/commit. Hasil: Monitoring instansi 658 kebutuhan 9, existing 8 (TR 4 vs 6 kurang 2; PT 2 vs 1 lebih 1; PY 2 vs 2 sesuai), cocok hitungan manual dari bezetting-unit. | tinker/MonitoringService | Hapus data uji setelah dilihat pengguna |
| 2026-12-19 | KEB-M3 | Keputusan pengguna (lewat induk): satu jabatan KEB per jenjang SIASN. Temuan: jabatan JF KEB sudah per jenjang menurut nama; yang kosong hanya jabatans.siasn_jabatan_id. Dibuat TautanJabatanSiasnService + perintah referensi:tautkan-jabatan [--uji]: tautan hanya bila nama sama persis (dinormalkan) dengan SATU butir referensi jabatan-fungsional aktif (belum diganti); ganda/tidak ada = tidak ditebak, masuk 'perlu dipadankan' (admin memilih di menu Jabatan); aditif, dapat diulang, satu ID SIASN satu jabatan KEB; ABK/usulan/rekomendasi tidak disentuh. Posisi (unit x jabatan) tanpa tautan = belum ada data (eks_ada=0) di Monitoring, Dashboard KEB, Peringatan, Snapshot, Redistribusi, Proyeksi, Laporan, Anjab. Status Integrasi menghitung jabatan belum bertaut. DB lokal: cadangan database.sqlite.bak-20261219-keb-m3; 11 dari 12 jabatan JF ditautkan (JF-ASDM-1 dilewati karena ID-nya dipakai jabatan uji id 23 [UJI]; selesai setelah data uji dibersihkan, jalankan ulang perintah). | tes TautanJabatanSiasnTest, phpunit 213 lulus | Bersihkan data uji [UJI] bila induk menyatakan selesai |
| 2026-12-19 | KEB-M4 | Keputusan pengguna (lewat induk): validasi unik siasn_jabatan_id. Form Jabatan (simpan/ubah, termasuk jalur Pilih) menolak ID yang dipakai jabatan KEB lain, pesan menyebut jabatan pemakainya (tanpa beda huruf besar/kecil). Hanya validasi aplikasi, TANPA indeks unik di DB: kolom sudah punya indeks biasa dan lingkungan lain (produksi) belum diperiksa duplikatnya, jadi migrasi unik bisa gagal; di DB lokal tidak ada duplikat. Tes TautanJabatanSiasnTest. | phpunit penuh | Bila ingin indeks unik: periksa duplikat di produksi dahulu |
| 2026-12-19 | KEB-M4 (B) | Data uji [UJI] instansi 658 DIBERSIHKAN di DB lokal (cadangan database.sqlite.bak-20261219-keb-m4): anjab_uraian_tugas 3, anjab_abks 381-383, padanan_unit_siasn id 1, unit_kerjas id 69, jabatans 22-24 dihapus; bezetting_unit_dashboard dan referensi tidak disentuh. referensi:tautkan-jabatan diulang: JF-ASDM-1 tertaut, 12 dari 12 jabatan JF bertaut. Monitoring instansi 658 kembali tanpa data (belum ada data). | keluaran perintah | - |
| 2026-12-19 | KEB-M5 | Paket klien DSB 2.1.2 (kontrak 1.8.0, DSB a1b7abf) disalin: HasilKirim (field diabaikan dari 'ignored'), PusbinClient, Paket, IntegrasiCek (terkirim bersih vs sebagian, peringatan sebagian >7 hari), IntegrasiCekTest, CHANGELOG paket; 1 baris di IntegrasiPusbinTest mengikuti paket (ringkasKunci). Penyesuaian KEB dipertahankan (tidak ditimpa): IntegrasiController, ApiConnection, ApiRequestLog, Pengaturan, ApiConnections::aktif, serta adaptasi pengguna/gate/header Inertia di IntegrasiPusbinTest. integrasi:cek: 90 terkirim bersih, 0 sebagian, tidak ada peringatan sebagian lama; rekonsiliasi cocok. | phpunit 215 lulus | - |
| 2026-12-19 | KEB-M6 | Paket klien DSB 2.2.0 (DSB 2d77460): tombol Tandai selesai untuk baris outbox sebagian/gagal (catatan wajib min. 10 huruf, konfirmasi, label 'selesai (catatan)'), migrasi aditif 2026_12_19_000100_outbox_diselesaikan (kolom diselesaikan_pada/oleh, catatan_selesai; dijalankan di DB lokal setelah cadangan), IntegrasiOutbox, Outbox, Paket, IntegrasiCek, IntegrasiCekTest. IntegrasiController KEB digabung (status/lanjutan/jam tarik/tautan/salinan bezetting dipertahankan; ditambah tandaiSelesai, ringkasanOutbox, filter selesai), rute outbox.selesai, Index.vue digabung, StatusIntegrasiService tidak menghitung baris yang ditandai. Tes baru TandaiSelesaiOutboxTest (izin admin, catatan wajib, Status Integrasi). Tidak ada baris sebagian lama di KEB. | phpunit 224 lulus | - |

## C3. Pertanyaan terbuka untuk pengguna
| Tanggal | ID | Pertanyaan | Jawaban |
|---|---|---|---|
| 2026-11-28 | KEB-01 | Retensi `api_request_logs` wajib diatur dari konsol (A4), tetapi draf paket v2 belum punya kolom/tabel pengaturannya. Apakah DSB-08 akan menyediakannya (mis. tabel pengaturan integrasi), atau KEB boleh menambah tabel sendiri? (sudah ditanyakan ke sesi DSB) | Dijawab sesi DSB (2026-11-28): paket v2 memakai tabel `pengaturan` (bentuk DSB-04), kunci `integrasi.log_retensi_hari`, perintah `integrasi:pangkas-log`. Sudah dibuat di KEB. |
| 2026-11-29 | KEB-03, KEB-05 | Aktifkan sumber `bezetting_dashboard` dan jalankan tarikan pertama sekarang (awal masa stabil 2 minggu KEB-05)? | Dijawab pengguna 2026-11-30 (lewat induk): **tidak**, ditunda sampai Dashboard punya sumber Data JF yang berjalan rutin. Sinkron JF lama tetap berjalan. KEB-05 DITUNDA. |

## C4. Usulan perubahan standar (Bagian A)
| Tanggal | Butir A | Usulan | Alasan | Keputusan |
|---|---|---|---|---|
| 2026-11-29 | A7 (paket) | `Outbox::antrekan()` berhenti tanpa menyimpan kursor bila satu halaman sumber menghasilkan `items` kosong. Sumber yang menyaring baris (mis. belum berkode) berisiko macet di halaman itu. Usulan: simpan kursor juga saat `items` kosong tetapi kursor maju. | KEB menghindarinya dengan menyaring di kueri sumber, tetapi aplikasi lain bisa terkena | Diterapkan DSB di paket v2 (2026-11-29) |
