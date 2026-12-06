# ADR-0001: Mencatat keputusan arsitektur

- **Status:** Approved
- **Tanggal:** 2026-12-06
- **Pemilik:** tim KEB (disetujui lewat induk komando integrasi) **[PERLU DILENGKAPI TIM]**: nama penyetuju resmi.

## Konteks

SIMONKEB dikembangkan dengan bantuan AI dan berintegrasi dengan Dashboard (DSB). Keputusan penting (mis. batas data pribadi, sumber kebenaran) tersebar di `INTEGRASI.md` bagian C2 dan pesan antar-sesi. Tanpa catatan tunggal, keputusan mudah terlupa atau terbalik diam-diam oleh perubahan kode berikutnya.

## Opsi

1. Tidak mencatat; mengandalkan riwayat commit dan `INTEGRASI.md`.
2. Menulis keputusan di `INTEGRASI.md` saja.
3. ADR (Architecture Decision Record) satu berkas per keputusan di `docs/dokumentasi/ADR/`, ditautkan dari `INTEGRASI.md`.

## Keputusan

Memakai opsi 3. Setiap keputusan yang mengikat desain lintas modul atau lintas aplikasi dicatat sebagai ADR bernomor urut `NNNN-judul.md` dengan bagian: Status, Konteks, Opsi, Keputusan, Konsekuensi. Status yang dipakai: Proposed, Approved, Superseded (dengan tautan penggantinya). ADR yang sudah Approved tidak diedit isinya; perubahan dibuat sebagai ADR baru yang menggantikannya.

## Konsekuensi

- Asisten AI dan pengembang wajib membaca ADR terkait sebelum mengubah area itu (diacu di `.clauderules`).
- Ada beban menulis; dibatasi pada keputusan besar.
- `INTEGRASI.md` tetap menjadi log progres; ADR menjadi alasan keputusan.
- ADR awal: 0002 (tanpa salinan data pribadi ASN), 0003 (perbandingan tingkat instansi), 0004 (Dashboard sebagai hub dan referensi baku).
