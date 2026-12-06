# Paket Dokumentasi SIMONKEB (KEB)

Paket ini melengkapi dokumen yang sudah ada (tidak menimpanya): `INTEGRASI.md` (standar dan log integrasi), `docs/KONTEKS-EKOSISTEM.md`, `docs/API-DASHBOARD.md`, `docs/DEPLOY.md`, `docs/panduan/` (panduan pengguna dan riwayat versi `perubahan.md`), `CLAUDE.md`, dan `README.md` root.

| Berkas | Isi |
| --- | --- |
| `ARCHITECTURE.md` | Arsitektur, topologi, alur data, autentikasi, jalur baca-tembus, ERD ringkas |
| `MODULE_MAP.md` | Peta folder dan modul, ketergantungan, aturan anti-*shadow code* |
| `.clauderules` | Aturan untuk asisten AI (termasuk "KEB tidak menyalin data pribadi ASN") |
| `FEATURE_SPEC.md` | Matriks fitur F-01 s.d. F-24 |
| `CHANGELOG.md` | Riwayat perubahan (Keep a Changelog), selaras dengan v1.0.0 s.d. v1.16.0 |
| `ADR/` | Catatan keputusan: 0001 (ADR), 0002 (tanpa salinan data pribadi), 0003 (banding tingkat instansi), 0004 (Dashboard hub) |
| `API_SPECIFICATION.md` | API Dashboard yang dipakai KEB, API yang disediakan KEB, penyedia lain |
| `AI_ENGINE_SPEC.md` | Komponen AI (Gemini) |
| `AI_CODE_AUDIT_CHECKLIST.md` | Daftar periksa sebelum merge |
| `DEPLOYMENT_OPS.md` | Setup, variabel lingkungan (nama saja), jadwal, pemantauan, pemulihan |
| `gambar/*.png` | Diagram (versi gambar; versi teks ASCII ada di Markdown) |
| `SIMONKEB-Dokumentasi.docx` | Gabungan semua dokumen dengan sampul, daftar isi, penomoran, dan gambar |
| `alat/` | Skrip pembuat gambar dan DOCX |

## Penanda

**[FAKTA]** dari kode atau dokumen repo. **[ASUMSI]** perlu dikonfirmasi tim. **[PERLU DILENGKAPI TIM]** tidak ada di repo.

## Membangun ulang gambar dan DOCX

Alat yang dipakai (sudah terpasang, tanpa layanan daring): Python 3, `python-docx`, `matplotlib`. Dari folder `docs/dokumentasi`:

```bash
python alat/gambar.py        # membuat gambar/*.png
python alat/bangun_docx.py   # membuat SIMONKEB-Dokumentasi.docx
```

Buka DOCX di Microsoft Word; saat diminta memperbarui bidang, pilih Ya agar daftar isi rinci dan nomor halaman terisi (atau klik kanan pada daftar isi > Perbarui bidang). Setelah mengubah Markdown, bangun ulang DOCX.

## Memelihara paket

- Perubahan arsitektur atau keputusan penting: tulis ADR baru (jangan mengedit ADR yang sudah Approved).
- Perubahan fitur, API, jadwal, atau variabel lingkungan: perbarui berkas terkait pada commit yang sama.
- Tanpa token, kredensial, IP internal, NIP, atau nama asli di seluruh dokumen.
