---
judul: Perbandingan kebutuhan JF
ringkas: Rekomendasi BKN, penetapan KemenPANRB, ABK, dan bezetting dari beberapa sumber berdampingan sebagai referensi.
bagian: Hilir — usulan s.d. penetapan
urutan: 33
peran: [admin, operator_instansi, verifikator_bkn, validator_kemenpan, pimpinan, pembina]
menu: [/perbandingan-jf]
---

Halaman **Perbandingan Kebutuhan JF** menaruh beberapa sumber angka **berdampingan sebagai referensi** untuk satu instansi dan satu jabatan pokok JF. Tidak ada sumber yang menjadi patokan dan tidak ada yang saling membatasi; sumber yang berbeda memang boleh berbeda. **Kolom kosong (–) berarti tidak ada data**, bukan nol.

Untuk melihat kurang atau lebihnya tiap instansi terhadap satu patokan, buka [Posisi Instansi](/panduan/12-posisi-instansi).

## Sumber

Kolom mengikuti **sumber aktif** milik instansi pembina (menu [Master JF & Sumber](/panduan/19-master-jf)). Bawaan untuk BKN:

| Kelompok | Sumber | Asal nilai |
| --- | --- | --- |
| Kebutuhan | Rekomendasi BKN, Penetapan KemenPANRB | Impor Excel rekap tim data |
| Kebutuhan | ABK SIMONKEB | Dihitung langsung: ABK final terbaru per unit kerja, dijumlahkan per instansi |
| Bezetting | Bezetting saat rekomendasi | Impor Excel (foto saat rekomendasi disusun) |
| Bezetting | Pegawai aktif SIMONKEB | Dihitung langsung: pegawai aktif per jabatan (kondisi kini) |
| Bezetting | Bezetting API Dashboard | Ditarik dari API Dashboard (nonaktif sampai koneksi diatur di menu Integrasi) |

Sumber **ABK** dan **pegawai** SIMONKEB hanya terisi bila (1) nama instansi sudah dipetakan ke referensi instansi BKN yang dikaitkan ke instansi di aplikasi, dan (2) jabatan SIMONKEB-nya sudah **dikaitkan ke JF MASN** di form Jabatan ([Referensi jabatan](/panduan/16-administrasi)). Jabatan tanpa kaitan diabaikan.

## Membaca daftar

Satu baris = satu instansi × jabatan pokok, dengan jumlah semua jenjang per sumber. Sumber **sejenis** dibandingkan sesamanya: kebutuhan dengan kebutuhan, bezetting dengan bezetting. Bila selisih terbesar melampaui **ambang** (bawaan 20% dari nilai terbesar), selnya diberi warna (kuning untuk kebutuhan, merah untuk bezetting) sebagai tanda **berjauhan**: itu undangan untuk memeriksa, bukan penilaian benar atau salah. Saring menurut instansi, jabatan, atau hanya yang berjauhan.

## Rincian

Klik **Rincian** untuk melihat perbandingan **per jenjang** dan, bila ada data SIMONKEB, **per unit kerja** (ABK dan pegawai aktif). Rekomendasi dan penetapan hanya tersedia per instansi, sehingga tidak dirinci per unit.

## Siapa melihat apa

- **Operator Instansi Pembina**: hanya data pembinanya.
- **Operator instansi**: hanya instansinya sendiri.
- **Administrator dan peran lain**: semua pembina (pilih lewat *Instansi pembina*).

## Konteks ukom dan pembinaan dari Dashboard

Setelah rekap dari Dashboard pernah disalin, tabel memiliki dua kolom tambahan **Konteks Dashboard**:

- **Lulus ukom**: jumlah lulus / hadir uji kompetensi instansi itu di semua periode yang tercatat di Dashboard, beserta persentasenya.
- **Pembinaan**: jumlah kegiatan pembinaan yang diikuti instansi itu dan tanggal terakhir dibina.

Kedua kolom hanya sebagai **konteks** untuk menilai kesiapan instansi (misalnya sebagai dasar sasaran penataan), **tidak mengubah angka kebutuhan** apa pun. Angkanya per instansi, sehingga sama untuk semua jabatan pada instansi yang sama. Tulisan "disamarkan" berarti Dashboard menyembunyikan angka kecil untuk melindungi perorangan (bukan nol), dan tanda "≥" berarti jumlah sebenarnya lebih besar karena sebagian disamarkan. Tanda "–" berarti Dashboard belum mencatat data untuk instansi itu, atau alias instansi belum memiliki kode baku. Rekap disalin ulang setiap malam (lihat [Integrasi](/panduan/21-integrasi)).

## Menghubungkan bezetting dari API Dashboard

Sumber **Bezetting Dashboard** nonaktif sampai API Dashboard dihubungkan oleh administrator: atur dan uji koneksinya di menu **Integrasi** (lihat [Integrasi dengan Dashboard](/panduan/21-integrasi)), lalu aktifkan sumbernya di **Master JF & Sumber**. Bezetting ditarik otomatis setiap malam. Setelah aktif, kolomnya muncul berdampingan dengan sumber lain di halaman ini.

Angka bezetting dari Dashboard adalah **salinan**. Di atas ringkasan tampil tanggal data dan waktu salinan terakhir ditarik. Catatan itu berubah kuning bila salinan berumur 2 hari atau lebih atau tarikan terakhir gagal; artinya angkanya bisa sudah berbeda dengan Dashboard. Laporkan ke administrator agar koneksi diperiksa di menu Integrasi.
