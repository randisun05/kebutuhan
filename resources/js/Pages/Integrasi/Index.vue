<template>
    <Head><title>Integrasi Dashboard</title></Head>
    <!-- Paket Integrasi DSB v2. Layout dipasang otomatis oleh resources/js/app.js. Bagian bertanda "KEB" adalah tambahan SIMONKEB. -->
    <div class="container-fluid mb-5 mt-4">
        <div class="mb-3">
            <h1 class="h5 mb-1">Integrasi Dashboard (DSB) — Lanjutan</h1>
            <Link href="/integrasi" class="small">&larr; Kembali ke Status Integrasi</Link>
            <p class="text-muted small mb-0">Data aplikasi ini dikirim ke Dashboard PUSBIN, dan referensi baku disalin dari sana. Semua pengaturan ada di sini, bukan di .env.</p>
        </div>
        <!-- pesan sukses/galat ditampilkan oleh layout aplikasi (FlashMessages) -->

        <ul class="nav nav-tabs mb-3">
            <li v-for="t in tabs" :key="t.k" class="nav-item"><a href="#" class="nav-link" :class="{ active: tab === t.k }" @click.prevent="tab = t.k">{{ t.l }}<span v-if="t.k === 'outbox' && ringkasanOutbox && ringkasanOutbox.perlu_perhatian" class="badge bg-danger ms-1" title="Sebagian/gagal/ditolak yang belum ditandai selesai">{{ ringkasanOutbox.perlu_perhatian }}</span></a></li>
        </ul>

        <!-- KONEKSI -->
        <div v-if="tab === 'koneksi'" class="card border-0 shadow"><div class="card-body">
            <form class="row g-3" novalidate @submit.prevent="fk.put('/integrasi/koneksi', { preserveScroll: true, onSuccess: () => fk.reset('token') })">
                <div class="col-md-6"><label class="form-label">Alamat dasar DSB (tanpa /api/v1)</label><input v-model="fk.base_url" class="form-control" :class="{ 'is-invalid': fk.errors.base_url }" placeholder="https://dashboard.example.go.id"><div class="invalid-feedback">{{ fk.errors.base_url }}</div></div>
                <div class="col-md-4"><label class="form-label">Token</label><input v-model="fk.token" type="password" autocomplete="new-password" class="form-control" :class="{ 'is-invalid': fk.errors.token }" :placeholder="koneksi && koneksi.token_terisi ? 'terisi; kosongkan = tidak diubah' : 'pusbin_...'"><div class="invalid-feedback">{{ fk.errors.token }}</div><div class="form-text">Dibuat admin DSB di menu Manajemen API; disimpan terenkripsi, tidak ditampilkan lagi.</div></div>
                <div class="col-md-2"><label class="form-label">Timeout (dtk)</label><input v-model="fk.timeout" type="number" min="1" max="120" class="form-control" :class="{ 'is-invalid': fk.errors.timeout }"><div class="invalid-feedback">{{ fk.errors.timeout }}</div></div>
                <div class="col-12 form-check form-switch ms-2"><input id="kaktif" v-model="fk.is_active" type="checkbox" class="form-check-input"><label for="kaktif" class="form-check-label">Aktif</label></div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary" :disabled="fk.processing">Simpan</button>
                    <button type="button" class="btn btn-outline-secondary" :disabled="!koneksi" @click="post('/integrasi/koneksi/uji')">Uji koneksi (GET /api/v1/ping)</button>
                </div>
            </form>
            <div v-if="koneksi && koneksi.last_called_at" class="small text-muted mt-3">Panggilan terakhir {{ fmt(koneksi.last_called_at) }} · status {{ koneksi.last_status === 0 ? 'tidak terhubung' : koneksi.last_status }}</div>
            <!-- KEB: jam tarik bezetting JF (KEB-03) -->
            <form class="d-flex flex-wrap align-items-center gap-2 border-top pt-3 mt-3" @submit.prevent="fj.put('/integrasi/jadwal', { preserveScroll: true })">
                <label class="small mb-0" for="jam-tarik">Tarik bezetting JF dari Dashboard setiap hari pukul</label>
                <input id="jam-tarik" v-model="fj.jam" type="time" class="form-control form-control-sm w-auto" :class="{ 'is-invalid': fj.errors.jam }" :title="fj.errors.jam">
                <button class="btn btn-sm btn-outline-primary" :disabled="fj.processing">Simpan jadwal</button>
                <span class="small text-muted">Berjalan bila koneksi aktif dan sumber <i>Bezetting Dashboard</i> aktif di Master JF &amp; Sumber.</span>
            </form>
            <div v-for="s in salinanBezetting" :key="s.pembina" class="mt-2"><SalinanBezetting :status="s" rinci /></div>
        </div></div>

        <!-- DATASET -->
        <div v-if="tab === 'dataset'" class="card border-0 shadow"><div class="card-body table-responsive">
            <div class="d-flex justify-content-between mb-2"><span class="small text-muted">Satu kelas <code>SumberDataset</code> per dataset. Jadwal cron dijalankan oleh <code>integrasi:kirim</code> (tiap menit).</span>
                <button class="btn btn-sm btn-primary" @click="bukaDataset(null)">+ Dataset</button></div>
            <table class="table table-sm table-bordered align-middle small mb-0">
                <thead class="table-dark"><tr><th>Dataset</th><th>Jadwal</th><th>Batch</th><th>Outbox</th><th>Terakhir</th><th>Status</th><th style="width:22%">Aksi</th></tr></thead>
                <tbody>
                    <tr v-for="d in datasets" :key="d.id">
                        <td><b>{{ d.kode }}</b><div class="text-muted">{{ d.kelas_sumber }}</div></td>
                        <td><code>{{ d.jadwal_cron || 'manual' }}</code></td><td>{{ d.ukuran_batch }}</td>
                        <td><span v-for="(n, s) in d.outbox" :key="s" class="badge me-1" :class="warna[s]">{{ s }} {{ n }}</span></td>
                        <td>{{ d.terakhir_berhasil_pada ? fmt(d.terakhir_berhasil_pada) : '-' }}<div v-if="d.terakhir_galat" class="text-danger">{{ d.terakhir_galat }}</div></td>
                        <td><span class="badge" :class="d.aktif ? 'bg-success' : 'bg-secondary'">{{ d.aktif ? 'aktif' : 'nonaktif' }}</span></td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-success me-1" @click="post(`/integrasi/dataset/${d.id}/kirim`)">Kirim sekarang</button>
                            <button class="btn btn-sm btn-outline-warning me-1" title="Kirim ulang semua dari awal" @click="backfill(d)">Backfill</button>
                            <button class="btn btn-sm btn-outline-secondary" @click="bukaDataset(d)">Ubah</button>
                        </td>
                    </tr>
                    <tr v-if="!datasets.length"><td colspan="7" class="text-center text-muted py-3">Belum ada dataset.</td></tr>
                </tbody>
            </table>
            <form v-if="fd" class="row g-2 mt-3 border-top pt-3" novalidate @submit.prevent="simpanDataset">
                <div class="col-md-3"><label class="form-label">Kode dataset DSB</label><input v-model="fd.kode" class="form-control form-control-sm" :disabled="!!fdId" :class="{ 'is-invalid': fd.errors.kode }" placeholder="kebutuhan-jf"><div class="invalid-feedback">{{ fd.errors.kode }}</div></div>
                <div class="col-md-4"><label class="form-label">Kelas sumber</label><input v-model="fd.kelas_sumber" class="form-control form-control-sm" :class="{ 'is-invalid': fd.errors.kelas_sumber }" placeholder="App\Integrasi\Sumber\KebutuhanJf"><div class="invalid-feedback">{{ fd.errors.kelas_sumber }}</div></div>
                <div class="col-md-2"><label class="form-label">Jadwal cron</label><input v-model="fd.jadwal_cron" class="form-control form-control-sm" :class="{ 'is-invalid': fd.errors.jadwal_cron }" placeholder="*/15 * * * *"><div class="invalid-feedback">{{ fd.errors.jadwal_cron }}</div></div>
                <div class="col-md-1"><label class="form-label">Batch</label><input v-model="fd.ukuran_batch" type="number" min="1" max="500" class="form-control form-control-sm"></div>
                <div class="col-md-1 form-check form-switch pt-4 ms-2"><input id="daktif" v-model="fd.aktif" type="checkbox" class="form-check-input"><label for="daktif" class="form-check-label">Aktif</label></div>
                <div class="col-12"><button class="btn btn-sm btn-primary me-1" :disabled="fd.processing">Simpan</button><button type="button" class="btn btn-sm btn-outline-secondary" @click="fd = null">Batal</button></div>
            </form>
        </div></div>

        <!-- OUTBOX -->
        <div v-if="tab === 'outbox'" class="card border-0 shadow"><div class="card-body table-responsive">
            <div class="mb-2"><select class="form-select form-select-sm w-auto d-inline" :value="filterStatus || ''" @change="router.get('/integrasi/lanjutan', { status: $event.target.value || undefined }, { preserveState: true, preserveScroll: true })">
                <option value="">Semua status</option><option v-for="s in Object.keys(warna)" :key="s" :value="s">{{ s === 'selesai' ? 'ditandai selesai' : s }}</option></select>
                <span v-if="ringkasanOutbox && ringkasanOutbox.ditandai_selesai" class="small text-muted ms-2">{{ ringkasanOutbox.ditandai_selesai }} ditandai selesai (riwayat, tidak diperingatkan)</span></div>
            <table class="table table-sm table-bordered align-middle small mb-0">
                <thead class="table-dark"><tr><th>#</th><th>Dataset</th><th>Kunci</th><th class="text-end">Item</th><th>Status</th><th class="text-end">Diterima/ditolak</th><th>Percobaan</th><th>Galat</th><th></th></tr></thead>
                <tbody>
                    <template v-for="o in outbox" :key="o.id">
                    <tr>
                        <td>{{ o.id }}</td><td>{{ o.dataset }}</td><td class="text-break"><code>{{ o.idempotency_key }}</code></td><td class="text-end">{{ o.jumlah_item }}</td>
                        <td><span class="badge" :class="warna[o.status]">{{ o.status }}</span><div v-if="o.jadwal_berikut && !o.diselesaikan_pada" class="text-muted">ulang {{ fmt(o.jadwal_berikut) }}</div>
                            <div v-if="o.diselesaikan_pada" class="text-success">selesai ({{ o.catatan_selesai }})<div class="text-muted">{{ o.diselesaikan_oleh }} · {{ fmt(o.diselesaikan_pada) }}</div></div></td>
                        <td class="text-end">{{ o.diterima ?? '-' }} / {{ o.ditolak ?? '-' }}</td><td>{{ o.percobaan }}</td>
                        <td class="text-break" style="max-width:24rem">{{ o.galat_terakhir }}</td>
                        <td class="text-nowrap">
                            <button v-if="o.status !== 'terkirim' && !o.diselesaikan_pada" class="btn btn-sm btn-outline-primary me-1" @click="post(`/integrasi/outbox/${o.id}/ulang`)">Kirim ulang</button>
                            <button v-if="['sebagian', 'gagal'].includes(o.status) && !o.diselesaikan_pada" class="btn btn-sm btn-outline-success" title="Tutup peringatan tanpa menghapus atau mengirim ulang" @click="bukaSelesai(o)">Tandai selesai</button>
                        </td>
                    </tr>
                    <tr v-if="tandai === o.id" class="table-light"><td colspan="9">
                        <label class="form-label small mb-1">Alasan menandai selesai (wajib, minimal 10 huruf; baris tidak dihapus dan tidak dikirim ulang)</label>
                        <div class="d-flex gap-2 align-items-start">
                            <textarea v-model="catatan" rows="2" class="form-control form-control-sm" :class="{ 'is-invalid': galatCatatan }" placeholder="mis. data uji lama; item yang ditolak sudah diperbaiki di sumber"></textarea>
                            <button class="btn btn-sm btn-success" @click="kirimSelesai(o)">Tandai selesai</button>
                            <button class="btn btn-sm btn-outline-secondary" @click="tandai = null">Batal</button>
                        </div>
                        <div v-if="galatCatatan" class="text-danger small mt-1">{{ galatCatatan }}</div>
                    </td></tr>
                    </template>
                    <tr v-if="!outbox.length"><td colspan="9" class="text-center text-muted py-3">Outbox kosong.</td></tr>
                </tbody>
            </table>
        </div></div>

        <!-- REFERENSI -->
        <div v-if="tab === 'referensi'" class="row g-3">
            <!-- KEB: tautan master SIMONKEB ke kode baku (KEB-02) -->
            <div class="col-12"><div class="card border-0 shadow"><div class="card-body">
                <div class="d-flex justify-content-between mb-2"><b>Tautan master SIMONKEB ke kode baku</b><button class="btn btn-sm btn-outline-primary" @click="post('/integrasi/referensi/tautkan')">Tautkan otomatis</button></div>
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Master SIMONKEB</th><th>Referensi</th><th class="text-end">Total</th><th class="text-end">Tertaut</th><th class="text-end">Terverifikasi</th><th style="width: 30%">Kelengkapan</th></tr></thead>
                    <tbody><tr v-for="(r, k) in tautan" :key="k">
                        <td>{{ NAMA_MASTER[k] || k }}</td><td><code>{{ r.jenis }}</code> <span v-if="!r.disinkron" class="badge bg-light text-muted border">belum disinkron</span></td>
                        <td class="text-end">{{ r.total }}</td><td class="text-end">{{ r.terisi }}</td><td class="text-end">{{ r.terverifikasi ?? '-' }}</td>
                        <td><div class="progress" style="height: 8px" :title="r.persen + '%'"><div class="progress-bar" :class="r.persen >= 99 ? 'bg-success' : 'bg-warning'" :style="{ width: r.persen + '%' }"></div></div></td>
                    </tr></tbody>
                </table>
            </div></div></div>
            <div class="col-lg-6"><div class="card border-0 shadow"><div class="card-body">
                <div class="d-flex justify-content-between mb-2"><b>Salinan referensi baku</b><button class="btn btn-sm btn-primary" @click="post('/integrasi/referensi/sinkron')">Sinkron sekarang</button></div>
                <table class="table table-sm small mb-0"><thead><tr><th>Jenis</th><th class="text-end">Aktif/total</th><th>Versi</th><th>Disinkron</th></tr></thead>
                    <tbody><tr v-for="r in referensi" :key="r.kode"><td>{{ r.nama }} <code>{{ r.kode }}</code></td><td class="text-end">{{ r.aktif_count }}/{{ r.items_count }}</td><td>{{ r.versi_data }}</td><td>{{ r.disinkron_pada ? fmt(r.disinkron_pada) : '-' }}</td></tr>
                        <tr v-if="!referensi.length"><td colspan="4" class="text-muted text-center">Belum disinkron.</td></tr></tbody></table>
            </div></div></div>
            <div class="col-lg-6"><div class="card border-0 shadow"><div class="card-body">
                <div class="d-flex justify-content-between mb-2 gap-2"><b>Nilai lokal belum terpetakan</b>
                    <span class="input-group input-group-sm w-auto"><input v-model="aplikasi" class="form-control" placeholder="kode aplikasi" style="max-width:8rem"><button class="btn btn-outline-primary" :disabled="!aplikasi" @click="post('/integrasi/referensi/usulkan', { aplikasi })">Usulkan ke DSB</button></span></div>
                <p class="small text-muted">Alias baru berlaku setelah disetujui admin DSB lalu disinkron. Aplikasi ini tidak menambah butir referensi sendiri.</p>
                <table class="table table-sm small mb-0"><thead><tr><th>Jenis</th><th>Nilai lokal</th><th class="text-end">Muncul</th><th>Status</th></tr></thead>
                    <tbody><tr v-for="p in petaMenunggu" :key="p.id"><td><code>{{ p.jenis }}</code></td><td>{{ p.nilai_lokal }}</td><td class="text-end">{{ p.jumlah }}</td><td>{{ p.status }}</td></tr>
                        <tr v-if="!petaMenunggu.length"><td colspan="4" class="text-muted text-center">Semua terpetakan.</td></tr></tbody></table>
            </div></div></div>
        </div>

        <!-- LOG & PENGATURAN -->
        <div v-if="tab === 'log'" class="card border-0 shadow"><div class="card-body table-responsive">
            <form class="d-flex align-items-end gap-2 mb-3" @submit.prevent="fp.put('/integrasi/pengaturan', { preserveScroll: true })">
                <div><label class="form-label small mb-0">Retensi log (hari)</label><input v-model="fp.retensi_hari" type="number" min="1" class="form-control form-control-sm" :class="{ 'is-invalid': fp.errors.retensi_hari }"></div>
                <button class="btn btn-sm btn-primary" :disabled="fp.processing">Simpan</button><span class="small text-muted">Dipangkas harian oleh <code>integrasi:pangkas-log</code>. Log tidak memuat token atau isi data.</span>
            </form>
            <table class="table table-sm table-bordered small mb-0">
                <thead class="table-dark"><tr><th>Waktu</th><th>Metode</th><th>Path</th><th>Status</th><th class="text-end">ms</th><th>Galat</th></tr></thead>
                <tbody><tr v-for="l in log" :key="l.id"><td>{{ fmt(l.created_at) }}</td><td>{{ l.method }}</td><td><code>{{ l.path }}</code></td><td>{{ l.status === 0 ? 'putus' : l.status }}</td><td class="text-end">{{ l.duration_ms }}</td><td>{{ l.error }}</td></tr>
                    <tr v-if="!log.length"><td colspan="6" class="text-center text-muted py-3">Belum ada panggilan.</td></tr></tbody>
            </table>
        </div></div>
    </div>
</template>

<script>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SalinanBezetting from '../../Components/SalinanBezetting.vue';

export default {
    components: { Head, Link, SalinanBezetting },
    props: { koneksi: Object, datasets: Array, outbox: Array, referensi: Array, petaMenunggu: Array, log: Array, retensiHari: Number, filterStatus: String,
        ringkasanOutbox: Object, jamTarik: String, tautan: { type: Object, default: () => ({}) }, salinanBezetting: { type: Array, default: () => [] } },
    setup(props) {
        const page = usePage();
        const flash = computed(() => page.props.flash ?? {});
        const tab = ref(props.filterStatus ? 'outbox' : 'koneksi');
        const tabs = [{ k: 'koneksi', l: 'Koneksi' }, { k: 'dataset', l: 'Dataset kirim' }, { k: 'outbox', l: 'Outbox' }, { k: 'referensi', l: 'Referensi' }, { k: 'log', l: 'Log & pengaturan' }];
        const warna = { menunggu: 'bg-info', terkirim: 'bg-success', sebagian: 'bg-warning', gagal: 'bg-danger', ditolak: 'bg-dark', selesai: 'bg-secondary' };
        const tandai = ref(null);
        const catatan = ref('');
        const galatCatatan = ref('');
        const bukaSelesai = (o) => { tandai.value = o.id; catatan.value = ''; galatCatatan.value = ''; };
        const kirimSelesai = (o) => {
            if (!window.confirm(`Tandai outbox #${o.id} selesai? Peringatannya akan tertutup; baris tetap tersimpan.`)) return;
            router.post(`/integrasi/outbox/${o.id}/selesai`, { catatan: catatan.value }, { preserveScroll: true, onSuccess: () => { tandai.value = null; }, onError: (e) => { galatCatatan.value = e.catatan ?? 'Gagal menandai selesai.'; } });
        };
        const fk = useForm({ base_url: props.koneksi?.base_url ?? '', token: '', timeout: props.koneksi?.timeout ?? 15, is_active: props.koneksi?.is_active ?? true });
        const fp = useForm({ retensi_hari: props.retensiHari });
        const fd = ref(null);
        const fdId = ref(null);
        const aplikasi = ref('KEB');
        // KEB
        const fj = useForm({ jam: props.jamTarik || '02:30' });
        const NAMA_MASTER = { jabatan_pokok: 'Jabatan pokok JF', jenjang: 'Jenjang', instansi_pembina: 'Instansi pembina', sumber_kebutuhan: 'Sumber kebutuhan', instansi_alias: 'Alias instansi' };

        const fmt = (iso) => new Date(iso).toLocaleString('id-ID');
        const post = (url, data = {}) => router.post(url, data, { preserveScroll: true });
        const backfill = (d) => {
            if (window.confirm(`Kirim ulang SEMUA data ${d.kode} dari awal? DSB mengabaikan versi yang tidak lebih baru.`)) post(`/integrasi/dataset/${d.id}/kirim`, { backfill: 1 });
        };
        const bukaDataset = (d) => {
            fdId.value = d?.id ?? null;
            fd.value = useForm({ kode: d?.kode ?? '', kelas_sumber: d?.kelas_sumber ?? '', jadwal_cron: d?.jadwal_cron ?? '', ukuran_batch: d?.ukuran_batch ?? 500, aktif: d?.aktif ?? false });
        };
        const simpanDataset = () => {
            const opts = { preserveScroll: true, onSuccess: () => { fd.value = null; } };
            fdId.value ? fd.value.transform(({ kode, ...x }) => x).put(`/integrasi/dataset/${fdId.value}`, opts) : fd.value.post('/integrasi/dataset', opts);
        };

        return { router, tandai, catatan, galatCatatan, bukaSelesai, kirimSelesai, flash, tab, tabs, warna, fk, fp, fd, fdId, aplikasi, fmt, post, backfill, bukaDataset, simpanDataset, fj, NAMA_MASTER };
    },
};
</script>
