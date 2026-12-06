"""Menggabungkan paket dokumentasi (Markdown) menjadi satu DOCX: sampul, daftar isi, penomoran bab, tabel, gambar.
Alat: python-docx saja (lokal). Jalankan dari docs/dokumentasi:  python alat/gambar.py && python alat/bangun_docx.py
Penanda  <!-- GAMBAR: id -->  sebelum blok kode ASCII = ganti blok itu dengan gambar/id.png di DOCX."""
import os
import re
from docx import Document
from docx.enum.section import WD_ORIENT
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
KELUAR = os.path.join(DIR, "SIMONKEB-Dokumentasi.docx")
BAB = [("ARCHITECTURE.md", "Arsitektur"), ("MODULE_MAP.md", "Peta Modul"), (".clauderules", "Aturan untuk Asisten AI (.clauderules)"),
       ("FEATURE_SPEC.md", "Spesifikasi Fitur"), ("CHANGELOG.md", "Changelog"), ("ADR", "Catatan Keputusan Arsitektur (ADR)"),
       ("API_SPECIFICATION.md", "Spesifikasi API"), ("AI_ENGINE_SPEC.md", "Spesifikasi Komponen AI"),
       ("AI_CODE_AUDIT_CHECKLIST.md", "Daftar Periksa Audit Kode"), ("DEPLOYMENT_OPS.md", "Deployment dan Operasi")]
JUDUL_GAMBAR = {"topologi": "Topologi sistem", "alur-data": "Alur data malam KEB - Dashboard", "baca-tembus": "Jalur baca-tembus daftar pegawai JF",
                "autentikasi": "Alur autentikasi dan integrasi", "deploy": "Alur deploy dan operasi", "erd": "ERD ringkas"}
NOMOR_GAMBAR = {}


def medan(par, instr):
    """Sisipkan field Word (mis. TOC, PAGE)."""
    for tipe, teks in (("begin", None), (None, instr), ("separate", None), ("text", "Klik kanan > Perbarui bidang untuk memuat daftar isi."), ("end", None)):
        r = par.add_run()
        if tipe in ("begin", "separate", "end"):
            e = OxmlElement("w:fldChar"); e.set(qn("w:fldCharType"), tipe); r._r.append(e)
        elif tipe == "text":
            r.text = teks
        else:
            e = OxmlElement("w:instrText"); e.set(qn("xml:space"), "preserve"); e.text = teks; r._r.append(e)


def latar(sel, hex_):
    tcPr = sel._tc.get_or_add_tcPr(); s = OxmlElement("w:shd")
    s.set(qn("w:val"), "clear"); s.set(qn("w:color"), "auto"); s.set(qn("w:fill"), hex_); tcPr.append(s)


def inline(par, teks, ukuran=None, tebal=False):
    teks = re.sub(r"\[([^\]]+)\]\((?:[^)]+)\)", r"\1", teks)
    for bagian in re.split(r"(\*\*[^*]+\*\*|`[^`]+`)", teks):
        if not bagian:
            continue
        if bagian.startswith("**") and bagian.endswith("**"):
            r = par.add_run(bagian[2:-2]); r.bold = True
        elif bagian.startswith("`") and bagian.endswith("`"):
            r = par.add_run(bagian[1:-1]); r.font.name = "Consolas"; r._r.get_or_add_rPr().rFonts.set(qn("w:eastAsia"), "Consolas")
            r.font.color.rgb = RGBColor(0x9C, 0x1C, 0x1C)
        else:
            r = par.add_run(bagian); r.bold = tebal or None
        if ukuran:
            r.font.size = Pt(ukuran)


def tabel(doc, baris):
    sel = [[c.strip() for c in b.strip().strip("|").split("|")] for b in baris if not re.match(r"^\s*\|[\s:|-]+\|\s*$", b)]
    n = max(len(r) for r in sel)
    t = doc.add_table(rows=len(sel), cols=n); t.style = "Table Grid"; t.alignment = WD_TABLE_ALIGNMENT.CENTER
    uk = 7.5 if n >= 5 else 8.5
    for i, r in enumerate(sel):
        for j in range(n):
            c = t.cell(i, j); c.text = ""; p = c.paragraphs[0]; p.paragraph_format.space_after = Pt(1)
            inline(p, r[j] if j < len(r) else "", uk, tebal=(i == 0))
            if i == 0:
                latar(c, "D9E2F3")
    if sel:
        tr = t.rows[0]._tr; pr = tr.get_or_add_trPr(); h = OxmlElement("w:tblHeader"); h.set(qn("w:val"), "true"); pr.append(h)
    doc.add_paragraph().paragraph_format.space_after = Pt(2)


def kode(doc, baris):
    t = doc.add_table(rows=1, cols=1); t.style = "Table Grid"; c = t.cell(0, 0); latar(c, "F5F5F5"); c.text = ""
    for k, b in enumerate(baris):
        p = c.paragraphs[0] if k == 0 else c.add_paragraph()
        p.paragraph_format.space_after = Pt(0); p.paragraph_format.line_spacing = 1.0
        r = p.add_run(b.rstrip() or " "); r.font.name = "Consolas"; r.font.size = Pt(7.5); r._r.get_or_add_rPr().rFonts.set(qn("w:eastAsia"), "Consolas")
    doc.add_paragraph().paragraph_format.space_after = Pt(2)


def gambar(doc, id_):
    NOMOR_GAMBAR.setdefault(id_, len(NOMOR_GAMBAR) + 1)
    p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run().add_picture(os.path.join(DIR, "gambar", id_ + ".png"), width=Cm(16.5))
    c = doc.add_paragraph(); c.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = c.add_run(f"Gambar {NOMOR_GAMBAR[id_]}. {JUDUL_GAMBAR[id_]} (versi teks tersedia di berkas Markdown)"); r.italic = True; r.font.size = Pt(8.5)


def bersih(t):
    """Buang nomor bawaan Markdown ("4.1 ") dan tanda kode dari judul; penomoran dibuat oleh penyusun."""
    return re.sub(r"^\d+(\.\d+)*\.?\s+", "", t.strip()).replace("`", "")


def render(doc, teks, bab, offset=0, judul_h1=None, dasar=1):
    """Render satu dokumen Markdown. H1 dokumen = judul bab (dilewati bila judul_h1 diberikan); H2.. = sub-bab bernomor."""
    L = teks.split("\n"); i = 0; h = [0, 0, 0]; kg = None
    while i < len(L):
        s = L[i]
        if s.startswith("<!-- GAMBAR:"):
            kg = re.search(r"GAMBAR:\s*(\S+)\s*-->", s).group(1); i += 1; continue
        if s.startswith("```"):
            j = i + 1
            while j < len(L) and not L[j].startswith("```"):
                j += 1
            blok = L[i + 1:j]; i = j + 1
            if kg:
                gambar(doc, kg); kg = None
            else:
                kode(doc, blok)
            continue
        m = re.match(r"^(#{1,4})\s+(.*)", s)
        if m:
            n = len(m.group(1)) + offset
            if n == 1 and judul_h1 is None:
                i += 1; continue
            if n == 1:
                i += 1; continue
            lvl = n - 1   # 1 = sub-bab (H2)
            h[lvl - 1] += 1
            for k in range(lvl, 3):
                h[k] = 0
            nomor = ".".join(str(x) for x in [bab] + h[:lvl])
            doc.add_heading(f"{nomor} {bersih(m.group(2))}", level=min(lvl + dasar, 4)); i += 1; continue
        if s.startswith("|"):
            j = i
            while j < len(L) and L[j].startswith("|"):
                j += 1
            tabel(doc, L[i:j]); i = j; continue
        if re.match(r"^\s*[-*]\s+", s) or re.match(r"^\s*\d+\.\s+", s):
            num = bool(re.match(r"^\s*\d+\.\s+", s))
            isi = re.sub(r"^\s*(?:[-*]|\d+\.)\s+", "", s)
            p = doc.add_paragraph(style=None if num else "List Bullet"); p.paragraph_format.space_after = Pt(1)
            if num:
                p.paragraph_format.left_indent = Cm(0.9); p.paragraph_format.first_line_indent = Cm(-0.6)
                isi = re.match(r"^\s*(\d+)\.", s).group(1) + ". " + isi
            isi = isi.replace("[ ]", "☐").replace("[x]", "☑"); inline(p, isi); i += 1; continue
        if s.startswith(">"):
            p = doc.add_paragraph(); p.paragraph_format.left_indent = Cm(0.8); inline(p, s.lstrip("> ").strip(), 9)
            for r in p.runs:
                r.italic = True
            i += 1; continue
        if not s.strip() or s.strip() == "---":
            i += 1; continue
        p = doc.add_paragraph(); p.paragraph_format.space_after = Pt(4); inline(p, s.strip()); i += 1


def main():
    doc = Document()
    sec = doc.sections[0]; sec.page_width, sec.page_height = Cm(21), Cm(29.7)
    sec.left_margin = sec.right_margin = Cm(1.9); sec.top_margin = Cm(2); sec.bottom_margin = Cm(1.8)
    st = doc.styles["Normal"]; st.font.name = "Calibri"; st.font.size = Pt(10)
    st.element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    for nama, uk in (("Heading 1", 18), ("Heading 2", 14), ("Heading 3", 12), ("Heading 4", 10.5)):
        doc.styles[nama].font.size = Pt(uk); doc.styles[nama].font.color.rgb = RGBColor(0x1F, 0x3A, 0x6E); doc.styles[nama].font.name = "Calibri"
    # sampul
    for _ in range(7):
        doc.add_paragraph()
    p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run("SIMONKEB (KEB)"); r.bold = True; r.font.size = Pt(30); r.font.color.rgb = RGBColor(0x1F, 0x3A, 0x6E)
    p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run("Paket Dokumentasi Arsitektur, Spesifikasi, dan Operasi"); r.font.size = Pt(16)
    p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run("Aplikasi monitoring penyusunan kebutuhan ASN - Dit. JF Manajemen ASN\nLaravel 12 / PHP 8.3 / Inertia + Vue 3\nBranch integrasi - versi aplikasi v1.16.0 - paket dokumentasi 0.1.0\n6 Desember 2026").font.size = Pt(11)
    doc.add_paragraph()
    p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("Penanda: [FAKTA] dari repo, [ASUMSI] perlu dikonfirmasi, [PERLU DILENGKAPI TIM] tidak ada di repo.\nTidak memuat token, kredensial, IP internal, NIP, atau nama asli."); r.italic = True; r.font.size = Pt(9)
    doc.add_page_break()
    # daftar isi
    doc.add_heading("Daftar Isi", level=1)
    for n, (_, judul) in enumerate(BAB, 1):
        q = doc.add_paragraph(f"Bab {n}. {judul}"); q.paragraph_format.space_after = Pt(1)
    q = doc.add_paragraph(); q.paragraph_format.space_before = Pt(8)
    rr = q.add_run("Daftar isi rinci (nomor halaman) dibuat otomatis oleh Word; bila kosong, klik kanan > Perbarui bidang."); rr.italic = True; rr.font.size = Pt(8.5)
    p = doc.add_paragraph(); medan(p, ' TOC \\o "1-3" \\h \\z \\u ')
    doc.add_page_break()
    # bab
    for n, (berkas, judul) in enumerate(BAB, 1):
        doc.add_heading(f"Bab {n}. {judul}", level=1)
        if berkas == "ADR":
            adr = sorted(f for f in os.listdir(os.path.join(DIR, "ADR")) if f.endswith(".md"))
            for k, f in enumerate(adr, 1):
                teks = open(os.path.join(DIR, "ADR", f), encoding="utf-8").read()
                first = bersih(re.match(r"#\s+(.*)", teks).group(1))
                doc.add_heading(f"{n}.{k} {first}", level=2)
                render(doc, teks, f"{n}.{k}", offset=0, judul_h1="x", dasar=2)
        elif berkas == ".clauderules":
            doc.add_paragraph("Isi berkas `docs/dokumentasi/.clauderules` (tanpa perubahan), dimuat apa adanya agar dapat disalin ke repo.")
            kode(doc, open(os.path.join(DIR, berkas), encoding="utf-8").read().split("\n"))
        else:
            render(doc, open(os.path.join(DIR, berkas), encoding="utf-8").read(), n)
        if n != len(BAB):
            doc.add_page_break()
    # nomor halaman
    f = sec.footer.paragraphs[0]; f.alignment = WD_ALIGN_PARAGRAPH.CENTER
    f.add_run("SIMONKEB - Paket Dokumentasi - halaman ").font.size = Pt(8)
    r = f.add_run(); 
    for tipe in ("begin", None, "end"):
        if tipe:
            e = OxmlElement("w:fldChar"); e.set(qn("w:fldCharType"), tipe); r._r.append(e)
        else:
            e = OxmlElement("w:instrText"); e.set(qn("xml:space"), "preserve"); e.text = " PAGE "; r._r.append(e)
    # perbarui bidang (daftar isi) saat dibuka
    ud = OxmlElement("w:updateFields"); ud.set(qn("w:val"), "true"); doc.settings.element.append(ud)
    doc.core_properties.title = "SIMONKEB - Paket Dokumentasi"; doc.core_properties.author = "Tim KEB"
    doc.save(KELUAR)
    print("DOCX:", KELUAR, round(os.path.getsize(KELUAR) / 1024), "KB")


if __name__ == "__main__":
    main()
