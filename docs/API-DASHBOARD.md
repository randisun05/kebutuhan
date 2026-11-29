# Menarik bezetting JF dari API Dashboard (KEB-03)

SIMONKEB menarik jumlah ASN JF kondisi kini (atau snapshot) dari Dashboard (PUSBIN), pusat pertukaran data ekosistem
(INTEGRASI.md A3/A6). Alamat, token, batas waktu, saklar, dan jam tarik diatur di menu **Integrasi** (tabel `api_connections`
kunci `pusbin`, token terenkripsi; tabel `pengaturan`), bukan di `.env`. Kontrak mesin-baca: `skripsi/pusbin-laravel/docs/openapi.yaml`.

## Kontrak (DSB-05)

`GET {alamat dasar}/api/v1/jf/bezetting?instansi_pembina_kode=bkn&per=2026-11-01&after_id=&limit=500`
(header `Authorization: Bearer pusbin_…`, scope `jf-agregat`)

```json
{
  "per": "2026-11-01",
  "data": [
    { "id": 1, "instansi_siasn_id": "A5EB03E2…", "instansi_nama": "Kementerian X",
      "kel_jabatan_siasn_id": "142ed095…", "kel_jabatan_nama": "Analis SDM Aparatur", "jabatan_siasn_id": "…",
      "jenjang_kode": "MU", "jenjang_nama": "Ahli Muda", "jenis_asn": "PNS", "jumlah": 12, "terpetakan": true }
  ],
  "meta": { "sumber": "snapshot", "instansi_pembina_kode": "bkn", "count": 1, "total_baris": 1, "total_jumlah": 12,
            "belum_terpetakan": 0, "belum_terpetakan_jumlah": 0, "next_after_id": null, "has_more": false, "generated_at": "…" }
}
```

- `instansi_pembina_kode` = **kode baku** instansi pembina (menu Master JF & Sumber → Instansi pembina).
- `per` opsional: tanpa itu data terkini (`per: null`, disimpan dengan tanggal hari ini); dengan itu snapshot terdekat pada/sebelum
  tanggal tersebut (404 bila belum ada snapshot).
- Halaman berikut: `after_id = meta.next_after_id` selama `meta.has_more`. `id` hanya kursor, bukan kunci tetap.

## Pencocokan (lewat kode baku, bukan nama)

| Field | Dicocokkan ke |
|---|---|
| `instansi_siasn_id` | alias instansi dengan kode itu; bila belum ada dibuat alias baru (lewat referensi instansi BKN bila ada) |
| `kel_jabatan_siasn_id` | jabatan pokok milik pembina dengan kode baku itu |
| `jenjang_kode` | jenjang dengan kode baku itu, dan harus berlaku untuk jabatan tersebut |

- PNS dan PPPK (serta baris ganda) dijumlahkan per instansi × jabatan × jenjang.
- Baris berkode null (`terpetakan=false`) dan kode yang tidak dikenal master **dilaporkan, tidak membuat master baru**.
- Angka disimpan berversi di `kebutuhan_fakta`: versi baru hanya bila nilainya berubah.

## Langkah menghubungkan

1. Menu **Integrasi** → kartu Dashboard: alamat dasar (tanpa `/api/v1`), token, centang Aktif, Simpan, **Uji koneksi** (`GET /api/v1/ping`).
2. Pastikan instansi pembina, jabatan pokok, dan jenjang memiliki kode baku (menu Master JF & Sumber; kartu Referensi baku di menu Integrasi).
3. Aktifkan sumber **Bezetting Dashboard** (menu Master JF & Sumber).
4. Uji tanpa menulis: `php artisan jf:tarik-dashboard --uji` (jumlah baris, belum terpetakan, siap ditulis, dan daftar yang tak cocok).
5. Tarik: `php artisan jf:tarik-dashboard` (opsi `--pembina=KODE`, `--per=YYYY-MM-DD`).
6. Jadwal: jam tarik harian diatur di menu Integrasi (bawaan 02.30); berjalan selama koneksi dan sumber sama-sama aktif.

## Pesan kesalahan umum

| Pesan | Penyebab |
|---|---|
| koneksi Dashboard belum aktif | koneksi belum disimpan atau dinonaktifkan di menu Integrasi |
| belum punya kode baku | instansi pembina belum ditautkan ke referensi `instansi-pembina` |
| menolak akses (401/403) | token salah/kedaluwarsa, IP belum diizinkan, atau klien belum diberi scope `jf-agregat` |
| belum memiliki snapshot | `--per` lebih awal dari snapshot pertama Dashboard |
| kursor tidak bergerak | `next_after_id` tidak berubah; laporkan ke admin Dashboard |
