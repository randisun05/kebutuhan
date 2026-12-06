# Spesifikasi Komponen AI SIMONKEB

**KEB memiliki komponen AI**: Asisten AI berbasis **Google Gemini** (diperkenalkan v1.4.0). Tidak ada model yang dilatih atau di-host sendiri, tidak ada RAG/vektor, dan tidak ada agen otonom. Dokumen ini hanya memuat yang ada di kode (`app/Services/Ai`, `config/gemini.php`, `app/Http/Controllers/AiController.php`, `tests/Feature/AiTest.php`). Penanda: **[FAKTA]**, **[ASUMSI]**, **[PERLU DILENGKAPI TIM]**.

## 1. Cakupan fitur AI

| Jenis (`AsistenAi::JENIS`) | Pemicu | Data yang dikirim ke model | Keluaran |
| --- | --- | --- | --- |
| `anjab_draft` Draf Anjab-ABK | Tombol "Buat draf" di form ABK, `POST /ai/anjab-draft` | Nama jabatan, jenis, unit kerja dan nama instansi, catatan opsional dari pengguna | Draf uraian tugas dan informasi jabatan (JSON terstruktur) |
| `analisis_monitoring` | Kartu Analisis AI di Monitoring instansi, `POST /ai/monitoring/{instansi}` | Nama instansi, per unit: kebutuhan, existing, selisih; jabatan dengan selisih terbesar (angka agregat) | Ringkasan kondisi, masalah utama, prioritas 3 bulan (Markdown, maks 400 kata) |
| `saran_peringatan` | Tombol "Saran AI" di Peringatan Dini, `POST /ai/peringatan/{peringatan}` | Judul/pesan peringatan, nama instansi/unit/jabatan | Saran tindak lanjut dan contoh catatan (maks 200 kata) |
| `justifikasi_usulan` | Halaman usulan, `POST /ai/usulan/{usulan}` | Perihal, tahun, instansi, per rincian: jabatan, unit, jumlah usul/prioritas | Draf justifikasi usulan |

**[FAKTA]** Tidak ada fitur AI yang mengambil keputusan atau menulis ke data bisnis secara otomatis. Keluaran hanya disimpan sebagai riwayat dan ditampilkan; manusia yang memakai atau mengabaikannya.

## 2. Alur dan komponen

```text
 Controller (AiController) --throttle:ai--> AsistenAi::riwayat(jenis, kunci, instansi, prompt, opsi, baru)
      |  (1) cari ai_riwayat terakhir (jenis, kunci); ada & bukan "buat ulang" -> pakai ulang (tandai usang bila sidik prompt beda)
      |  (2) selain itu: GeminiClient::generate() -> POST {base_url}/models/{model}:generateContent
      |  (3) opsi JSON: GeminiClient::bacaJson() memvalidasi; jawaban rusak TIDAK disimpan
      |  (4) simpan ai_riwayat (jenis, kunci, instansi_id, user_id, sidik md5, model, prompt, hasil)
      v
   Inertia: hasil + meta (dariRiwayat, usang, waktu, pembuat)
```

- **[FAKTA]** Pintu tunggal `AsistenAi::riwayat()`; dilarang memanggil `GeminiClient` dari controller (`CLAUDE.md`, `.clauderules`).
- **[FAKTA]** Instruksi sistem (`AsistenAi::SISTEM`): analis kepegawaian ASN; acuan UU 20/2023 dan PermenPANRB 1/2020; jawab Bahasa Indonesia ringkas; "Jangan mengarang angka yang tidak diberikan".
- **[FAKTA]** Suhu bawaan 0,4. `responseMimeType`/`responseSchema` untuk keluaran JSON.

## 3. Konfigurasi

| Variabel / config | Fungsi |
| --- | --- |
| `GEMINI_ENABLED` | Saklar fitur (bawaan true; fitur aktif bila ada minimal satu kunci). |
| `GEMINI_API_KEY_1` ... `GEMINI_API_KEY_5` (juga `GEMINI_API_KEYS` dipisah koma) | Kunci API, dipakai bergiliran. **Nilai tidak boleh masuk repo.** |
| `GEMINI_MODEL` | Nama model (bawaan `gemini-flash-latest`). |
| `GEMINI_BASE_URL` | Bawaan endpoint publik Generative Language API v1beta. |
| `GEMINI_TIMEOUT` | Detik, bawaan 60. |
| `GEMINI_JEDA_RATE_LIMIT`, `GEMINI_JEDA_KEY_DITOLAK` | Lama istirahat kunci (detik/menit) setelah 429 atau penolakan. |
| `zona_reset_kuota` | `America/Los_Angeles`: kuota harian dianggap reset tengah malam zona ini. |
| `php artisan ai:status` | Menampilkan kondisi tiap kunci (disamarkan, empat karakter akhir). |

## 4. Ketahanan dan galat

- **Rotasi kunci:** setiap permintaan mulai dari kunci berikutnya (giliran di cache). Kunci yang kena 429 atau ditolak diistirahatkan; kuota harian habis = istirahat sampai reset zona. Permintaan langsung dicoba dengan kunci berikutnya.
- **Galat bukan karena kunci** (permintaan tidak valid) langsung dilempar tanpa mencoba kunci lain.
- **Semua kunci istirahat:** `AiException` dengan perkiraan jam pulih; pengguna melihat pesan, halaman lain tidak terganggu.
- **Koneksi gagal:** dicatat peringatan (kunci hanya empat karakter akhir), kunci berikutnya dicoba.
- **Batas laju pengguna:** 6 per menit dan 100 per hari per pengguna (`throttle:ai`).
- **Hasil dipakai ulang** sehingga kuota hemat; panggilan ulang hanya lewat "Buat ulang".

## 5. Data, privasi, dan batasan

- **[FAKTA]** Prompt yang disusun kode memuat nama instansi, unit kerja, jabatan, angka agregat, perihal usulan, dan (anjab) catatan bebas pengguna. Tidak ada kode yang menyertakan NIP atau nama pegawai ke prompt (diperiksa di `AsistenAi`). Aturan ekosistem: data pribadi tidak dikirim ke layanan AI publik (`INTEGRASI.md` A8).
- **[FAKTA]** Prompt dan hasil disimpan lengkap di `ai_riwayat` (basis data KEB). Tabel ini tidak berisi data pribadi sejauh prompt di atas.
- **Risiko yang perlu dijaga:** kolom catatan bebas pada draf anjab dapat diisi pengguna dengan data apa pun; **[PERLU DILENGKAPI TIM]** apakah perlu penyaringan/peringatan di antarmuka. Layanan Gemini tier gratis mungkin memakai input untuk peningkatan layanan menurut ketentuan Google: **[PERLU DILENGKAPI TIM]** (tinjau ketentuan penyedia dan tentukan apakah tier berbayar diperlukan untuk data pemerintah).
- **Batasan model:** keluaran bersifat rekomendasi, dapat salah atau mengarang rujukan peraturan; pengguna wajib memeriksa. Instruksi sistem melarang mengarang angka, tetapi tidak ada verifikasi otomatis kebenaran faktual **[FAKTA: tidak ada]**.
- **Tidak ada:** pelatihan/penyetelan model, evaluasi kualitas otomatis, daftar kasus uji kualitas jawaban, pemantauan biaya per fitur. **[PERLU DILENGKAPI TIM]** bila diperlukan.

## 6. Pengujian

`tests/Feature/AiTest.php` memakai `Http::fake` (tanpa panggilan nyata) untuk: penggunaan ulang riwayat, pemanggilan ulang saat "Buat ulang", rotasi/istirahat kunci, penolakan saat AI nonaktif. Aturan fitur AI baru: wajib lewat `AsistenAi::riwayat()` dan punya tes dengan `Http::fake`.

## 7. Aturan untuk pengembangan berbantuan AI (ringkasan)

1. Jangan menambah fitur AI yang mengirim data per orang atau NIP.
2. Jangan menyimpan kunci API di kode, tes, atau log; hanya empat karakter akhir di log.
3. Fitur AI baru: tambah ke `AsistenAi::JENIS`, lewat `riwayat()`, `throttle:ai`, tes `Http::fake`, panduan `docs/panduan/17-asisten-ai.md`.
