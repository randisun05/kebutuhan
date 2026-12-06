# Daftar Periksa Audit Kode (sebelum merge)

Dipakai pengembang dan pengulas untuk setiap perubahan, terutama yang dibantu AI. Centang semua butir yang relevan; butir yang dilewati ditulis alasannya di deskripsi commit/PR. Disesuaikan dengan Laravel 12 + Inertia/Vue di repo ini dan aturan `.clauderules`.

## 1. Kendali manusia atas kode AI

- [ ] Pengulas manusia membaca seluruh diff, bukan hanya ringkasan AI.
- [ ] Setiap berkas baru ada di `MODULE_MAP.md` (atau jelas termasuk modul yang ada). Tidak ada folder/kelas "bayangan" yang menduplikasi tanggung jawab.
- [ ] Tidak ada paket baru (`composer.json`, `package.json`) tanpa persetujuan; `composer.lock` tetap terkunci ke PHP 8.3.
- [ ] Tidak ada perubahan di luar lingkup tugas (cek `git diff --stat`); tidak ada berkas rahasia (`.env`, kunci, token) di diff.
- [ ] Keputusan bisnis baru tidak ditebak: ada rujukan ke keputusan pengguna/induk atau ADR.
- [ ] Satu commit per tugas, pesan commit menyebut apa dan mengapa; tanpa push sebelum ada perintah pengguna.

## 2. Keamanan (OWASP Top 10 yang relevan)

- [ ] **A01 Kontrol akses:** rute baru berada dalam grup `auth` dan `role:`/`can:` yang tepat; operator instansi dibatasi `Controller::scoped()`/`authorizeInstansi()` (uji dengan dua instansi); peran pembina dicek di `BatasiPembina`; tidak ada IDOR (id dari URL selalu diverifikasi terhadap instansi pengguna).
- [ ] **A02 Kriptografi:** token/kunci tidak di kode, log, atau respons; token koneksi tetap terenkripsi; tidak ada `md5` untuk keamanan (md5 hanya sidik cache AI).
- [ ] **A03 Injeksi:** query memakai binding (`whereRaw` dengan `?`); tanpa interpolasi input ke SQL; keluaran Markdown AI melewati penyaring HTML (`AsistenAi::html`); Vue memakai `{{ }}` bukan `v-html` untuk data pengguna.
- [ ] **A04 Desain tidak aman:** data pribadi tidak disalin dari Dashboard (ADR-0002); detail per orang hanya baca-tembus, tidak disimpan; audit `akses-data` ada.
- [ ] **A05 Salah konfigurasi:** `APP_DEBUG=false` di produksi; tidak ada rute debug; `throttle:` ada pada rute yang memanggil penyedia eksternal.
- [ ] **A06 Komponen rentan:** `composer audit` dan `npm audit` tidak menunjukkan temuan baru yang tinggi/kritis **[PERLU DILENGKAPI TIM]**: belum ada pipeline otomatis di repo.
- [ ] **A07 Autentikasi:** SSO hanya mencocokkan NIP; 2FA wajib sesuai `WAJIB_2FA_PERAN`; batas login utuh.
- [ ] **A08 Integritas data/perangkat lunak:** impor Excel divalidasi (tipe, ukuran); kiriman memakai `Idempotency-Key`; migrasi tidak mengubah yang lama.
- [ ] **A09 Log dan pemantauan:** tidak ada NIP, nama, token, atau isi respons Dashboard di `Log::`/log panggilan/pesan galat; galat dicatat dengan konteks aman.
- [ ] **A10 SSRF:** alamat tujuan HTTP keluar hanya dari `api_connections.base_url` atau konfigurasi tetap; tidak ada URL dari input pengguna.
- [ ] Unggahan: validasi MIME/ukuran, disimpan di `storage/app`, tidak dapat dieksekusi.

## 3. Privasi dan data pribadi

- [ ] Tidak ada NIP/nama asli di kode, tes, fixture, dokumen, tangkapan layar, atau pesan commit; tes memakai data palsu.
- [ ] Data pribadi tidak masuk prompt AI.
- [ ] Respons API per orang tidak disimpan di DB/log/cache/berkas (grep `Cache::`, `Log::`, `->create(`, `file_put_contents` pada jalur baru).
- [ ] Sel disamarkan Dashboard: NULL, tidak dijumlah 0, tampil "<5", total "minimal" (uji ada).

## 4. Kebenaran dan *logic drift*

- [ ] Rumus kebutuhan/existing hanya di `MonitoringService`; tidak ada salinan rumus di controller/Vue. Perbandingan tingkat instansi tidak dicampur ke hitungan per unit.
- [ ] Angka yang sama tampil identik di semua layar (mis. Monitoring, Dashboard, Laporan); filter instansi nonaktif konsisten.
- [ ] Perilaku "belum ada data" tidak berubah menjadi 0 di titik mana pun.
- [ ] Konstanta (`PeringatanService::ATURAN`, `AsistenAi::JENIS`, `Role`) diperbarui bersama panduan dinamis; `PanduanTest` hijau.
- [ ] Perilaku lama tidak berubah diam-diam: bandingkan hasil tes sebelum/sesudah; baca ADR terkait.
- [ ] Tidak ada hardcode jabatan pokok, jenjang, sumber angka, nama sheet (modul Rekomendasi JF dinamis).
- [ ] Zona waktu dan tanggal: tidak bergantung pada jam server untuk logika bisnis tanpa alasan.

## 5. Performa

- [ ] Tidak ada query N+1 (gunakan `with()`, agregasi di SQL); periksa halaman yang memuat banyak instansi (656 instansi pada data nyata).
- [ ] Query besar memakai kursor/`chunk`/limit; salinan agregat memakai `after_id` dan limit 500.
- [ ] Indeks ada untuk kolom yang disaring/di-join (mis. `instansi_siasn_id`); migrasi baru menambah indeks bila perlu.
- [ ] Pemanggilan layanan eksternal tidak di dalam loop per baris; tidak memblokir render halaman tanpa batas waktu (`timeout`).
- [ ] Memori: impor/ekspor besar tidak memuat semua baris sekaligus; tes penuh dijalankan dengan `memory_limit=1G`.
- [ ] Query portabel SQLite dan MySQL.

## 6. Kode mati dan berulang

- [ ] Tidak ada metode, rute, prop Inertia, atau komponen Vue yang tidak dipakai (cari referensi sebelum menghapus/menambah).
- [ ] Tidak ada blok kode yang disalin-tempel; gunakan layanan/komponen yang ada (mis. `PilihReferensi.vue`, `SalinanBezetting.vue`).
- [ ] Tidak ada tabel/kolom NIP atau nama ASN baru; jalur JF lama (`jf_asn`, `jf:sync`, koneksi `ujikom`) tidak dihidupkan kembali (`TanpaDataPribadiJfTest` harus lulus).
- [ ] Tidak ada komentar `TODO`/kode yang dikomentari tanpa tiket; tidak ada berkas cadangan di repo (`*.bak-*` tidak di-commit).
- [ ] `public/build` dibangun ulang (`npm run build`) bila `resources/js` berubah dan tidak diedit manual.

## 7. Galat dan ketahanan

- [ ] Tidak ada `catch` kosong; galat sementara vs permanen dibedakan (lihat `.clauderules` §4).
- [ ] Kegagalan penyedia eksternal tidak merusak data (transaksi, salinan lama dipertahankan) dan tidak menjatuhkan halaman.
- [ ] Pesan ke pengguna berbahasa Indonesia dan tidak membocorkan detail internal.

## 8. Basis data

- [ ] Migrasi baru (bukan mengubah lama), punya `down()`, portabel, tanpa data nyata; cadangan dibuat sebelum dijalankan pada data lokal.
- [ ] Tidak ada `migrate:fresh`/`db:wipe` pada basis data berisi data.
- [ ] Perubahan skema dicerminkan di `ARCHITECTURE.md` (ERD) bila signifikan.

## 9. Pengujian dan dokumentasi

- [ ] Tes baru untuk perilaku baru, termasuk kasus tepi (data kosong, sel disamarkan, instansi tanpa ID, operator instansi lain) memakai `Http::fake` dan data palsu.
- [ ] `php -d memory_limit=1G vendor/bin/phpunit` hijau; `vendor/bin/pint --test` hijau; `npm run build` sukses.
- [ ] Panduan (`docs/panduan/*`) dan entri baru di `perubahan.md` diperbarui untuk perubahan yang terlihat pengguna; gambar panduan diperbarui bila tampilan berubah.
- [ ] Baris baru di `INTEGRASI.md` bagian C2; ADR baru bila keputusan arsitektur berubah; `FEATURE_SPEC.md`/`API_SPECIFICATION.md`/`CHANGELOG.md` diperbarui.
- [ ] Laporan ke induk memuat hash commit, daftar berkas, hasil tes, dan hal yang ditunda.

## 10. Tanda bahaya khusus kode berbantuan AI

- Kode terlihat rapi tetapi memanggil fungsi/kolom yang tidak ada: jalankan tes dan cari simbol di repo.
- AI "memperbaiki" tes agar lulus alih-alih memperbaiki kode: baca perubahan pada berkas tes.
- Perubahan tersebar ke banyak berkas untuk tugas kecil: curigai lingkup yang melebar.
- Klaim "sudah diuji di browser" tanpa bukti: server pengembangan sering mati; minta bukti atau tandai belum diuji.
- Angka nol muncul di tempat yang seharusnya "belum ada data".
