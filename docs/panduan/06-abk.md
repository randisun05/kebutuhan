---
judul: Manajemen ABK (Analisis Jabatan & Beban Kerja)
ringkas: Menyusun, memfinalkan, menyalin, mengimpor, dan mencetak ABK sesuai PermenPANRB 1/2020.
bagian: Hulu — ABK & perencanaan
urutan: 20
peran: [semua]
menu: [/anjab, /anjab-rekap-unit]
---

ABK menentukan **berapa pegawai yang dibutuhkan** setiap jabatan di setiap unit. Hanya ABK berstatus **final** yang dipakai monitoring, proyeksi, dan usulan; bila ada beberapa tahun, yang dipakai adalah **ABK final tahun terbaru**.

## Rumus

Untuk setiap uraian tugas: **beban kerja = volume per tahun × norma waktu** (menit). Kebutuhan pegawai = **Σ beban kerja ÷ waktu kerja efektif**, dibulatkan (pecahan ≥ 0,5 ke atas).

{{ konstanta_abk }}

Volume boleh diisi per bulan/minggu/hari; aplikasi mengalikannya dengan pengali di atas agar setara per tahun.

![Daftar ABK](/img/panduan/abk-daftar.png)

Tombol pada daftar: **Tambah ABK (1)**, **Impor (2)**, **Salin Tahun (3)**, **Export (4)**, serta gembok **(5)** untuk memfinalkan atau membuka kembali.

## Menyusun ABK baru

1. Buka **Manajemen ABK** → **Tambah ABK**.
2. Pilih instansi, unit kerja, jabatan, dan **tahun ABK**.
3. **Tab 1 — Uraian Tugas & Beban Kerja**: tambahkan baris uraian tugas, hasil kerja, volume + periode, dan norma waktu (menit). Kebutuhan pegawai langsung terhitung di bawah tabel.
4. **Tab 2 — Informasi Jabatan**: ikhtisar dan unsur informasi jabatan (satu butir per baris):

{{ informasi_jabatan }}

5. **Tab 3 — Waktu Kerja & Proyeksi**: ubah waktu kerja efektif bila perlu (ada kalkulator hari × jam) dan isi **perkiraan pertumbuhan beban kerja per tahun (%)** untuk proyeksi 5 tahun.
6. Simpan sebagai **Draft**, periksa, lalu **Finalkan**.

### Tab 1: uraian tugas

Isi tahun **(1)**, tambahkan baris **(2)**, lengkapi tabel **(3)**, dan periksa hasilnya **(4)**. Contoh hitungannya dijelaskan di [tutorial](/panduan/00-tutorial).

![Form ABK, tab uraian tugas](/img/panduan/abk-form.png)

### Tab 2: informasi jabatan

Isi ikhtisar **(1)** dan unsur lainnya **(2)**. Isi ini tercetak pada dokumen PDF, tetapi tidak memengaruhi hitungan.

![Form ABK, tab informasi jabatan](/img/panduan/abk-info.png)

### Tab 3: waktu kerja dan proyeksi

Ubah waktu kerja efektif **(1)** hanya bila instansi memakai hari atau jam kerja berbeda. Isi pertumbuhan **(2)**, misalnya 5 bila beban kerja diperkirakan naik 5% per tahun, lalu **Simpan (3)**.

![Form ABK, tab waktu kerja](/img/panduan/abk-waktu.png)

## Memfinalkan dan membuka kembali

Klik ikon gembok (atau tombol **Finalkan** di halaman detail). ABK final mencatat siapa dan kapan memfinalkan. Klik lagi untuk mengembalikan ke draft — ABK draft dikeluarkan dari perhitungan kebutuhan.

![Detail ABK final](/img/panduan/abk-detail.png)

## Menyalin ke tahun berikutnya

- Satu ABK: buka detail → **Salin ke tahun…**.
- Seluruh instansi: di daftar ABK klik **Salin Tahun**, pilih tahun asal **(1)** (hanya ABK final yang disalin) dan tahun tujuan **(2)**, lalu **Salin semua (3)**.

![Panel salin tahun](/img/panduan/abk-salin.png)

Salinan dibuat sebagai **draft** agar volume beban kerja bisa disesuaikan sebelum difinalkan.

## Impor dan ekspor

- **Impor**: kolom `kode_unit, kode_jabatan, tahun, uraian_tugas, hasil_kerja, volume, satuan_periode, norma_waktu`. Baris dengan unit + jabatan + tahun yang sama digabung menjadi satu ABK draft. ABK final tidak ditimpa.
- **Export**: rekap ABK sesuai filter ke Excel (beban kerja, kebutuhan, existing, EJ, PEJ).
- **PDF**: dokumen Informasi Jabatan & ABK per jabatan (ikon PDF).

## Efektivitas jabatan dan unit

**EJ** = beban kerja ÷ (pegawai existing × waktu kerja efektif), dikategorikan menjadi **PEJ**. Menu **Efektivitas Unit** menghitung **EU/PEU** per unit dari ABK final.

![Efektivitas unit](/img/panduan/efektivitas.png)

{{ kategori_pej }}

EJ/EU di atas 1 berarti beban kerja melebihi kapasitas pegawai yang ada; di bawah 0,5 berarti pegawai jauh melebihi beban kerja.
