/**
 * Server TIRUAN web service BKN untuk mencoba integrasi SIMONKEB tanpa kredensial BKN.
 * Hanya untuk pengembangan & pembuatan gambar panduan; semua data di sini fiktif.
 *
 * Meniru: token APIM & SSO, ref-unor, data-utama, daftar ASN JF pembina, dan SSO OpenID Connect.
 *
 * Pemakaian: npm run bkn:tiruan        (default http://127.0.0.1:9100; ubah dengan PORT=)
 * lalu isi .env seperti contoh di docs/CARA-MEMPERBARUI-PANDUAN.md.
 *
 * NIP yang masuk lewat SSO tiruan diatur dengan SSO_NIP= (default 199001012015031001).
 */
import { createServer } from 'node:http';

const port = Number(process.env.PORT || 9100);
const asal = `http://127.0.0.1:${port}`;
const realm = '/auth/realms/public-siasn';
const ssoNip = process.env.SSO_NIP || '199001012015031001';
const INSTANSI = 'INST-CONTOH-01';

const UNOR = [
    ['UNOR-01', null, 'Direktorat Transformasi Digital', '21', 'Direktur Transformasi Digital'],
    ['UNOR-02', 'UNOR-01', 'Subdirektorat Aplikasi', '31', 'Kepala Subdirektorat Aplikasi'],
    ['UNOR-03', 'UNOR-01', 'Subdirektorat Infrastruktur', '31', 'Kepala Subdirektorat Infrastruktur'],
].map(([Id, DiatasanId, NamaUnor, EselonId, NamaJabatan]) => ({ Id, DiatasanId, NamaUnor, EselonId, NamaJabatan, InstansiId: INSTANSI }));

const pns = (nip, nama, unor, jabatan, lahir) => [nip, {
    id: `PNS-${nip}`, nipBaru: nip, nama, tglLahir: lahir, unorId: unor, unorNama: UNOR.find((u) => u.Id === unor)?.NamaUnor,
    instansiKerjaId: INSTANSI, jabatanNama: jabatan, jabatanFungsionalNama: jabatan, golRuangAkhir: 'III/b',
    pendidikanTerakhirNama: 'S-1 Teknik Informatika', tmtJabatan: '01-04-2023', kedudukanPnsNama: 'Aktif', statusPegawai: 'PNS',
}];
const PNS = new Map([
    pns('199001012015031001', 'Contoh Pegawai Satu', 'UNOR-02', 'Pranata Komputer Ahli Pertama', '01-01-1990'),
    pns('199203152018012002', 'Contoh Pegawai Dua', 'UNOR-02', 'Pranata Komputer Ahli Pertama', '15-03-1992'),
    pns('198807202012121003', 'Contoh Pegawai Tiga', 'UNOR-03', 'Pranata Komputer Terampil', '20-07-1988'),
    pns('198511112010011004', 'Contoh Pegawai Empat', 'UNOR-03', 'Teknisi Jaringan Contoh', '11-11-1985'),
]);

const b64 = (o) => Buffer.from(JSON.stringify(o)).toString('base64url');
let nonce = '';

createServer((req, res) => {
    const url = new URL(req.url, asal);
    const json = (isi, status = 200) => res.writeHead(status, { 'content-type': 'application/json' }).end(JSON.stringify(isi));
    console.log(req.method, url.pathname);
    req.resume();

    if (url.pathname === `${realm}/protocol/openid-connect/auth`) {
        nonce = url.searchParams.get('nonce');
        const kembali = new URL(url.searchParams.get('redirect_uri'));
        kembali.searchParams.set('code', 'kode-tiruan');
        kembali.searchParams.set('state', url.searchParams.get('state'));
        return res.writeHead(302, { location: kembali.href }).end();
    }
    if (url.pathname === `${realm}/protocol/openid-connect/logout`) {
        return res.writeHead(302, { location: url.searchParams.get('post_logout_redirect_uri') }).end();
    }
    if (url.pathname === `${realm}/protocol/openid-connect/userinfo`) return json({ sub: 'tiruan', nip: ssoNip, name: 'Pengguna Tiruan' });
    if (url.pathname === '/oauth2/token' || url.pathname === `${realm}/protocol/openid-connect/token`) {
        return json({ access_token: 'token-tiruan', expires_in: 3600, id_token: `${b64({ alg: 'none' })}.${b64({ iss: asal + realm, nonce, sub: 'tiruan' })}.x` });
    }

    // selain token, dua header wajib ada seperti pada gateway BKN
    if (!req.headers.authorization || !req.headers.auth) return json({ message: 'token tidak lengkap' }, 401);

    if (url.pathname === '/referensi/ref-unor') return json({ code: 1, data: UNOR });
    if (url.pathname === '/pns/list-asn-pembinajf') {
        const semua = url.searchParams.get('instansi') === INSTANSI ? [...PNS.values()] : [];
        const mulai = Number(url.searchParams.get('offset') || 0);
        return json({ count: semua.length, data: semua.slice(mulai, mulai + Number(url.searchParams.get('limit') || 100)).map((p) => ({ id: p.id, nip: p.nipBaru, nama: p.nama })) });
    }
    const nip = url.pathname.match(/^\/pns\/data-utama\/(\d+)$/)?.[1];
    if (nip) return PNS.has(nip) ? json({ code: 1, data: PNS.get(nip) }) : json({ message: 'tidak ditemukan' }, 404);

    return json({ message: 'alamat tidak dikenal' }, 404);
}).listen(port, '127.0.0.1', () => console.log(`Server tiruan BKN (data fiktif) di ${asal}`));
