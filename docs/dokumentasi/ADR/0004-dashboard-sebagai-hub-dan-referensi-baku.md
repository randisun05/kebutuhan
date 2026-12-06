# ADR-0004: Dashboard sebagai hub dan referensi baku identik antar-proyek

- **Status:** Approved
- **Tanggal:** 2026-11-29 (standar `INTEGRASI.md` A1-A6; dicatat sebagai ADR 2026-12-06)

## Konteks

Ekosistem Dit. JF MASN terdiri dari DSB, KEB, UJK, POR, dan KBB. Pertukaran data langsung antar-aplikasi membuat kontrak tak terkendali dan nama referensi (instansi, jabatan, jenjang) berbeda-beda.

## Opsi

1. Setiap aplikasi memanggil aplikasi lain langsung.
2. Dashboard sebagai pusat pertukaran; semua aplikasi kirim dan ambil lewat API Dashboard; referensi baku dikelola Dashboard.

## Keputusan

Opsi 2 (`INTEGRASI.md` A3):

- KEB berbicara hanya dengan DSB lewat `/api/v1` (Bearer `pusbin_…`).
- Pencocokan data lintas aplikasi memakai kode baku (`instansi_siasn_id`, `kel_jabatan_siasn_id`, `jenjang_kode`), bukan nama.
- Pengaturan koneksi di tabel `api_connections`, bukan `.env` (KEB-01).
- Kontrak berubah di DSB lebih dulu; KEB mengikuti lewat induk.
- Kegagalan ditangani: 401/403/404 berhenti, 422 perbaiki data, 429 tunggu `Retry-After`, 5xx dan jaringan diulang bertahap.

## Konsekuensi

- Satu titik kontrol keamanan, audit, dan batas laju di DSB.
- KEB bergantung pada ketersediaan DSB untuk fitur integrasi; fitur inti (monitoring dari data lokal) tetap jalan tanpa DSB.
- Jalur JF lama (API pembina, `ujikom`) melanggar prinsip ini dan sudah dihapus dari kode (KEB-05 final; migrasi tabel menunggu aba-aba induk).
