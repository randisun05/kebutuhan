/**
 * Membuat ulang seluruh gambar panduan pengguna (public/img/panduan/*.png), lengkap dengan penanda nomor.
 *
 * PERHATIAN: skrip ini mengubah data (menjalankan contoh tutorial dari awal sampai penetapan).
 * Jalankan hanya pada data demo yang baru di-seed, jangan pada data sungguhan.
 *
 * Prasyarat (lihat docs/CARA-MEMPERBARUI-PANDUAN.md):
 *   php artisan migrate:fresh --seed && php artisan serve
 *   npm run bkn:tiruan        (server tiruan BKN untuk gambar integrasi; .env diarahkan ke sana)
 * Pemakaian: npm run panduan:gambar
 *            APP_URL=http://host:port npm run panduan:gambar
 *            PW_CHROMIUM=/path/chromium npm run panduan:gambar
 */
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { diagramAlur, diagramIntegrasi } from './panduan-diagram.mjs';

const base = process.env.APP_URL || 'http://127.0.0.1:8000';
const out = new URL('../public/img/panduan/', import.meta.url).pathname;
mkdirSync(out, { recursive: true });

const AKUN = ['admin', 'bkn', 'kemenpan', 'kl-adm', 'kab-sjt'];
const TAHUN = new Date().getFullYear();

const browser = await chromium.launch(process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {});
// skala 1.5: tetap tajam, tetapi PDF gabungan tidak melewati memory_limit bawaan PHP (128 MB)
const LAYAR = { viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1.5, locale: 'id-ID' };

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
    await page.waitForTimeout(700); // animasi grafik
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

// ---------------------------------------------------------------- login & sesi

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

// ---------------------------------------------------------------- gambar tetap (tidak mengubah data)

const klikTeks = (teks) => (p) => tombol(p, teks).first().click();

// nama berkas -> [halaman, akun, opsi]; opsi.sebelum dijalankan sebelum menangkap
const GAMBAR = {
    'instansi-form': ['/instansi/4/edit', 'admin', { tinggi: 600, tandai: (p) => [[isian(p, 'Kode'), 1], [isian(p, 'Nama instansi'), 2], [isian(p, 'ID Instansi SIASN'), 3]] }],
    'jabatan-form': ['/jabatan/11/edit', 'admin', { tinggi: 640, tandai: (p) => [[isian(p, 'Kode'), 1], [isian(p, 'Batas usia pensiun'), 2], [isian(p, 'ID jabatan SIASN'), 3], [isian(p, 'Estimasi belanja'), 4]] }],
    'pengguna-form': ['/users/create', 'admin', { tinggi: 560, tandai: (p) => [[isian(p, 'NIP'), 1], [isian(p, 'Peran'), 2], [isian(p, 'Instansi'), 3]] }],
    'unit-kerja': ['/unit-kerja?instansi_id=1', 'admin', { tandai: (p) => [[tombol(p, 'Tambah Unit'), 2], [tombol(p, 'Impor Excel'), 3], [tombol(p, 'Peta Jabatan'), 4], [p.locator('.app-content select'), 1], [p.locator('button[title=Nonaktifkan]'), 5]] }],
    'unit-impor': ['/unit-kerja?instansi_id=1', 'admin', { tinggi: 460, sebelum: klikTeks('Impor Excel'), tandai: (p) => [[tombol(p, 'Template'), 1], [p.locator('.app-content input[type=file]'), 2], [tombol(p, 'Impor ke'), 3]] }],
    'peta-jabatan': ['/peta-jabatan?instansi_id=1', 'admin', {}],
    pegawai: ['/pegawai?instansi_id=1', 'admin', { tinggi: 640, tandai: (p) => [[tombol(p, 'Tambah'), 1], [tombol(p, 'Impor Excel'), 2], [p.locator('.app-content form'), 3]] }],
    'pegawai-impor': ['/pegawai/import', 'admin', { tinggi: 460, tandai: (p) => [[isian(p, 'Instansi'), 1], [tombol(p, 'Unduh template'), 2], [isian(p, 'Berkas'), 3], [tombol(p, 'Impor'), 4]] }],
    'abk-daftar': ['/anjab?instansi_id=1', 'admin', { lebar: 1660, tandai: (p) => [[tombol(p, 'Tambah ABK'), 1], [tombol(p, 'Impor'), 2], [tombol(p, 'Salin Tahun'), 3], [tombol(p, 'Export'), 4], [p.locator('button[title="Kembalikan ke draft"]'), 5]] }],
    'abk-salin': ['/anjab?instansi_id=1', 'admin', { tinggi: 480, sebelum: klikTeks('Salin Tahun'), tandai: (p) => [[isian(p, 'Dari tahun'), 1], [isian(p, 'Ke tahun'), 2], [tombol(p, 'Salin semua'), 3]] }],
    efektivitas: ['/anjab-rekap-unit?instansi_id=1', 'admin', { tinggi: 640 }],
    proyeksi: ['/proyeksi?instansi_id=1', 'admin', {}],
    redistribusi: ['/redistribusi?instansi_id=1', 'admin', { lebar: 1500 }],
    penetapan: ['/penetapan/1', 'kab-sjt', { tinggi: 640 }],
    monitoring: ['/monitoring', 'admin', { tinggi: 1000, lebar: 1560 }],
    'monitoring-instansi': ['/monitoring/instansi/1', 'admin', { tinggi: 1200, lebar: 1560 }],
    'monitoring-unit': ['/monitoring/unit/6', 'admin', { tinggi: 760, lebar: 1560 }],
    analitik: ['/analitik', 'admin', { tinggi: 1100 }],
    histori: ['/histori?instansi_id=1&level=unit&bulan=6', 'admin', { tinggi: 1000, lebar: 1500 }],
    peringatan: ['/peringatan', 'admin', { tandai: (p) => [[p.locator('.app-content .col-6, .app-content .col-md-3').first(), 1], [p.getByText('Jenis peringatan', { exact: true }), 2], [p.locator('.app-content li').getByText('Buka').first(), 3], [p.locator('.app-content li').getByText('Tindak lanjut').first(), 4]] }],
    laporan: ['/laporan?jenis=rekap_instansi', 'admin', { tinggi: 640, lebar: 1560, tandai: (p) => [[p.locator('.app-content .list-group').first(), 1], [p.locator('.app-content form').first(), 2], [tombol(p, 'Excel'), 3], [tombol(p, 'PDF'), 4]] }],
    akun: ['/akun', 'kab-sjt', { tinggi: 460, tandai: (p) => [[tombol(p, 'Aktifkan 2FA'), 1], [tombol(p, 'Simpan password'), 2]] }],
};

const antrean = Object.entries(GAMBAR);
await Promise.all(Array.from({ length: 4 }, async () => {
    for (let item; (item = antrean.shift());) {
        const [nama, [path, akun, o]] = item;
        const page = await halamanBaru(akun);
        await page.setViewportSize({ width: o.lebar || 1280, height: o.tinggi || 800 });
        await page.goto(base + path);
        await tenang(page);
        if (o.sebelum) { await o.sebelum(page); await page.waitForTimeout(400); }
        await tangkap(page, nama, { ...o, tandai: o.tandai?.(page) });
        await page.context().close();
    }
}));

// ---------------------------------------------------------------- layar umum & diagram

{
    const page = await halamanBaru();
    await page.goto(`${base}/login`);
    await tenang(page);
    const sso = page.locator('a[href="/auth/siasn/redirect"]');
    await tangkap(page, 'login', { isi: false, tinggi: 640, tandai: [['form button.btn-primary, form button', 1], ['a[href="/forgot-password"]', 2], ...(await sso.count() ? [[sso, 3]] : [])] });
    for (const [nama, html] of [['alur', diagramAlur], ['integrasi', diagramIntegrasi]]) {
        await page.setContent(html);
        await page.locator('#d').screenshot({ path: `${out}${nama}.png` });
        console.log(`✓ ${nama}.png`);
    }
    await page.context().close();
}
{
    const page = await halamanBaru('admin');
    await page.goto(`${base}/dashboard`);
    await tenang(page);
    await tangkap(page, 'dashboard', { isi: false, tandai: [['.app-sidebar nav .nav-link', 1], ['a[title="Panduan untuk halaman ini"]', 2], ['button[title=Notifikasi]', 3], [page.locator('.app-navbar .dropdown-toggle'), 4]] });
    await page.context().close();
}

// ---------------------------------------------------------------- contoh tutorial, dari awal sampai penetapan

const op = await halamanBaru('kl-adm');
const buka = async (page, path) => { await page.goto(base + path); await tenang(page); };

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

// 2. pegawai
await buka(op, '/pegawai/create');
await isian(op, 'Instansi').selectOption('4').catch(() => {});
await tenang(op);
await pilih(isian(op, 'Unit kerja'), 'Pusat Data dan Informasi');
await pilih(isian(op, 'Jabatan'), 'Pranata Komputer Ahli Pertama');
await isian(op, 'NIP').fill('199405102020121005');
await isian(op, 'Nama lengkap').fill('Contoh Pranata Komputer');
await isian(op, 'Golongan').fill('III/b');
await isian(op, 'Pendidikan').fill('S-1');
await isian(op, 'Tanggal lahir').fill('1994-05-10');
await isian(op, 'TMT jabatan').fill('2021-01-01');
await tangkap(op, 'tutorial-02-pegawai', { tinggi: 660, tandai: [[isian(op, 'Unit kerja'), 1], [isian(op, 'Jabatan'), 2], [isian(op, 'NIP'), 3], [isian(op, 'Tanggal lahir'), 4], [op.locator('#aktif'), 5]] });
await simpan(op);
await bersih(op);

// riwayat pegawai: ubah lalu mutasikan
await buka(op, '/pegawai?q=199405102020121005');
await op.locator('.app-content tbody a.btn').first().click();
await tenang(op);
await isian(op, 'Golongan').fill('III/c');
await isian(op, 'Keterangan perubahan').fill('Contoh: SK Mutasi No. 821/123/2026');
await tangkap(op, 'pegawai-riwayat', { tinggi: 860, tandai: [[isian(op, 'Keterangan perubahan'), 1], [op.getByText('Riwayat jabatan & mutasi'), 2]] });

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
await tangkap(op, 'abk-form', { lebar: 1500, tinggi: 720, tandai: [[isian(op, 'Tahun ABK'), 1], [op.locator('.app-content button', { hasText: 'Baris' }), 2], [tabel, 3], [op.locator('.app-content tfoot').first(), 4]] });
await op.getByText('2. Informasi Jabatan').click();
await isian(op, 'Ikhtisar jabatan').fill('Mengembangkan, memelihara, dan mengamankan aplikasi serta infrastruktur data instansi.');
await isian(op, 'pendidikan formal').fill('S-1 Teknik Informatika\nS-1 Sistem Informasi');
await tangkap(op, 'abk-info', { tinggi: 760, tandai: [[isian(op, 'Ikhtisar jabatan'), 1], [isian(op, 'pendidikan formal'), 2]] });
await op.getByText('3. Waktu Kerja & Proyeksi').click();
await isian(op, 'Perkiraan pertumbuhan').fill('5');
await tangkap(op, 'abk-waktu', { tinggi: 760, tandai: [[isian(op, 'Waktu kerja efektif'), 1], [isian(op, 'Perkiraan pertumbuhan'), 2], [tombol(op, 'Simpan'), 3]] });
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
await tangkap(op, 'abk-detail', { tinggi: 720, tandai: [[tombol(op, 'Kembalikan ke draft'), 1], [tombol(op, 'Salin ke tahun'), 2], [tombol(op, 'PDF'), 3]] });

// 4. usulan
await buka(op, '/usulan/create');
await isian(op, 'Instansi').selectOption('4').catch(() => {});
await isian(op, 'Tahun anggaran').fill(String(TAHUN + 1));
await isian(op, 'Periode perencanaan').fill(`${TAHUN}-${TAHUN + 4}`);
await isian(op, 'Perihal').fill('Usulan Kebutuhan Pranata Komputer Pusat Data dan Informasi');
await tangkap(op, 'usulan-form', { tinggi: 700, tandai: [[isian(op, 'Tahun anggaran'), 1], [isian(op, 'Jenis ASN'), 2], [isian(op, 'Perihal'), 3], [isian(op, 'Surat pengantar'), 4], [tombol(op, 'Simpan'), 5]] });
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
await tangkap(op, 'usulan-rincian', { lebar: 1840, tinggi: 640, tandai: [[tombol(op, 'Tarik dari ABK'), 1], [rincian.first().locator('input[type=number]').first(), 2], [tombol(op, 'Simpan rincian'), 3], [op.locator('.app-content form').last(), 4], [tombol(op, 'Ajukan Usulan'), 5]] });
await tombol(op, 'Ajukan Usulan').click();
await op.waitForTimeout(500);
await tangkap(op, 'usulan-ajukan', { tinggi: 640 });
await setuju(op);

// 5. BKN: kembalikan sekali (contoh catatan), diperbaiki, lalu beri pertimbangan teknis
const bkn = await halamanBaru('bkn');
await buka(bkn, '/usulan?inbox=1');
await tangkap(bkn, 'usulan-inbox', { isi: false, lebar: 1560, tinggi: 640, tandai: [['.app-sidebar a[href="/usulan"]', 1], ['.app-content .nav-tabs li:nth-child(2)', 2], ['.app-content tbody a', 3]] });
await buka(bkn, usulan);
await tombol(bkn, 'Mulai Verifikasi').click();
await bkn.waitForTimeout(400);
await setuju(bkn);
await tombol(bkn, 'Kembalikan').click();
await bkn.waitForTimeout(400);
await bkn.fill('.swal2-textarea', 'Lengkapi kualifikasi pendidikan pada rincian jabatan.');
await tangkap(bkn, 'usulan-kembalikan', { tinggi: 640 });
await setuju(bkn);
await buka(op, usulan);
await tangkap(op, 'usulan-dikembalikan', { lebar: 1840, tinggi: 640, tandai: [['.app-content .alert-warning', 1], [tombol(op, 'Ajukan Usulan'), 2]] });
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
await tangkap(bkn, 'usulan-bkn', { lebar: 1840, tinggi: 640, tandai: [['.app-content tbody input[type=number]', 1], [tombol(bkn, 'Beri Pertimbangan Teknis'), 2], [tombol(bkn, 'Kembalikan'), 3], [tombol(bkn, 'Tolak'), 4]] });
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
await tangkap(kem, 'usulan-tetapkan', { lebar: 1840, tinggi: 760, tandai: [['.app-content tbody input[type=number]', 1], [isian(kem, 'Nomor SK'), 2], [isian(kem, 'Tanggal SK'), 3], [isian(kem, 'Berkas SK'), 4], [tombol(kem, 'Tetapkan Kebutuhan'), 5]] });
await tombol(kem, 'Tetapkan Kebutuhan').click();
await kem.waitForTimeout(400);
await setuju(kem);

// 7. hasil bagi operator: notifikasi, penetapan, pengisian formasi, monitoring
await buka(op, usulan);
await tangkap(op, 'usulan', { lebar: 1840, tinggi: 900 });
await op.click('button[title=Notifikasi]');
await op.waitForTimeout(400);
await tangkap(op, 'notifikasi', { tinggi: 440 });
await buka(op, '/formasi');
await op.locator('.app-content tbody tr', { hasText: 'Pusat Data' }).locator('input').fill('1');
await tangkap(op, 'formasi', { lebar: 1500, tinggi: 480, tandai: [['.app-content form select', 1], ['.app-content tbody input', 2], [tombol(op, 'Simpan perubahan'), 3]] });
await tombol(op, 'Simpan perubahan').click();
await tenang(op);
await bersih(op);
await buka(op, '/monitoring/instansi/4');
await op.getByRole('link', { name: 'Pusat Data dan Informasi' }).first().click();
await tenang(op);
await tangkap(op, 'tutorial-03-monitoring', { lebar: 1560, tinggi: 520 });

// 8. peringatan: catat tindak lanjut (dialog saja, tidak disimpan)
await buka(op, '/peringatan');
await op.locator('.app-content li').getByText('Tindak lanjut').first().click();
await op.waitForTimeout(400);
await op.fill('.swal2-textarea', `Sudah diusulkan formasi ${TAHUN + 1}`);
await tangkap(op, 'peringatan-tindak', { tinggi: 600 });

// ---------------------------------------------------------------- integrasi SIASN lewat server tiruan

const adm = await halamanBaru('admin');
await buka(adm, '/instansi/4/edit');
await isian(adm, 'ID Instansi SIASN').fill('INST-CONTOH-01');
await simpan(adm);
await bersih(adm);
await buka(adm, '/siasn?instansi_id=4');
if (await tombol(adm, 'Sinkronkan').isDisabled()) {
    console.warn('! Integrasi SIASN belum dikonfigurasi ke server tiruan; gambar siasn-* dilewati.');
} else {
    const jenis = adm.locator('.app-content form select').nth(1);
    await tombol(adm, 'Uji koneksi').click();
    await adm.locator('.swal2-title').waitFor();
    await adm.waitForTimeout(400);
    await tangkap(adm, 'siasn-uji', { tinggi: 560 });
    await bersih(adm);
    await jenis.selectOption('unor');
    await tombol(adm, 'Sinkronkan').click();
    await tenang(adm);
    await bersih(adm);
    await jenis.selectOption('pegawai');
    await adm.fill('.app-content textarea', '199001012015031001\n199203152018012002\n198807202012121003\n198511112010011004\n197001011995031009');
    await tangkap(adm, 'siasn', { tinggi: 700, tandai: [[tombol(adm, 'Uji koneksi'), 1], [adm.getByText('Pemetaan kode', { exact: true }), 2], [adm.locator('.app-content form select').first(), 3], [jenis, 4], [adm.locator('.app-content textarea'), 5], [tombol(adm, 'Sinkronkan'), 6]] });
    await tombol(adm, 'Sinkronkan').click();
    await tenang(adm);
    await bersih(adm);
    await buka(adm, '/siasn?instansi_id=4');
    await adm.locator('.app-content tbody button').first().click();
    await adm.waitForTimeout(300);
    await tangkap(adm, 'siasn-hasil', { tinggi: 760, tandai: [[adm.locator('.app-content tbody tr').first(), 1], [adm.locator('.app-content tbody tr').nth(1), 2]] });
}

await buka(adm, '/rekom-jf');
await tombol(adm, 'Impor Excel').click();
await tangkap(adm, 'rekom-jf-impor', { lebar: 1560, tinggi: 460, tandai: [[tombol(adm, 'Template'), 1], ['.app-content input[type=file]', 2], ['.app-content form .btn-success', 3]] });
await adm.locator('.app-content tbody tr', { hasText: 'Ditetapkan' }).first().locator('a[title=Ubah]').click();
await tenang(adm);
await tangkap(adm, 'rekom-jf-form', { tinggi: 1420, tandai: [[isian(adm, 'Nama instansi'), 1], [isian(adm, 'Status rekomendasi'), 2], [isian(adm, 'Nomor surat rekom'), 3], ['.app-content .table-responsive', 4], [isian(adm, 'Nomor surat MenPAN'), 5]] });
await buka(bkn, '/rekom-jf');
const barisJf = bkn.locator('.app-content tbody tr', { hasText: 'Ditetapkan' }).first().locator('button').first();
await barisJf.click();
await bkn.waitForTimeout(300);
await tangkap(bkn, 'rekom-jf', { lebar: 1700, tinggi: 900, tandai: [['.app-content form', 1], ['.app-content form a', 2], [barisJf, 3]] });

await buka(adm, '/audit');
await tangkap(adm, 'audit', { tinggi: 640 });

await browser.close();
