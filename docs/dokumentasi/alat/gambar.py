"""Membuat diagram PNG untuk paket dokumentasi (matplotlib, lokal, tanpa layanan daring).\nJalankan: python alat/gambar.py   (dari docs/dokumentasi). Keluaran: gambar/*.png"""
import os
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch

KELUAR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "gambar")
WARNA = {"biru": ("#e8f0fe", "#1a73e8"), "hijau": ("#e6f4ea", "#188038"), "kuning": ("#fef7e0", "#b06000"),
         "merah": ("#fce8e6", "#c5221f"), "abu": ("#f1f3f4", "#5f6368"), "ungu": ("#f3e8fd", "#8430ce")}


def kanvas(w=13, h=7.5):
    fig, ax = plt.subplots(figsize=(w, h), dpi=130)
    ax.set_xlim(0, 100); ax.set_ylim(0, 100 * h / w); ax.axis("off")
    return fig, ax


def kotak(ax, x, y, w, h, teks, warna="biru", fs=8.5, tebal=False, gaya="-"):
    fc, ec = WARNA[warna]
    ax.add_patch(FancyBboxPatch((x, y), w, h, boxstyle="round,pad=0.25,rounding_size=0.8", fc=fc, ec=ec, lw=1.3, ls=gaya))
    ax.text(x + w / 2, y + h / 2, teks, ha="center", va="center", fontsize=fs, fontweight="bold" if tebal else "normal", linespacing=1.25)


def panah(ax, a, b, teks="", fs=7.5, warna="#444", gaya="-|>", ls="-"):
    ax.annotate("", xy=b, xytext=a, arrowprops=dict(arrowstyle=gaya, color=warna, lw=1.2, ls=ls, shrinkA=1, shrinkB=1))
    if teks:
        ax.text((a[0] + b[0]) / 2, (a[1] + b[1]) / 2 + 0.9, teks, ha="center", va="bottom", fontsize=fs, color=warna,
                bbox=dict(fc="white", ec="none", pad=0.6, alpha=0.9))


def simpan(fig, nama, judul):
    fig.suptitle(judul, fontsize=12, fontweight="bold", y=0.985)
    fig.savefig(os.path.join(KELUAR, nama + ".png"), bbox_inches="tight", facecolor="white")
    plt.close(fig)


def topologi():
    fig, ax = kanvas(13, 8)
    kotak(ax, 4, 52, 34, 6, "Pengguna (browser)\nadmin, operator instansi, verifikator, pimpinan, pembina", "abu")
    kotak(ax, 58, 52, 36, 6, "Administrator server / cron\nschedule:run tiap menit, queue:work", "abu")
    ax.add_patch(FancyBboxPatch((3, 24), 92, 25, boxstyle="round,pad=0.3,rounding_size=1", fc="white", ec="#1a73e8", lw=2))
    ax.text(5, 46.3, "SIMONKEB - Laravel 12 / PHP 8.3 (monolit)", fontsize=10, fontweight="bold", color="#1a73e8")
    kotak(ax, 6, 36, 17, 7, "Inertia + Vue 3\nresources/js", "biru")
    kotak(ax, 27, 36, 22, 7, "Routes + Middleware\nauth, role, 2FA, throttle\nControllers (tipis)", "biru")
    kotak(ax, 53, 36, 18, 7, "Services\napp/Services\n(aturan bisnis)", "biru")
    kotak(ax, 75, 36, 17, 7, "Models Eloquent\nmigrasi, seeder", "biru")
    kotak(ax, 27, 26, 30, 7, "Klien HTTP keluar\nApiConnections (Bearer), SiasnClient,\nGeminiClient", "kuning")
    kotak(ax, 61, 26, 21, 7, "Terjadwal dan antrean\nCommands, Jobs,\noutbox integrasi", "kuning")
    kotak(ax, 4, 6, 15, 10, "storage/app\nstorage/logs\n(surat, SK, log)", "hijau")
    kotak(ax, 22, 6, 17, 10, "Dashboard (DSB)\n/api/v1 - hub data\nekosistem JF MASN", "ungu", tebal=True)
    kotak(ax, 42, 6, 12, 10, "SIASN BKN\nAPIM, SSO,\nOIDC", "merah")
    kotak(ax, 57, 6, 12, 10, "Google\nGemini\n(AI)", "merah")
    kotak(ax, 74, 6, 22, 10, "MySQL 8 / MariaDB\n(dev: SQLite)\ndata, sesi, cache, antrean", "hijau")
    panah(ax, (21, 52), (21, 49), "HTTPS")
    panah(ax, (76, 52), (76, 49))
    panah(ax, (23, 39.5), (27, 39.5)); panah(ax, (49, 39.5), (53, 39.5)); panah(ax, (71, 39.5), (75, 39.5))
    panah(ax, (62, 36), (45, 33), "")
    panah(ax, (88, 36), (88, 16), "SQL", warna="#188038")
    panah(ax, (31, 26), (11.5, 16), "log, berkas", warna="#188038")
    panah(ax, (36, 26), (30.5, 16), "Bearer pusbin_...", warna="#8430ce")
    panah(ax, (45, 26), (48, 16), "token berumur", warna="#c5221f")
    panah(ax, (53, 26), (63, 16), "API key", warna="#c5221f")
    ax.text(57.5, 3, "Dashboard memperantarai UJK, POR, KBB: KEB tidak memanggil proyek lain langsung.", ha="center", fontsize=8, style="italic", color="#5f6368")
    simpan(fig, "topologi", "Gambar: Topologi sistem SIMONKEB")


def alur_data():
    fig, ax = kanvas(13, 8)
    ax.text(4, 56, "Jadwal (scheduler)", fontweight="bold", fontsize=9); ax.text(37, 56, "Endpoint Dashboard /api/v1", fontweight="bold", fontsize=9)
    ax.text(70, 56, "Disimpan di KEB", fontweight="bold", fontsize=9)
    baris = [("02.00 integrasi:sinkron-referensi", "GET /referensi, /referensi/{jenis}, /alias", "referensi_jenis, _item, _alias", "biru"),
             ("02.30 jf:tarik-dashboard", "GET /jf/bezetting (jf-agregat)", "kebutuhan_fakta (berversi)", "biru"),
             ("03.45 integrasi:tarik-rekap", "GET /ukom/rekap, /pembinaan/rekap", "rekap_ukom, rekap_pembinaan", "biru"),
             ("03.50 integrasi:tarik-rekap bezetting", "GET /jf/bezetting (jf-agregat)", "bezetting_dashboard (disamarkan = NULL)", "hijau"),
             ("03.55 integrasi:tarik-rekap pensiun", "GET /jf/pensiun (jf-agregat)", "pensiun_dashboard (disamarkan = NULL)", "hijau"),
             ("tiap menit integrasi:kirim", "POST /ingest/{dataset} (maks 500, Idempotency-Key)", "integrasi_outbox (status, percobaan)", "kuning"),
             ("05.00 integrasi:rekonsiliasi", "GET /ingest/{dataset}/status", "status dataset", "kuning")]
    y = 49
    for jam, ep, tbl, w in baris:
        kotak(ax, 3, y, 30, 5, jam, "abu", fs=8); kotak(ax, 37, y, 29, 5, ep, "ungu", fs=8); kotak(ax, 70, y, 27, 5, tbl, w, fs=8)
        panah(ax, (33, y + 2.5), (37, y + 2.5)); panah(ax, (66, y + 2.5), (70, y + 2.5)); y -= 6.4
    ax.text(50, 3.3, "Salinan agregat diganti utuh dalam satu transaksi; gagal di tengah = salinan lama dipertahankan.\n"
            "Tanpa NIP, nama, atau data per orang. Sel yang disamarkan Dashboard disimpan NULL (bukan 0).", ha="center", fontsize=8.2, style="italic", color="#5f6368")
    simpan(fig, "alur-data", "Gambar: Alur data malam KEB - Dashboard")


def baca_tembus():
    fig, ax = kanvas(13, 6.5)
    kotak(ax, 3, 36, 16, 8, "Browser\nGET /pegawai-jf\n?instansi_id=...", "abu")
    kotak(ax, 25, 36, 22, 8, "DaftarPegawaiJfController\nrole admin | operator_instansi\nthrottle 30/menit\noperator dipaksa ke instansinya", "biru", fs=8)
    kotak(ax, 53, 36, 18, 8, "DaftarJfService\nlimit 25, filter instansi\nwajib", "biru")
    kotak(ax, 78, 36, 18, 8, "Dashboard DSB\nGET /api/v1/jf/daftar\nscope jf-detail", "ungu", tebal=True)
    panah(ax, (19, 40), (25, 40)); panah(ax, (47, 40), (53, 40)); panah(ax, (71, 41.5), (78, 41.5), "Bearer")
    panah(ax, (78, 38), (71, 38), "data (memori)", warna="#c5221f")
    kotak(ax, 25, 18, 22, 8, "Inertia: tabel NIP, nama,\njabatan, jenjang, status\n(hanya di layar)", "kuning", fs=8)
    kotak(ax, 55, 18, 20, 8, "activity('akses-data')\nsiapa + instansi\n(tanpa NIP/nama/filter)", "hijau", fs=8)
    kotak(ax, 80, 18, 16, 8, "api_request_logs\npath tetap saja", "hijau", fs=8)
    panah(ax, (62, 36), (36, 26)); panah(ax, (55, 36), (62, 26), "audit", warna="#188038"); panah(ax, (72, 36), (86, 26), "log", warna="#188038")
    ax.text(50, 7, "TIDAK ada tulis ke tabel pegawai, cache, atau berkas. Setiap buka halaman tercatat; isi tidak.", ha="center", fontsize=9, fontweight="bold", color="#c5221f")
    simpan(fig, "baca-tembus", "Gambar: Jalur baca-tembus daftar pegawai JF (tanpa salinan)")


def autentikasi():
    fig, ax = kanvas(13, 8)
    ax.text(3, 56, "Autentikasi pengguna ke KEB", fontweight="bold", fontsize=10)
    kotak(ax, 3, 46, 20, 6, "Pengguna", "abu")
    kotak(ax, 30, 49, 26, 6, "SSO SIASN (OIDC)\n/auth/siasn/callback", "biru")
    kotak(ax, 30, 40, 26, 6, "Login manual email+sandi\n(LOGIN_MANUAL, throttle 5/menit)", "biru")
    kotak(ax, 63, 44, 30, 8, "Sesi KEB\nSSO: cocok hanya NIP (users.nip)\n2FA wajib bila peran di WAJIB_2FA_PERAN", "hijau", fs=8)
    panah(ax, (23, 50), (30, 52)); panah(ax, (23, 48), (30, 43)); panah(ax, (56, 52), (63, 49.5)); panah(ax, (56, 43), (63, 46.5))
    kotak(ax, 63, 32, 30, 7, "Middleware role:* / BatasiPembina\nController::scoped(), authorizeInstansi()\n= hanya data instansinya", "kuning", fs=8)
    panah(ax, (78, 44), (78, 39))
    ax.text(3, 26, "Integrasi KEB ke Dashboard", fontweight="bold", fontsize=10)
    kotak(ax, 3, 15, 22, 8, "api_connections\nbase_url, timeout,\ntoken terenkripsi (APP_KEY)", "hijau", fs=8)
    kotak(ax, 32, 15, 22, 8, "ApiConnections::http()\nAuthorization: Bearer\npusbin_...  + catat()", "biru", fs=8)
    kotak(ax, 61, 15, 32, 8, "Dashboard /api/v1\nmenilai scope baca (jf-agregat, jf-detail, jf-ringkas,\nreferensi, ukom, pembinaan) + izin dataset kirim", "ungu", fs=8)
    panah(ax, (25, 19), (32, 19)); panah(ax, (54, 19), (61, 19), "HTTPS")
    ax.text(50, 8, "401/403/404 berhenti | 409 ditolak | 422 perbaiki data | 429 tunggu Retry-After | 5xx/jaringan ulang 1,5,15,30,60,120,240,480 menit", ha="center", fontsize=8, color="#5f6368")
    ax.text(50, 4.5, "Gate kelola-integrasi: hanya admin yang boleh mengubah koneksi; token tidak ditampilkan ulang.", ha="center", fontsize=8, color="#5f6368")
    simpan(fig, "autentikasi", "Gambar: Alur autentikasi dan integrasi")


def deploy():
    fig, ax = kanvas(13, 7)
    kotak(ax, 2, 40, 17, 11, "Pengembang\n(branch integrasi)\npint, phpunit,\nnpm run build", "abu", fs=8)
    kotak(ax, 23, 40, 14, 11, "Repositori Git\npush hanya atas\nperintah pengguna", "biru", fs=8)
    kotak(ax, 41, 40, 15, 11, "CI/CD\n[perlu dilengkapi tim]\n(tidak ada pipeline\ndi repo)", "kuning", fs=8, gaya="--")
    kotak(ax, 60, 22, 37, 29, "Server produksi\n1. php artisan down\n2. git pull\n3. composer install --no-dev --optimize-autoloader\n4. php artisan migrate --force\n5. config:cache, route:cache, view:cache\n6. php artisan queue:restart\n7. php artisan up", "hijau", fs=8.5)
    kotak(ax, 60, 6, 37, 11, "Verifikasi\nGET /health = ok | menu Integrasi > Status\nstorage/logs | php artisan queue:failed", "biru", fs=8.5)
    kotak(ax, 2, 14, 24, 14, "Proses latar di server\ncron: schedule:run (tiap menit)\nSupervisor: queue:work\n(database queue)", "kuning", fs=8)
    panah(ax, (19, 45.5), (23, 45.5)); panah(ax, (37, 45.5), (41, 45.5)); panah(ax, (56, 45.5), (60, 45.5)); panah(ax, (78, 22), (78, 17))
    panah(ax, (26, 21), (60, 28), "restart worker")
    ax.text(30, 4, "Cadangan basis data sebelum migrasi; data demo (db:seed) tidak boleh di produksi.", fontsize=8, style="italic", color="#5f6368")
    simpan(fig, "deploy", "Gambar: Alur deploy dan operasi")


def erd():
    fig, ax = kanvas(14, 9)
    kol = [3, 27, 51, 75]
    baris = [52, 38, 24]
    W, H = 22, 9.5
    tabel = {
        "instansis": (0, 0, "instansis\nid, kode, nama, is_active\nsiasn_instansi_id, jalur_kebutuhan"),
        "unit_kerjas": (1, 0, "unit_kerjas\nid, instansi_id, parent_id\nnama, siasn_unor_id"),
        "jabatans": (2, 0, "jabatans\nid, kode, nama, jenis\njf_jabatan_pokok_id"),
        "kebutuhan_sementara": (3, 0, "kebutuhan_sementara\ninstansi_id (FK instansis)\nunit_kerja_id, jabatan_id, jumlah"),
        "bezetting_unit_dashboard": (0, 1, "bezetting_unit_dashboard\ninstansi_siasn_id, unor_id\njabatan_siasn_id, jumlah (agregat)"),
        "usulans": (1, 1, "usulans\nid, instansi_id, tahun\nstatus, jenis_asn"),
        "usulan_details": (2, 1, "usulan_details\nusulan_id, unit_kerja_id\njabatan_id, jumlah_*"),
        "peringatans": (3, 1, "peringatans\ninstansi_id (FK instansis)\nkode, kunci, status"),
        "instansi_alias": (0, 2, "instansi_alias\nid, nama, ref_instansi_id\ninstansi_siasn_id"),
        "rekomendasi_jf": (1, 2, "rekomendasi_jf\nalias_id, jabatan_pokok_id\nstatus_rekom"),
        "kebutuhan_fakta": (2, 2, "kebutuhan_fakta\nrekomendasi_jf_id, jenjang_id\nsumber_id, nilai, is_terbaru"),
        "sumber_data": (3, 2, "sumber_data\nkode, jenis, adapter\nurutan, is_active"),
    }
    pos = {}
    for k, (c, r, t) in tabel.items():
        kotak(ax, kol[c], baris[r], W, H, t, "biru", fs=7.6)
        pos[k] = (kol[c], baris[r])
    kotak(ax, 3, 6, 30, 9, "bezetting_dashboard (salinan agregat)\ninstansi_siasn_id, kel_jabatan_siasn_id,\njenjang_kode, jumlah (NULL = disamarkan)", "hijau", fs=7.6)
    kotak(ax, 36, 6, 28, 9, "pensiun_dashboard (salinan agregat)\ninstansi_siasn_id, tahun_pensiun,\njumlah (NULL = disamarkan)", "hijau", fs=7.6)
    kotak(ax, 67, 6, 30, 9, "api_connections, integrasi_outbox,\nai_riwayat, activity_log,\nrekap_ukom, rekap_pembinaan", "kuning", fs=7.6)

    def garis(a, b, teks=""):
        (xa, ya), (xb, yb) = pos[a], pos[b]
        if ya == yb:
            kiri, kanan = (a, b) if xa < xb else (b, a)
            p1 = (pos[kiri][0] + W, ya + H / 2); p2 = (pos[kanan][0], ya + H / 2)
        else:
            atas, bawah = (a, b) if ya > yb else (b, a)
            p1 = (pos[atas][0] + W / 2, pos[atas][1]); p2 = (pos[bawah][0] + W / 2, pos[bawah][1] + H)
        panah(ax, p1, p2, teks, gaya="-", fs=7)

    garis("instansis", "unit_kerjas", "1..*"); garis("unit_kerjas", "bezetting_unit_dashboard", "1..*")
    garis("instansis", "usulans", "1..*"); garis("usulans", "usulan_details", "1..*"); garis("unit_kerjas", "usulan_details", "1..*")
    garis("instansi_alias", "rekomendasi_jf", "1..*"); garis("rekomendasi_jf", "kebutuhan_fakta", "1..*"); garis("kebutuhan_fakta", "sumber_data", "*..1")
    ax.annotate("", xy=(14, 15), xytext=(14, 24), arrowprops=dict(arrowstyle="-", ls="--", color="#188038", lw=1.4))
    ax.text(15, 19, "kode baku instansi_siasn_id (tanpa FK): instansis = instansi_alias = salinan Dashboard", fontsize=7.4, color="#188038")
    simpan(fig, "erd", "Gambar: ERD ringkas SIMONKEB")


if __name__ == "__main__":
    os.makedirs(KELUAR, exist_ok=True)
    for f in (topologi, alur_data, baca_tembus, autentikasi, deploy, erd):
        f()
    print("gambar selesai:", sorted(os.listdir(KELUAR)))
