/** Diagram panduan (HTML/SVG) yang dijadikan PNG oleh panduan-gambar.mjs. Lebar 960 px. */

const gaya = `<style>
body{margin:0;background:#fff;font-family:"DejaVu Sans",Arial,sans-serif}
#d{width:960px;background:#fff}
text{font-family:"DejaVu Sans",Arial,sans-serif;fill:#1f2937}
.j{font-weight:700;font-size:14px}.k{font-size:11.5px;fill:#4b5563}.p{font-size:11.5px;fill:#0b3d91;font-weight:700}
</style>`;
const panah = `<defs><marker id="a" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="8" markerHeight="8" orient="auto-start-reverse"><path d="M0 0L10 5L0 10z" fill="#4b5563"/></marker></defs>`;
const garis = (d, putus) => `<path d="${d}" fill="none" stroke="#4b5563" stroke-width="1.8" marker-end="url(#a)"${putus ? ' stroke-dasharray="6 5"' : ''}/>`;
const kotak = (x, y, w, h, judul, baris, isi = '#fff', tepi = '#9ca3af') => `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="10" fill="${isi}" stroke="${tepi}" stroke-width="1.6"/>
<text class="j" x="${x + 14}" y="${y + 25}">${judul}</text>${baris.map((b, i) => `<text class="k" x="${x + 14}" y="${y + 46 + i * 17}">${b}</text>`).join('')}`;
const bungkus = (tinggi, isi) => `<!DOCTYPE html><meta charset="utf-8">${gaya}<div id="d"><svg width="960" height="${tinggi}" viewBox="0 0 960 ${tinggi}">${panah}${isi}</svg></div>`;

const TAHAP = [
    ['1. Data dasar', ['Unit kerja & pegawai'], 'Operator instansi', '#eaf2fd'],
    ['2. ABK final', ['Uraian tugas × norma waktu'], 'Operator instansi', '#eaf2fd'],
    ['3. Usulan', ['Tarik dari ABK, ajukan'], 'Operator instansi', '#eaf2fd'],
    ['4. Pertimbangan teknis', ['Isi rekomendasi per jabatan'], 'Verifikator BKN', '#fff4e0'],
    ['5. Penetapan', ['Isi jumlah & nomor SK'], 'Validator KemenPANRB', '#e8f7ec'],
    ['6. Pengisian formasi', ['Catat hasil seleksi'], 'Operator instansi', '#eaf2fd'],
];
export const diagramAlur = bungkus(330, TAHAP.map(([j, k, p, warna], i) => {
    const kolom = i % 3;
    const x = 20 + kolom * 320;
    const y = i < 3 ? 30 : 200;
    return kotak(x, y, 270, 92, j, k, warna) + `<text class="p" x="${x + 14}" y="${y + 76}">${p}</text>`
        + (kolom < 2 ? garis(`M${x + 270} ${y + 46}H${x + 318}`) : '');
}).join('')
    + garis('M795 122V161H155V198')
    + garis('M70 200V170H20V148H700V124', true)
    + '<text class="k" x="36" y="143" style="fill:#b45309">dikembalikan untuk perbaikan (oleh BKN atau KemenPANRB)</text>');

export const diagramIntegrasi = bungkus(550,
    kotak(365, 40, 230, 440, 'SIMONKEB', ['Data unit kerja & pegawai', 'ABK, usulan, penetapan', 'Monitoring & laporan'], '#eaf2fd', '#0b3d91')
    + kotak(20, 40, 235, 96, 'Web service SIASN (BKN)', ['Unor dan data utama PNS', 'Token APIM + token SSO'])
    + kotak(20, 160, 235, 96, 'SSO SIASN (BKN)', ['Login pengguna', 'Dicocokkan lewat NIP'])
    + kotak(20, 280, 235, 96, 'API JF Pembina (BKN)', ['Daftar & jabatan ASN JF', 'Dijalankan lewat perintah'])
    + kotak(20, 400, 235, 80, 'Database ujikom-pusbin', ['Hanya dibaca'])
    + kotak(705, 40, 235, 96, 'Excel masuk', ['Unit kerja, pegawai, ABK', 'Memakai template'])
    + kotak(705, 160, 235, 96, 'Excel & PDF keluar', ['Monitoring, ABK, laporan', 'Untuk aplikasi lain'])
    + kotak(705, 280, 235, 96, 'Server email (SMTP)', ['Reset password', 'Notifikasi (opsional)'])
    + garis('M255 88H363') + garis('M365 208H257') + garis('M255 328H363') + garis('M255 440H363')
    + garis('M705 88H597') + garis('M595 208H703') + garis('M595 328H703')
    + '<text class="k" x="20" y="520">Arah panah = arah data (pada SSO: arah pengalihan login). SIMONKEB tidak pernah menulis data ke SIASN.</text>'
    + '<text class="k" x="20" y="540">SIMONKEB belum menyediakan API untuk ditarik aplikasi lain; pertukaran ke luar memakai Excel/PDF.</text>');
