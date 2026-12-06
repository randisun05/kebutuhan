---
judul: Eksisting JF dan Padanan Unit
ringkas: Eksisting JF dibaca dari Dashboard (agregat per unit); SIMONKEB tidak menyimpan data per orang.
bagian: Hulu — organisasi & data
urutan: 11
peran: [admin, operator_instansi]
menu: [/pegawai-jf, /padanan-unit]
---

SIMONKEB **tidak menyimpan dan tidak mengolah data per orang**. Seluruh angka existing berasal dari **Dashboard** dalam bentuk agregat. Menu input pegawai, impor Excel, riwayat pegawai, Kualitas Data, dan sinkron SIASN per orang sudah dihapus.

## Eksisting JF (dari Dashboard)

Menu *Hulu → Eksisting JF* menampilkan daftar pegawai JF per instansi yang **dibaca langsung dari Dashboard saat halaman dibuka** (NIP, nama, jabatan, jenjang, status), tanpa disalin ke SIMONKEB. Filter jabatan dan jenjang tersedia. Operator instansi hanya melihat instansinya sendiri; setiap pembukaan tercatat di Log Audit (siapa dan instansi, tanpa isi daftar).

## Padanan Unit SIASN

Agregat JF per unit kerja disalin dari Dashboard setiap malam (tanpa data per orang). Di menu **Padanan Unit SIASN**, administrator atau operator instansi memasangkan tiap unit menurut Dashboard dengan unit kerja di SIMONKEB. Kuncinya ID instansi dan ID unit SIASN, bukan nama. Aplikasi hanya mengusulkan padanan dari kemiripan nama; Anda yang menekan **Simpan**. Perubahan padanan tercatat di Log Audit.

Unit yang belum dipadankan tampil **belum ada data existing**, bukan nol. Posisinya tidak dihitung kosong dan tidak masuk angka kurang/lebih di monitoring, proyeksi, dan laporan.

## Pensiun

Pensiun per orang tidak dihitung di SIMONKEB. Gambaran pensiun tingkat instansi per jabatan dan tahun diambil dari agregat Dashboard (lihat [Analitik](/panduan/11-analitik) dan [Laporan](/panduan/14-laporan)). Angka yang kurang dari 5 orang disamarkan oleh Dashboard dan tampil sebagai **<5**.
