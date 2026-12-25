/**
 * Membuat gambar tutorial (public/img/panduan/tutorial-*.png dan alur.png untuk docs/panduan/00-tutorial.md), lengkap dengan nomor merah.
 *
 * PERHATIAN: menjalankan contoh tutorial dari awal sampai penetapan. Jalankan hanya pada data demo yang baru di-seed (APP_ENV=local):
 *   php artisan migrate:fresh --seed && php artisan serve
 *   APP_URL=http://127.0.0.1:8000 node scripts/tutorial-gambar.mjs
 * Existing tiruan diisi lewat scripts/uji-existing.php, jadi .env atau DB_* harus sama dengan server aplikasinya.
 */
import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const base = process.env.APP_URL || 'http://127.0.0.1:8000';
const out = fileURLToPath(new URL('../public/img/panduan/', import.meta.url));
const existing = (tahap) => execFileSync('php', [fileURLToPath(new URL('./uji-existing.php', import.meta.url)), tahap]);
const AKUN = ['admin', 'bkn', 'kemenpan', 'kl-adm'];
const TAHUN = new Date().getFullYear();

const browser = await chromium.launch(process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {});
const LAYAR = { viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1.25, locale: 'id-ID' };

// ---------------------------------------------------------------- alat bantu

/** Beri kotak dan nomor merah pada elemen: [[selector | locator, nomor], ...]. */
async function tandai(page, daftar = []) {
    for (const [target, nomor] of daftar) {
        const el = (typeof target === 'string' ? page.locator(target) : target).first();
        await el.waitFor({ state: 'visible', timeout: 5000 });
        await el.evaluate((e, n) => {
            const r = e.getBoundingClientRect();
            const kotak = document.createElement('div');
            kotak.className = 'tanda-panduan';
            kotak.style.cssText = `position:absolute;left:${r.left + scrollX - 4}px;top:${r.top + scrollY - 4}px;width:${r.width + 8}px;height:${r.height + 8}px;border:2.5px solid #d92020;border-radius:7px;z-index:99998;pointer-events:none`;
            const angka = document.createElement('div');
            angka.textContent = n;
            // jangan sampai nomor terpotong tepi layar
            angka.style.cssText = `position:absolute;left:${Math.max(-12, 6 - r.left)}px;top:${Math.max(-13, 8 - r.top)}px;width:24px;height:24px;border-radius:50%;background:#d92020;color:#fff;font:700 13px/24px sans-serif;text-align:center;box-shadow:0 0 0 2px #fff`;
            kotak.append(angka);
            document.body.append(kotak);
        }, nomor);
    }
}

async function tenang(page) {
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(150);
}

/** Tangkap layar. opsi: tandai, tinggi & lebar (px layar), isi (hanya area isi, tanpa menu kiri). */
async function tangkap(page, nama, { tandai: t, tinggi = 800, lebar = 1280, isi = true } = {}) {
    await page.setViewportSize({ width: lebar, height: tinggi });
    await page.evaluate(() => scrollTo(0, 0));
    await page.waitForTimeout(350);
    await page.evaluate(() => document.querySelectorAll('.table-responsive').forEach((e) => { e.scrollLeft = 0; }));
    await tandai(page, t);
    const kiri = isi ? await page.locator('.app-main').evaluate((e) => e.getBoundingClientRect().left).catch(() => 0) : 0;
    await page.screenshot({ path: `${out}${nama}.png`, clip: { x: kiri, y: 0, width: lebar - kiri, height: tinggi } });
    await page.evaluate(() => document.querySelectorAll('.tanda-panduan').forEach((e) => e.remove()));
    console.log(`✓ ${nama}.png`);
}

/** Isian pertama setelah label dengan teks tersebut. */
const isian = (page, label) => page.locator(`xpath=//label[contains(normalize-space(.),"${label}")]/following::*[self::input or self::select or self::textarea][1]`).first();
const tombol = (page, teks) => page.locator('.app-content').locator('button, a.btn').filter({ hasText: teks });
const pilih = async (el, teks) => {
    await el.locator('option', { hasText: teks }).first().waitFor({ state: 'attached' });
    const nilai = await el.locator('option', { hasText: teks }).first().getAttribute('value');
    await el.selectOption(nilai);
};
const simpan = async (page) => { await tombol(page, 'Simpan').first().click(); await tenang(page); };
/** Tutup pesan sukses agar tidak menutupi gambar. */
const bersih = async (page) => {
    await page.evaluate(() => {
        document.querySelectorAll('.swal2-container:has(.swal2-toast)').forEach((e) => e.remove());
        for (const e of [document.body, document.documentElement]) e.classList.remove('swal2-toast-shown', 'swal2-shown');
    });
    if (await page.locator('.swal2-container').count()) await page.keyboard.press('Escape');
    await page.locator('.swal2-container').waitFor({ state: 'detached', timeout: 8000 }).catch(() => {});
};

async function setuju(page, catatan) {
    if (catatan) await page.fill('.swal2-textarea', catatan);
    await page.click('.swal2-confirm');
    await tenang(page);
    await bersih(page);
}

async function halamanBaru(akun) {
    const ctx = await browser.newContext({ ...LAYAR, storageState: akun ? sesi[akun] : undefined });
    return ctx.newPage();
}

const sesi = {};
await Promise.all(AKUN.map(async (akun) => {
    const ctx = await browser.newContext(LAYAR);
    const page = await ctx.newPage();
    await page.goto(`${base}/login`);
    await page.fill('input[type=email]', `${akun}@simonkeb.test`);
    await page.fill('input[type=password]', 'password');
    await Promise.all([page.waitForURL('**/dashboard'), page.click('form button')]);
    // buka catatan perubahan agar pemberitahuan versi baru tidak ikut tertangkap
    await page.goto(`${base}/panduan/perubahan`);
    sesi[akun] = await ctx.storageState();
    await ctx.close();
}));

// ---------------------------------------------------------------- diagram alur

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
    ['1. Data dasar', ['Unit kerja & padanan SIASN'], 'Operator instansi', '#eaf2fd'],
    ['2. ABK final', ['Uraian tugas × norma waktu'], 'Operator instansi', '#eaf2fd'],
    ['3. Usulan', ['Tarik dari ABK, ajukan'], 'Operator instansi', '#eaf2fd'],
    ['4. Pertimbangan teknis', ['Isi rekomendasi per jabatan'], 'Verifikator BKN', '#fff4e0'],
    ['5. Penetapan', ['Isi jumlah & nomor SK'], 'Validator KemenPANRB', '#e8f7ec'],
    ['6. Pengisian formasi', ['Catat hasil seleksi'], 'Operator instansi', '#eaf2fd'],
];
const diagramAlur = bungkus(330, TAHAP.map(([j, k, p, warna], i) => {
    const kolom = i % 3;
    const x = 20 + kolom * 320;
    const y = i < 3 ? 30 : 200;
    return kotak(x, y, 270, 92, j, k, warna) + `<text class="p" x="${x + 14}" y="${y + 76}">${p}</text>`
        + (kolom < 2 ? garis(`M${x + 270} ${y + 46}H${x + 318}`) : '');
}).join('')
    + garis('M795 122V161H155V198')
    + garis('M70 200V170H20V148H700V124', true)
    + '<text class="k" x="36" y="143" style="fill:#b45309">dikembalikan untuk perbaikan (oleh BKN atau KemenPANRB)</text>');
{
    const page = await halamanBaru();
    await page.setContent(diagramAlur);
    await page.locator('#d').screenshot({ path: `${out}alur.png` });
    await page.context().close();
}

// ---------------------------------------------------------------- persiapan administrator: ID SIASN instansi dan jabatan

existing('referensi');
const adm = await halamanBaru('admin');
const buka = async (page, path) => { await page.goto(base + path); await tenang(page); };
const pilihId = async (nama) => {
    const kotak = adm.locator('.app-content .input-group:has(input[readonly])').locator('xpath=..');
    await kotak.locator('button', { hasText: 'Pilih' }).click();
    await kotak.locator('input:not([readonly])').fill(nama);
    await kotak.locator('.list-group-item', { hasText: nama }).first().click();
};
await buka(adm, '/instansi/4/edit');
await pilihId('Kementerian Administrasi Contoh');
await simpan(adm);
await buka(adm, '/jabatan?q=JF-PRAKOM-1');
await adm.locator('.app-content tbody a[href$="/edit"]').first().click();
await adm.waitForURL('**/edit');
await tenang(adm);
await pilihId('Pranata Komputer Ahli Pertama');
await simpan(adm);

// ---------------------------------------------------------------- contoh tutorial, dari awal sampai penetapan

const op = await halamanBaru('kl-adm');

// 1. unit kerja
await buka(op, '/unit-kerja/create');
await isian(op, 'Instansi').selectOption('4').catch(() => {});
await tenang(op);
await isian(op, 'Kode').fill('UK-050');
await isian(op, 'Nama unit kerja').fill('Pusat Data dan Informasi');
await isian(op, 'Nama jabatan pimpinan').fill('Kepala Pusat Data dan Informasi');
await isian(op, 'Eselon').selectOption('II');
await tangkap(op, 'tutorial-01-unit', { tinggi: 760, tandai: [[isian(op, 'Unit induk'), 1], [isian(op, 'Kode'), 2], [isian(op, 'Nama unit kerja'), 3], [tombol(op, 'Simpan'), 4]] });
await simpan(op);

// 2. padanan unit SIASN
existing('tutorial');
await buka(op, '/padanan-unit');
await op.locator('.app-content tbody a', { hasText: 'pakai usulan' }).first().click();
await tangkap(op, 'tutorial-02-padanan', { tinggi: 420, tandai: [['.app-content tbody td:first-child', 1], ['.app-content tbody select', 2], [tombol(op, 'Simpan'), 3]] });
await simpan(op);
await bersih(op);

// 3. ABK
await buka(op, '/anjab/create');
await isian(op, 'Instansi').selectOption('4').catch(() => {});
await tenang(op);
await pilih(isian(op, 'Unit kerja'), 'Pusat Data dan Informasi');
await pilih(isian(op, 'Jabatan'), 'Pranata Komputer Ahli Pertama');
await isian(op, 'Tahun ABK').fill(String(TAHUN));
const URAIAN = [
    ['Mengembangkan aplikasi', 'Modul aplikasi', 12, 'tahun', 6000],
    ['Memelihara server', 'Laporan', 20, 'bulan', 300],
    ['Menangani gangguan', 'Tiket selesai', 4, 'hari', 90],
    ['Mencadangkan data', 'Berita acara', 1, 'minggu', 300],
];
const tabel = op.locator('.app-content tbody').first();
while (await tabel.locator('tr').count() < URAIAN.length) await op.locator('.app-content button', { hasText: 'Baris' }).click();
for (const [i, [tugas, hasil, volume, periode, norma]] of URAIAN.entries()) {
    const baris = tabel.locator('tr').nth(i);
    await baris.locator('textarea').fill(tugas);
    await baris.locator('input').nth(0).fill(hasil);
    await baris.locator('input').nth(1).fill(String(volume));
    await baris.locator('select').selectOption(periode);
    await baris.locator('input').nth(2).fill(String(norma));
}
await tangkap(op, 'tutorial-03-abk', { lebar: 1500, tinggi: 720, tandai: [[isian(op, 'Tahun ABK'), 1], [op.locator('.app-content button', { hasText: 'Baris' }), 2], [tabel, 3], [op.locator('.app-content tfoot').first(), 4]] });
await simpan(op);
await bersih(op);
if (!/\/anjab\/\d+$/.test(new URL(op.url()).pathname)) {
    await buka(op, '/anjab?q=Pranata Komputer Ahli Pertama&status=draft');
    await op.locator('.app-content tbody tr', { hasText: 'Pusat Data' }).locator('a').first().click();
    await tenang(op);
}
await tombol(op, 'Finalkan').click();
await tenang(op);
await bersih(op);
await tangkap(op, 'tutorial-04-abk-final', { tinggi: 720, tandai: [[tombol(op, 'Kembalikan ke draft'), 1], [tombol(op, 'Salin ke tahun'), 2], [tombol(op, 'PDF'), 3]] });

// 4. usulan
await buka(op, '/usulan/create');
await isian(op, 'Instansi').selectOption('4').catch(() => {});
await isian(op, 'Tahun anggaran').fill(String(TAHUN + 1));
await isian(op, 'Periode perencanaan').fill(`${TAHUN}-${TAHUN + 4}`);
await isian(op, 'Perihal').fill('Usulan Kebutuhan Pranata Komputer Pusat Data dan Informasi');
await tangkap(op, 'tutorial-05-usulan', { tinggi: 700, tandai: [[isian(op, 'Tahun anggaran'), 1], [isian(op, 'Jenis ASN'), 2], [isian(op, 'Perihal'), 3], [isian(op, 'Surat pengantar'), 4], [tombol(op, 'Simpan'), 5]] });
await simpan(op);
await bersih(op);
await op.waitForURL(/\/usulan\/\d+$/);
const usulan = new URL(op.url()).pathname;
await tombol(op, 'Tarik dari ABK').click();
await op.waitForTimeout(500);
await setuju(op);
// contoh sengaja kecil: sisakan hanya jabatan yang dibahas
const rincian = op.locator('.app-content table').first().locator('tbody tr');
await op.reload();
await tenang(op);
await op.evaluate(async (alamat) => {
    const { details } = JSON.parse(document.getElementById('app').dataset.page).props.data;
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]);
    for (const d of details.filter((x) => x.unit_kerja.nama !== 'Pusat Data dan Informasi')) {
        await fetch(`${alamat}/details/${d.id}`, { method: 'DELETE', redirect: 'manual', headers: { 'X-XSRF-TOKEN': token } });
    }
}, usulan);
await op.reload();
await tenang(op);
await bersih(op);
await tangkap(op, 'tutorial-06-rincian', { lebar: 1840, tinggi: 640, tandai: [[tombol(op, 'Tarik dari ABK'), 1], [rincian.first().locator('input[type=number]').first(), 2], [tombol(op, 'Simpan rincian'), 3], [op.locator('.app-content form').last(), 4], [tombol(op, 'Ajukan Usulan'), 5]] });
await tombol(op, 'Ajukan Usulan').click();
await op.waitForTimeout(500);
await tangkap(op, 'tutorial-07-ajukan', { tinggi: 640 });
await setuju(op);

// 5. BKN: kembalikan sekali (contoh catatan), diperbaiki, lalu beri pertimbangan teknis
const bkn = await halamanBaru('bkn');
await buka(bkn, '/usulan?inbox=1');
await tangkap(bkn, 'tutorial-08-perlu-tindakan', { isi: false, lebar: 1560, tinggi: 640, tandai: [['.app-sidebar a[href="/usulan"]', 1], ['.app-content .nav-tabs li:nth-child(2)', 2], ['.app-content tbody a', 3]] });
await buka(bkn, usulan);
await tombol(bkn, 'Mulai Verifikasi').click();
await bkn.waitForTimeout(400);
await setuju(bkn);
await tombol(bkn, 'Kembalikan').click();
await bkn.waitForTimeout(400);
await bkn.fill('.swal2-textarea', 'Lengkapi kualifikasi pendidikan pada rincian jabatan.');
await setuju(bkn);
await buka(op, usulan);
await tangkap(op, 'tutorial-10-dikembalikan', { lebar: 1840, tinggi: 640, tandai: [['.app-content .alert-warning', 1], [tombol(op, 'Ajukan Usulan'), 2]] });
await rincian.first().locator('input[placeholder=Kualifikasi]').fill('S-1 Teknik Informatika / Sistem Informasi');
await tombol(op, 'Simpan rincian').click();
await tenang(op);
await bersih(op);
await tombol(op, 'Ajukan Usulan').click();
await op.waitForTimeout(400);
await setuju(op, 'Kualifikasi pendidikan sudah dilengkapi.');
await buka(bkn, usulan);
await tombol(bkn, 'Mulai Verifikasi').click();
await bkn.waitForTimeout(400);
await setuju(bkn);
await tangkap(bkn, 'tutorial-09-bkn', { lebar: 1840, tinggi: 640, tandai: [['.app-content tbody input[type=number]', 1], [tombol(bkn, 'Beri Pertimbangan Teknis'), 2], [tombol(bkn, 'Kembalikan'), 3], [tombol(bkn, 'Tolak'), 4]] });
await tombol(bkn, 'Beri Pertimbangan Teknis').click();
await bkn.waitForTimeout(400);
await setuju(bkn, 'Sesuai hasil ABK.');

// 6. KemenPANRB: validasi & penetapan
const kem = await halamanBaru('kemenpan');
await buka(kem, usulan);
await tombol(kem, 'Mulai Validasi').click();
await kem.waitForTimeout(400);
await setuju(kem);
await isian(kem, 'Nomor SK').fill(`B/200/M.SM.01.00/${TAHUN}`);
await isian(kem, 'Tanggal SK').fill(`${TAHUN}-12-15`);
await tangkap(kem, 'tutorial-11-tetapkan', { lebar: 2040, tinggi: 760, tandai: [['.app-content tbody input[type=number]', 1], [isian(kem, 'Nomor SK'), 2], [isian(kem, 'Tanggal SK'), 3], [isian(kem, 'Berkas SK'), 4], [tombol(kem, 'Tetapkan Kebutuhan'), 5]] });
await tombol(kem, 'Tetapkan Kebutuhan').click();
await kem.waitForTimeout(400);
await setuju(kem);

// 7. hasil bagi operator: penetapan, pengisian formasi, monitoring
await buka(op, usulan);
await tangkap(op, 'tutorial-12-ditetapkan', { lebar: 1840, tinggi: 900 });
await buka(op, '/formasi');
await op.locator('.app-content tbody tr', { hasText: 'Pusat Data' }).locator('input').fill('1');
await tangkap(op, 'tutorial-13-formasi', { lebar: 1500, tinggi: 480, tandai: [['.app-content form select', 1], ['.app-content tbody input', 2], [tombol(op, 'Simpan perubahan'), 3]] });
await tombol(op, 'Simpan perubahan').click();
await tenang(op);
await bersih(op);
existing('tutorial-akhir');
await buka(op, '/monitoring/instansi/4');
await op.getByRole('link', { name: 'Pusat Data dan Informasi' }).first().click();
await tenang(op);
await tangkap(op, 'tutorial-14-monitoring', { lebar: 1560, tinggi: 520 });

await browser.close();
