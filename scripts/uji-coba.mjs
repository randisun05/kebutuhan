/**
 * Menjalankan docs/pengujian/uji-coba/SKENARIO.md di peramban, langkah demi langkah, dengan berkas aslinya.
 * Setiap langkah diperiksa hasilnya; gambar disimpan ke docs/pengujian/uji-coba/gambar/ dan SKENARIO.pdf dibuat ulang.
 *
 * PERHATIAN: mengubah data. Jalankan hanya pada database uji yang baru di-seed:
 *   php artisan migrate:fresh --seed && php artisan serve
 *   APP_URL=http://127.0.0.1:8000 node scripts/uji-coba.mjs
 * Langkah "server" menjalankan scripts/uji-existing.php di sini, jadi .env atau DB_* harus sama dengan server aplikasinya.
 * PDF membutuhkan pandoc; bila tidak ada, PDF dilewati.
 */
import { chromium } from 'playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';

const base = process.env.APP_URL || 'http://127.0.0.1:8000';
const dir = fileURLToPath(new URL('../docs/pengujian/uji-coba/', import.meta.url));
const existing = (tahap) => execFileSync('php', [fileURLToPath(new URL('./uji-existing.php', import.meta.url)), tahap], { encoding: 'utf8' });
const berkas = (n) => `${dir}berkas/${n}`;
const NAMA = 'Pemerintah Kabupaten Uji Coba';
const browser = await chromium.launch(process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {});
const gagal = [];
const jejak = [];
const mulai = Date.now();

// ---------------------------------------------------------------- alat bantu
const sesi = {};
async function sebagai(akun, password = 'password') {
    if (!sesi[akun]) {
        const ctx = await browser.newContext({ viewport: { width: 1360, height: 800 }, deviceScaleFactor: 1.5, locale: 'id-ID', acceptDownloads: true });
        const p = await ctx.newPage();
        p.setDefaultTimeout(10000);
        p.berjalan = new Set();
        // pindah halaman penuh membatalkan permintaan lama tanpa selalu mengirim tanda selesai
        p.on('request', (r) => { if (r.isNavigationRequest()) p.berjalan.clear(); p.berjalan.add(r); });
        for (const e of ['requestfinished', 'requestfailed']) p.on(e, (r) => p.berjalan.delete(r));
        await p.goto(`${base}/login`);
        await p.fill('input[type=email]', `${akun}@simonkeb.test`);
        await p.fill('input[type=password]', password);
        await p.press('input[type=password]', 'Enter');
        await p.waitForURL('**/dashboard');
        await p.goto(`${base}/panduan/perubahan`); // agar pemberitahuan versi baru tidak ikut tertangkap
        sesi[akun] = p;
    }
    return sesi[akun];
}
/** Tunggu sampai tidak ada permintaan jaringan selama 150 ms (networkidle bawaan menunggu 500 ms). */
const tenang = async (p) => {
    await p.waitForLoadState('load');
    for (let i = 0, sepi = 0; sepi < 3 && i < 100; i++) { await p.waitForTimeout(50); sepi = p.berjalan.size ? 0 : sepi + 1; }
};
const buka = async (p, url) => { const r = await p.goto(base + url); await tenang(p); return r.status(); };
const tombol = (p, t) => p.locator('.app-content').locator('button:visible, a.btn:visible').filter({ hasText: t }).first();
const isian = (p, label) => p.locator(`xpath=//*[contains(@class,"app-content")]//label[starts-with(normalize-space(.),"${label}")]/following::*[self::input or self::select or self::textarea][1]`).first();
const pilih = async (el, teks) => {
    const o = el.locator('option', { hasText: teks }).first();
    await o.waitFor({ state: 'attached' });
    await el.selectOption(await o.getAttribute('value'));
};
/** Kirim aksi lalu kembalikan seluruh teks halaman beserta pesan yang tampil. */
async function kirim(p, aksi) {
    const tunggu = p.waitForResponse((r) => r.request().method() !== 'GET', { timeout: 15000 });
    await aksi();
    await tunggu;
    await tenang(p);
    const teks = (await p.locator('body').innerText()).replace(/\s+/g, ' ');
    return teks;
}
const bersih = async (p) => {
    // pesan sekilas (toast) menutup sendiri setelah beberapa detik; langsung dibuang agar uji tidak menunggu
    await p.evaluate(() => {
        document.querySelectorAll('.swal2-container:has(.swal2-toast)').forEach((e) => e.remove());
        for (const e of [document.body, document.documentElement]) e.classList.remove('swal2-toast-shown', 'swal2-shown');
    });
    if (await p.locator('.swal2-container').count()) await p.keyboard.press('Escape');
    await p.locator('.swal2-container').waitFor({ state: 'detached', timeout: 6000 }).catch(() => {});
};
/** Isi dialog konfirmasi lalu setujui. */
const setuju = (p, catatan) => async () => { if (catatan) await p.fill('.swal2-textarea', catatan); await p.click('.swal2-confirm'); };
async function aksi(p, nama, catatan) {
    await bersih(p);
    await tombol(p, nama).click();
    await p.locator('.swal2-confirm').waitFor();
    const t = await kirim(p, setuju(p, catatan));
    return t;
}
async function gambar(p, nama, tinggi = 800, lebar = 1360) {
    await bersih(p);
    await p.setViewportSize({ width: lebar, height: tinggi });
    await p.waitForTimeout(400);
    await p.evaluate(() => { scrollTo(0, 0); document.querySelectorAll('.table-responsive').forEach((e) => { e.scrollLeft = 0; }); });
    await p.screenshot({ path: `${dir}gambar/${nama}.png` });
}
function cek(no, teks, ...harus) {
    const kurang = harus.filter((h) => (h instanceof RegExp ? !h.test(teks) : !teks.includes(h)));
    jejak.push(no);
    console.log(`${kurang.length ? '✗' : '✓'} ${no} (${((Date.now() - mulai) / 1000).toFixed(0)} dtk)`);
    if (kurang.length) { gagal.push(no); console.log('   tidak ditemukan:', kurang.join(' | '), '\n   halaman:', teks.slice(0, 1500)); }
}
const isiHalaman = async (p) => (await p.locator('body').innerText()).replace(/\s+/g, ' ');
const impor = async (p, tekan, nama) => { await bersih(p); await p.locator('.app-content input[type=file]').first().setInputFiles(berkas(nama)); return kirim(p, () => p.locator('.app-content form .btn-success').first().click()); };

rmSync(`${dir}gambar`, { recursive: true, force: true });
mkdirSync(`${dir}gambar`, { recursive: true });

// ---------------------------------------------------------------- tahap 1
await Promise.all(['admin', 'bkn', 'kemenpan', 'kab-sjt', 'pimpinan'].map((a) => sebagai(a)));
const adm = await sebagai('admin');
cek('1.1', existing('referensi'), 'siap dipilih');
/** Pilih butir pada satu-satunya isian "Pilih" (PilihReferensi) di form. */
const pilihId = async (nama) => {
    const kotak = adm.locator('.app-content .input-group:has(input[readonly])').locator('xpath=..');
    await kotak.locator('button', { hasText: 'Pilih' }).click();
    await kotak.locator('input:not([readonly])').fill(nama);
    await kotak.locator('.list-group-item', { hasText: nama }).first().click();
};
const isiInstansi = async (nama) => {
    await buka(adm, '/instansi/create');
    await isian(adm, 'Kode').fill('UJI-KAB');
    await isian(adm, 'Nama instansi').fill(nama);
    await pilih(isian(adm, 'Jenis'), 'Pemerintah Kabupaten');
};
await isiInstansi(NAMA);
await pilihId(NAMA);
await kirim(adm, () => tombol(adm, 'Simpan').click());
await buka(adm, '/instansi?q=UJI-KAB');
cek('1.2', await isiHalaman(adm), NAMA);
await isiInstansi('Kembar');
cek('1.3', await kirim(adm, () => tombol(adm, 'Simpan').click()), /kode sudah/i);
await buka(adm, '/jabatan/create');
await isian(adm, 'Kode').fill('JF-STAT-1');
await isian(adm, 'Nama jabatan').fill('Statistisi Ahli Pertama');
await pilih(isian(adm, 'Jenis jabatan'), 'Fungsional');
await pilih(isian(adm, 'Kategori'), 'Keahlian');
await isian(adm, 'Jenjang').fill('Ahli Pertama');
await isian(adm, 'Kelas jabatan').fill('8');
await isian(adm, 'Batas usia pensiun').fill('58');
await pilihId('Statistisi Ahli Pertama');
await kirim(adm, () => tombol(adm, 'Simpan').click());
await buka(adm, '/jabatan?q=JF-STAT-1');
cek('1.4', await isiHalaman(adm), 'Statistisi Ahli Pertama');
const tautkan = async (kode, nama) => {
    await buka(adm, `/jabatan?q=${kode}`);
    await adm.locator('.app-content tbody tr').filter({ hasText: kode }).first().locator('a[href$="/edit"]').click();
    await adm.waitForURL('**/edit');
    await tenang(adm);
    await pilihId(nama);
    return kirim(adm, () => tombol(adm, 'Simpan').click());
};
let tertaut = '';
for (const [kode, nama] of [['JF-ASDM-1', 'Analis Sumber Daya Manusia Aparatur Ahli Pertama'], ['JF-ASDM-2', 'Analis Sumber Daya Manusia Aparatur Ahli Muda'], ['JF-PRAKOM-1', 'Pranata Komputer Ahli Pertama'], ['JF-PRAKOM-T', 'Pranata Komputer Terampil']]) {
    await tautkan(kode, nama);
    if (!adm.url().endsWith('/edit')) tertaut += `${kode} `; // isian yang ditolak tetap di halaman ubah
    await bersih(adm);
}
cek('1.5', tertaut, 'JF-ASDM-1 JF-ASDM-2 JF-PRAKOM-1 JF-PRAKOM-T');
cek('1.6', await tautkan('JF-AK-1', 'Statistisi Ahli Pertama'), 'sudah dipakai jabatan lain: Statistisi Ahli Pertama');
await buka(adm, '/users/create');
await isian(adm, 'Nama').fill('Operator Uji Coba');
await isian(adm, 'Email').fill('operator-uji@simonkeb.test');
await isian(adm, 'Password').fill('UjiCoba2027');
await pilih(isian(adm, 'Peran'), 'Operator Instansi');
await pilih(isian(adm, 'Instansi'), NAMA);
await gambar(adm, '02-pengguna', 620);
await kirim(adm, () => tombol(adm, 'Simpan').click());
await buka(adm, '/users?q=operator-uji');
cek('1.7', await isiHalaman(adm), 'Operator Uji Coba', NAMA);
const op = await sebagai('operator-uji', 'UjiCoba2027');
await buka(op, '/dashboard');
const menu = await op.locator('.app-sidebar').innerText();
cek('1.8', `${await isiHalaman(op)} ${/Log Audit|Pengguna\n|\nInstansi\n/.test(menu) ? '' : 'menu-terbatas'}`, 'menu-terbatas', /Kebutuhan \(ABK\) 0/i);

// ---------------------------------------------------------------- tahap 2
await buka(op, '/unit-kerja');
const imporUnit = async (n) => { await bersih(op); if (!(await op.locator('.app-content input[type=file]').count())) await tombol(op, 'Impor Excel').click(); return impor(op, '', n); };
cek('2.1', await imporUnit('01-unit-kerja.xlsx'), '6 ditambahkan, 0 diperbarui');
await gambar(op, '03-unit-kerja', 640);
cek('2.2', await imporUnit('salah/unit-kerja-salah.xlsx'), '0 ditambahkan, 2 diperbarui', '4 baris gagal', 'eselon "V"', 'UC-999');
await gambar(op, '04-unit-salah', 740);
cek('2.3', await imporUnit('01-unit-kerja.xlsx'), '0 ditambahkan, 6 diperbarui', '6 unit');

cek('2.4', await imporUnit('salah/bukan-excel.txt'), /berkas|file/i, /xlsx|jenis|tipe/i);

// ---------------------------------------------------------------- tahap 3
cek('3.1', existing('awal'), '(tahap awal): 8 JF');
await buka(op, '/padanan-unit');
cek('3.2', await isiHalaman(op), '3 unit di Dashboard; 3 belum dipadankan (8 JF');
await gambar(op, '05-padanan-unit', 640);
const padan = async (unor, unit) => {
    await bersih(op);
    const b = op.locator('.app-content tbody tr', { hasText: unor });
    await (unit ? pilih(b.locator('select'), unit) : b.locator('a', { hasText: 'pakai usulan' }).click());
    return kirim(op, () => b.locator('button', { hasText: 'Simpan' }).click());
};
await padan('UJI-UNOR-A');
cek('3.3', await padan('UJI-UNOR-B'), '1 belum dipadankan');
cek('3.4', await padan('UJI-UNOR-C', 'Bidang Aplikasi Informatika'), '0 belum dipadankan');
await buka(op, '/monitoring');
const alamatMonitoring = `/monitoring/instansi/${(await isiAlamat(op))}`;
async function isiAlamat(p) {
    const m = new URL(p.url()).pathname.match(/instansi\/(\d+)/);
    return m ? m[1] : (await p.locator('.app-content a[href*="/monitoring/instansi/"]').first().getAttribute('href')).match(/(\d+)$/)[1];
}
await buka(op, alamatMonitoring);
cek('3.5', await isiHalaman(op), /Kebutuhan 0/i, /Existing 8/i);

// ---------------------------------------------------------------- tahap 4
const imporAbk = async (n) => { await buka(op, '/anjab'); await op.locator('.app-content button', { hasText: 'Impor' }).first().click(); return impor(op, '', n); };
cek('4.1', await imporAbk('02-abk.xlsx'), '8 ABK baru, 0 diperbarui, 14 uraian tugas');
await buka(op, '/anjab/create');
await pilih(op.locator('.app-content form select').nth(1), 'Bidang Aplikasi Informatika');
await pilih(op.locator('.app-content form select').nth(2), 'Statistisi Ahli Pertama');
await isian(op, 'Tahun ABK').fill('2027');
await tombol(op, 'Baris').click();
for (const [i, [tugas, volume, periode, norma]] of [['Menyusun publikasi statistik', 12, 'per bulan', 600], ['Menganalisis data sektoral', 100, 'per tahun', 600]].entries()) {
    const b = op.locator('.app-content form table tbody tr').nth(i);
    await b.locator('textarea, input[type=text], input:not([type])').first().fill(tugas);
    await b.locator('input[type=number]').nth(0).fill(String(volume));
    await pilih(b.locator('select'), periode);
    await b.locator('input[type=number]').nth(1).fill(String(norma));
}
cek('4.2', await isiHalaman(op), '146.400', '1.95', /dibulatkan\) 2/);
await gambar(op, '07-abk-form', 860);
await kirim(op, () => tombol(op, 'Simpan').click());
await buka(op, alamatMonitoring);
cek('4.3', await isiHalaman(op), /Kebutuhan 0/i);
await buka(op, '/anjab');
for (let i = 0; i < 9; i++) {
    await kirim(op, () => op.locator('.app-content button[title=Finalkan]').first().click());
    await bersih(op);
}
cek('4.4', await isiHalaman(op), /final\) 16/i, /Sudah final 9/i, '3.88', '3.32', '1.95');
await gambar(op, '08-abk-final', 860, 1700);
cek('4.5', await imporAbk('salah/abk-salah.xlsx'), '4 baris gagal', 'sudah final; tidak ditimpa', 'satuan_periode');

// ---------------------------------------------------------------- tahap 5
await buka(op, alamatMonitoring);
await buka(op, `${alamatMonitoring}?status=belum_ada_data`);
const belumAda = /Kebutuhan 0 3 posisi/i.test(await isiHalaman(op)) ? 'tiga-belum-ada-data' : '';
await buka(op, alamatMonitoring);
cek('5.1', `${await isiHalaman(op)} ${belumAda}`, /Kebutuhan 13/i, /Existing 8/i, /Kurang 7/i, /gemuk\) 2/i, /Jabatan kosong 2/i, 'tiga-belum-ada-data');
await gambar(op, '09-monitoring-awal', 900, 1700);
await buka(op, '/redistribusi');
cek('5.2', await isiHalaman(op), 'Pranata Komputer Terampil', 'Bidang Aplikasi Informatika', 'Bidang Pengadaan dan Informasi Kepegawaian');
await gambar(op, '10-redistribusi', 700);
cek('5.3', existing('mutasi'), '(tahap mutasi): 8 JF');
await buka(op, alamatMonitoring);
cek('5.4', await isiHalaman(op), /Kurang 6/i, /gemuk\) 1/i, /Jabatan kosong 1/i);

// ---------------------------------------------------------------- tahap 6
const buatUsulan = async (tahun, surat) => {
    await buka(op, '/usulan/create');
    await isian(op, 'Tahun anggaran').fill(String(tahun));
    await isian(op, 'Perihal').fill(`Usulan Kebutuhan ASN ${tahun} Uji Coba`);
    if (surat) await op.locator('.app-content input[type=file]').setInputFiles(berkas(surat));
    await kirim(op, () => tombol(op, 'Simpan').click());
    await op.waitForURL(/\/usulan\/\d+$/);
    await bersih(op);
    return new URL(op.url()).pathname;
};
const satu = await buatUsulan(2027, 'surat-pengantar-contoh.pdf');
cek('6.1', await isiHalaman(op), 'Draft', 'Surat pengantar');
cek('6.2', await aksi(op, 'Ajukan Usulan'), 'belum memiliki rincian');
cek('6.3', await aksi(op, 'Tarik dari ABK'), '6 rincian jabatan ditarik');
await bersih(op);
for (const nama of ['Kepala Dinas', 'Kepala Bidang', 'Kepala Subbagian']) {
    await op.locator('.app-content tbody tr', { hasText: nama }).locator('button:has(.fa-times)').first().click();
    await op.locator('.swal2-confirm').waitFor();
    await kirim(op, setuju(op));
    await bersih(op);
}
cek('6.4', await op.locator('.app-content tfoot').innerText(), /\b6\b/);
await gambar(op, '11-usulan-rincian', 760, 1840);
cek('6.5', await aksi(op, 'Ajukan Usulan'), 'Diajukan Instansi');

// ---------------------------------------------------------------- tahap 7
const bkn = await sebagai('bkn');
const baris = (p, jabatan) => p.locator('.app-content tbody tr', { hasText: jabatan }).locator('input[type=number]').first();
await buka(bkn, '/notifikasi');
const adaNotif = await isiHalaman(bkn);
await buka(bkn, '/usulan?inbox=1');
const inbox = await isiHalaman(bkn);
await buka(bkn, satu);
cek('7.1', `${adaNotif} ${inbox.includes('Usulan Kebutuhan ASN 2027 Uji Coba') ? 'inbox-ada' : ''} ${await tombol(bkn, 'Tetapkan').count() ? '' : 'tanpa-tetapkan'}`, 'Usulan baru menunggu verifikasi BKN', 'inbox-ada', 'tanpa-tetapkan');
await aksi(bkn, 'Mulai Verifikasi');
await bersih(bkn);
await tombol(bkn, 'Kembalikan').click();
await bkn.click('.swal2-confirm');
await bkn.waitForTimeout(700);
cek('7.2', await isiHalaman(bkn), /catatan wajib diisi/i);
await bkn.fill('.swal2-textarea', 'Lengkapi keterangan.').catch(async () => { await bersih(bkn); await tombol(bkn, 'Kembalikan').click(); await bkn.fill('.swal2-textarea', 'Lengkapi keterangan.'); });
cek('7.3', await kirim(bkn, () => bkn.click('.swal2-confirm')), 'Dikembalikan');
await buka(op, satu);
const catatanTampil = (await isiHalaman(op)).includes('Lengkapi keterangan.') ? 'catatan-tampil' : '';
await op.locator('.app-content tbody input[placeholder=Keterangan]').first().fill('Sesuai ABK 2027');
await kirim(op, () => tombol(op, 'Simpan rincian').click());
cek('7.4', `${await aksi(op, 'Ajukan Usulan')} ${catatanTampil}`, 'Diajukan Instansi', 'catatan-tampil');
await buka(bkn, satu);
await aksi(bkn, 'Mulai Verifikasi');
await bersih(bkn);
await baris(bkn, 'Analis Sumber Daya').fill('3');
cek('7.5', await aksi(bkn, 'Beri Pertimbangan Teknis'), 'antara 0 dan 2');
await bersih(bkn);
await baris(bkn, 'Analis Sumber Daya').fill('2');
await baris(bkn, 'Statistisi').fill('1');
await gambar(bkn, '12-bkn-rekomendasi', 620, 1840);
cek('7.6', await aksi(bkn, 'Beri Pertimbangan Teknis'), 'Pertimbangan Teknis BKN');

// ---------------------------------------------------------------- tahap 8
const kem = await sebagai('kemenpan');
await buka(kem, satu);
await aksi(kem, 'Mulai Validasi');
cek('8.1', await aksi(kem, 'Tetapkan Kebutuhan'), /Nomor dan tanggal SK penetapan wajib diisi/i);
await bersih(kem);
await baris(kem, 'Analis Sumber Daya').fill('1');
await isian(kem, 'Nomor SK').fill('UJI/SK/001/2027');
await isian(kem, 'Tanggal SK').fill('2027-01-15');
await isian(kem, 'Berkas SK').setInputFiles(berkas('berkas-sk-contoh.pdf'));
await gambar(kem, '13-penetapan', 760, 1840);
cek('8.2', await aksi(kem, 'Tetapkan Kebutuhan'), 'Ditetapkan: UJI/SK/001/2027', '4 formasi');
await buka(op, '/notifikasi');
const notifOp = await isiHalaman(op);
await buka(op, '/penetapan');
const tetap = await isiHalaman(op);
const sk = await op.context().request.get(`${base}${satu}/berkas/sk`);
cek('8.3', `${notifOp} ${tetap} sk-${sk.status()}`, 'Kebutuhan ASN telah ditetapkan', 'UJI/SK/001/2027', 'sk-200');

// ---------------------------------------------------------------- tahap 9
const dua = await buatUsulan(2028);
cek('9.1', await aksi(op, 'Tarik dari ABK'), '5 rincian jabatan ditarik');
await gambar(op, '14-usulan-kedua', 700, 1840);
cek('9.2', await aksi(op, 'Ajukan Usulan'), 'Diajukan Instansi');
await buka(bkn, dua);
await aksi(bkn, 'Tolak Usulan', 'Tunggu formasi 2027 terisi.');
await buka(op, dua);
cek('9.3', `${await isiHalaman(op)} ${await tombol(op, 'Ajukan Usulan').count() ? '' : 'tanpa-ajukan'}`, 'Usulan ditolak. Tunggu formasi 2027 terisi.', 'tanpa-ajukan');

// ---------------------------------------------------------------- tahap 10
await buka(op, '/formasi');
await baris(op, 'Analis Sumber Daya').fill('2');
cek('10.1', await kirim(op, () => tombol(op, 'Simpan perubahan').click()), 'melebihi formasi yang ditetapkan (1)');
await buka(op, '/formasi');
await baris(op, 'Analis Sumber Daya').fill('1');
await baris(op, 'Pranata Komputer').fill('2');
await kirim(op, () => tombol(op, 'Simpan perubahan').click());
await buka(op, '/formasi');
cek('10.2', await isiHalaman(op), /Sudah terisi 3/i, /Belum terisi 1/i);
await gambar(op, '15-formasi', 640);
cek('10.3', existing('seleksi'), '(tahap seleksi): 11 JF');
await buka(op, alamatMonitoring);
cek('10.4', await isiHalaman(op), /Kebutuhan 13/i, /Existing 11/i, /Kurang 3/i, /gemuk\) 1/i, /Jabatan kosong 1/i);
await gambar(op, '16-monitoring-akhir', 900, 1700);

// ---------------------------------------------------------------- tahap 11
const kab = await sebagai('kab-sjt');
cek('11.1', `status-${await buka(kab, satu)}`, 'status-403');
const pim = await sebagai('pimpinan');
cek('11.2', `lihat-${await buka(pim, alamatMonitoring)} buat-${await buka(pim, '/usulan/create')}`, 'lihat-200', 'buat-403');
cek('11.3', `status-${await buka(op, '/users')}`, 'status-403');
await buka(op, '/laporan');
await op.locator('.app-content .list-group-item').first().click();
await op.locator('.app-content a[href*="/unduh/pdf"]').waitFor();
const unduhan = await Promise.all(['xlsx', 'pdf'].map(async (f) => `${f}-${(await op.context().request.get(base + await op.locator(`.app-content a[href*="/unduh/${f}"]`).getAttribute('href'))).status()}`));
cek('11.4', `${unduhan.join(' ')} ${(await isiHalaman(op)).includes('Pemerintah Kabupaten Sejahtera') ? '' : 'hanya-milik-sendiri'}`, 'xlsx-200', 'pdf-200', 'hanya-milik-sendiri');
await buka(adm, '/audit');
cek('11.5', await isiHalaman(adm), 'Operator Uji Coba');
await buka(adm, '/instansi?q=UJI-KAB');
await adm.locator('.app-content tbody button:has(.fa-trash)').first().click();
await adm.locator('.swal2-confirm').waitFor();
cek('11.6', await kirim(adm, () => adm.click('.swal2-confirm')), /tidak dapat dihapus/i);

// setiap langkah di dokumen harus dijalankan skrip ini, dan sebaliknya
const diDokumen = [...readFileSync(`${dir}SKENARIO.md`, 'utf8').matchAll(/^\| (\d+\.\d+) \|/gm)].map((m) => m[1]);
if (diDokumen.join() !== jejak.join()) { gagal.push('dokumen'); console.log('✗ langkah SKENARIO.md berbeda dari skrip:', diDokumen.join(' ')); }

// ---------------------------------------------------------------- PDF
try {
    const isi = execFileSync('pandoc', ['-f', 'gfm', '-t', 'html5', `${dir}SKENARIO.md`], { encoding: 'utf8' });
    const html = `${dir}SKENARIO.tmp.html`;
    writeFileSync(html, `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Skenario Uji Coba SIMONKEB</title><style>
body{font:12.5px/1.5 "Segoe UI",Arial,sans-serif;color:#1c2430}h1{font-size:25px;color:#0d3b8c}h2{font-size:18px;color:#0d3b8c;border-bottom:2px solid #0d3b8c;margin-top:26px;break-after:avoid}
table{border-collapse:collapse;width:100%;margin:8px 0 14px}th,td{border:1px solid #cfd6e2;padding:5px 7px;text-align:left;vertical-align:top}th{background:#eef2f9}tr{break-inside:avoid}
code{background:#eef2f9;padding:1px 4px;border-radius:3px;font-size:11.5px}pre code{display:block;padding:8px}blockquote{border-left:4px solid #e0a100;background:#fffaf0;margin:10px 0;padding:4px 12px}
img{width:100%;border:1px solid #cfd6e2;border-radius:4px;break-inside:avoid}</style></head><body>${isi}</body></html>`);
    const pg = await browser.newPage();
    await pg.goto(pathToFileURL(html).href, { waitUntil: 'load' });
    await pg.pdf({ path: `${dir}SKENARIO.pdf`, format: 'A4', printBackground: true, margin: { top: '14mm', bottom: '14mm', left: '12mm', right: '12mm' } });
    rmSync(html);
    console.log('✓ SKENARIO.pdf');
} catch (e) {
    console.warn(`! PDF dilewati: ${e.message}`);
}
await browser.close();
console.log(`\n${jejak.length - gagal.length}/${jejak.length} langkah lulus${gagal.length ? `; gagal: ${gagal.join(', ')}` : ''}`);
process.exit(gagal.length ? 1 : 0);
