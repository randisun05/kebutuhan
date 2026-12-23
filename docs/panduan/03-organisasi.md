---
judul: Organisasi, unit kerja, dan peta jabatan
ringkas: Menyusun struktur unit kerja bertingkat, impor Excel, aktif/nonaktif, dan mencetak peta jabatan.
bagian: Hulu — organisasi & data
urutan: 10
peran: [admin, operator_instansi]
menu: [/unit-kerja, /peta-jabatan, /instansi]
---

Struktur organisasi menjadi dasar ABK, monitoring per unit, dan peta jabatan.

## Menambah unit kerja

1. Buka **Organisasi & Unit Kerja**, pilih instansi **(1)** (khusus administrator).
2. Klik **Tambah Unit (2)**.
3. Isi **Unit induk** (kosongkan untuk unit tertinggi), **Kode** (dipakai untuk impor Excel), **Nama**, **Eselon**, dan **Nama jabatan pimpinan**.
4. **ID Unor SIASN** terisi otomatis bila unit disinkron dari SIASN; boleh diisi manual agar sinkron pegawai dapat memetakan unit.
5. Klik **Simpan**.

![Manajemen organisasi](/img/panduan/unit-kerja.png)

## Impor struktur dari Excel

1. Klik **Impor Excel**, lalu unduh **Template (1)**.
2. Isi satu baris untuk setiap unit:

| Kolom | Wajib | Isi |
| --- | --- | --- |
| `kode` | Ya | Kode unik unit, misalnya `UK-010` |
| `nama` | Ya | Nama unit kerja |
| `kode_induk` | Tidak | Kode unit di atasnya; kosongkan untuk unit tertinggi |
| `eselon` | Tidak | `I`, `II`, `III`, `IV`, atau `non` |
| `nama_jabatan_pimpinan` | Tidak | Misalnya *Kepala Bagian Organisasi* |
| `siasn_unor_id` | Tidak | ID unor SIASN bila diketahui |

3. Pilih berkas **(2)**, periksa nama instansi pada tombol, lalu klik **Impor (3)**.

![Panel impor unit kerja](/img/panduan/unit-impor.png)

Unit dicocokkan berdasarkan **kode**: kode yang sudah ada diperbarui, kode baru ditambahkan. Kolom `kode_induk` membentuk hierarki, sehingga urutan baris bebas.

## Menonaktifkan unit

Klik ikon sakelar **(5)** pada baris unit. Unit nonaktif tetap tersimpan (riwayat tidak hilang) dan ditandai *nonaktif*. Unit yang masih memiliki pegawai atau sub-unit tidak dapat dihapus — pindahkan pegawainya dulu atau nonaktifkan saja.

## Peta jabatan

Menu **Peta Jabatan** (atau tombol **(4)**) menampilkan setiap unit (bertingkat) beserta jabatannya: **kelas jabatan**, **B** (bezetting/existing), **K** (kebutuhan ABK), dan **+/−**. Klik **Cetak** untuk mencetak atau menyimpan sebagai PDF dari browser.

![Peta jabatan](/img/panduan/peta-jabatan.png)
