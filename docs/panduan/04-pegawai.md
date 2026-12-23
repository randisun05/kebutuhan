---
judul: Data pegawai existing
ringkas: Input manual, impor Excel, riwayat mutasi, dan status aktif pegawai.
bagian: Hulu — organisasi & data
urutan: 11
peran: [admin, operator_instansi]
menu: [/pegawai]
---

Data pegawai aktif adalah angka **existing** pada monitoring. Ada tiga cara memperbaruinya: **manual**, **impor Excel**, dan **sinkron SIASN** (lihat [Integrasi SIASN](/panduan/05-siasn)).

![Daftar pegawai](/img/panduan/pegawai.png)

Tombol **Tambah (1)** untuk input manual, **Impor Excel (2)** untuk banyak data, dan penyaring **(3)** untuk mencari.

## Menambah atau mengubah pegawai

1. Buka **Data Pegawai (Existing)** → **Tambah**.
2. Pilih instansi, unit kerja, jabatan; isi NIP (18 digit), nama, status (PNS/PPPK), golongan, pendidikan.
3. Isi **tanggal lahir** — dipakai menghitung **TMT pensiun** otomatis dari batas usia pensiun (BUP) jabatan.
4. Saat mengubah unit/jabatan/status, isi **Keterangan perubahan** (misalnya nomor SK mutasi) agar tercatat di riwayat.

Pegawai yang pensiun/berhenti cukup **dinonaktifkan** (hilangkan centang *Aktif*), jangan dihapus, agar histori tetap utuh.

![Form tambah pegawai](/img/panduan/tutorial-02-pegawai.png)

## Impor dari Excel

1. Klik **Impor Excel**, pilih **Instansi (1)**, lalu **Unduh template (2)**.
2. Isi satu baris untuk setiap pegawai:

| Kolom | Wajib | Isi |
| --- | --- | --- |
| `nip` | Ya | 18 digit. Format sel sebagai **Teks** agar angkanya tidak berubah |
| `nama` | Ya | Nama lengkap |
| `kode_unit` | Ya | Kode pada menu Organisasi & Unit Kerja |
| `kode_jabatan` | Ya | Kode pada referensi jabatan; minta daftarnya ke administrator |
| `status_kepegawaian` | Tidak | `pns` atau `pppk` (kosong = `pns`) |
| `golongan`, `pendidikan` | Tidak | Misalnya `III/a`, `S1` |
| `tanggal_lahir` | Disarankan | `1990-01-31`; dipakai menghitung pensiun |
| `tmt_jabatan` | Tidak | `2020-01-01` |

3. Pilih **Berkas (3)**, maksimal 10 MB, lalu klik **Impor (4)**.

![Halaman impor pegawai](/img/panduan/pegawai-impor.png)

> Kolom yang dikosongkan akan **mengosongkan** data pegawai yang sudah ada, dan pegawai nonaktif yang ikut diimpor menjadi aktif lagi.

NIP yang sudah ada diperbarui (mutasi tercatat di riwayat), NIP baru ditambahkan. Baris yang gagal ditampilkan beserta alasannya.

## Riwayat pegawai

Di halaman ubah pegawai terdapat **Riwayat jabatan & mutasi (2)**: masuk/aktif, keluar/nonaktif, mutasi unit, dan pergantian jabatan — lengkap dengan waktu, keterangan, dan siapa/sumber perubahannya (manual, impor, SIASN). Riwayat inilah yang dipakai [Histori Existing](/panduan/12-histori). Isi **Keterangan perubahan (1)** setiap kali memutasikan pegawai.

![Riwayat pegawai](/img/panduan/pegawai-riwayat.png)

## Filter

Filter berdasarkan unit (termasuk sub-unit), jenis jabatan, status aktif, atau **Pensiun ≤ 5 th** untuk melihat pegawai yang segera mencapai BUP.
