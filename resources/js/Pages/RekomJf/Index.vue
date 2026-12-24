<template>
    <Head title="Rekomendasi JF MASN" />
    <div class="page-title">Rekomendasi JF MASN</div>
    <div class="page-subtitle">
        Data historis bezetting, rekomendasi BKN, dan penetapan MenPAN untuk jabatan fungsional manajemen ASN. Hanya untuk dilihat; tidak ikut dihitung di ABK, usulan, dan monitoring.
        <span v-if="diimpor">Diimpor {{ waktu(diimpor) }}.</span>
    </div>

    <div v-if="canImport" class="card mb-3"><div class="card-body py-2">
        <form class="d-flex flex-wrap align-items-center gap-2" @submit.prevent="impor">
            <span class="small fw-semibold">Impor Excel</span>
            <input ref="berkas" type="file" accept=".xlsx" class="form-control form-control-sm w-auto" @change="unggah.file = $event.target.files[0]">
            <button class="btn btn-sm btn-primary" :disabled="!unggah.file || unggah.processing"><i class="fa fa-upload me-1"></i> {{ unggah.processing ? 'Mengimpor…' : 'Impor' }}</button>
            <span class="small text-muted">Rekap Kebutuhan JFMASN (.xlsx). Data lama diganti seluruhnya.</span>
            <div v-if="unggah.errors.file" class="text-danger small w-100">{{ unggah.errors.file }}</div>
        </form>
    </div></div>

    <div v-if="$page.props.session?.importErrors?.length" class="alert alert-warning small">
        <div class="fw-semibold mb-1">Perlu diperiksa:</div>
        <ul class="mb-0"><li v-for="(e, i) in $page.props.session.importErrors" :key="i">{{ e }}</li></ul>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6"><StatCard label="Instansi" :value="ringkasan.instansi" icon="fa-building" color="#52606d" :hint="num(ringkasan.baris) + ' baris instansi × jabatan'" /></div>
        <div class="col-md-3 col-6"><StatCard label="Bezetting" :value="ringkasan.bezetting" icon="fa-users" color="#eb6834" /></div>
        <div class="col-md-3 col-6"><StatCard label="Rekomendasi BKN" :value="ringkasan.rekom" icon="fa-check-square" color="#2a78d6" :hint="num(ringkasan.baris_rekom) + ' baris ada rekomendasi'" /></div>
        <div class="col-md-3 col-6"><StatCard label="Penetapan MenPAN" :value="ringkasan.penetapan" icon="fa-gavel" color="#0ca30c" :hint="num(ringkasan.baris_penetapan) + ' baris ada penetapan'" /></div>
    </div>

    <div class="card mb-3"><div class="card-body py-2">
        <form class="d-flex flex-wrap gap-2" @submit.prevent="go">
            <input v-model="f.q" class="form-control form-control-sm" style="width: 200px" placeholder="Cari instansi…">
            <select v-for="s in saringan" :key="s.key" v-model="f[s.key]" class="form-select form-select-sm w-auto" :aria-label="s.label" @change="go">
                <option value="">{{ s.label }}</option>
                <option v-for="o in opsi[s.key]" :key="o" :value="String(o)">{{ s.key === 'jenis' ? jenisLabel[o] || o : s.key === 'status' ? statusRekom(o) : o }}</option>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="fa fa-search"></i></button>
            <a :href="urlUnduh" class="btn btn-sm btn-outline-success ms-auto"><i class="fa fa-file-excel-o me-1"></i> Excel</a>
        </form>
    </div></div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th style="width: 36px"></th><th style="min-width: 220px">Instansi</th><th>Jabatan</th><th>Rekomendasi</th>
                    <th class="num">Bezetting</th><th class="num">Rekom BKN</th><th class="num" title="Bezetting − rekomendasi BKN">Bezetting − rekom</th>
                    <th class="num">Penetapan MenPAN</th><th class="num" title="Penetapan MenPAN − rekomendasi BKN">Penetapan − rekom</th><th>Status MenPAN</th>
                </tr></thead>
                <tbody>
                    <template v-for="d in datas.data" :key="d.id">
                        <tr>
                            <td><button class="btn btn-sm btn-light" :aria-expanded="buka === d.id" title="Rincian jenjang dan surat" @click="buka = buka === d.id ? null : d.id"><i class="fa" :class="buka === d.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i></button></td>
                            <td>{{ d.instansi_nama }}<div class="small text-muted">{{ [jenisLabel[d.jenis_instansi] || d.jenis_instansi, d.pokja].filter(Boolean).join(' · ') }}</div></td>
                            <td class="small">{{ d.jabatan_nama }}</td>
                            <td class="small"><span class="badge" :class="d.status_rekom === 'DONE' ? 'bg-success' : 'bg-secondary'">{{ statusRekom(d.status_rekom) }}</span><div class="text-muted">{{ d.tahun_rekom }}</div></td>
                            <td class="num">{{ num(d.bezetting_total) }}</td>
                            <td class="num">{{ num(d.rekom_total) }}</td>
                            <td class="num">{{ selisih(d.bezetting_total, d.rekom_total) }}</td>
                            <td class="num">{{ num(d.penetapan_total) }}</td>
                            <td class="num">{{ selisih(d.penetapan_total, d.rekom_total) }}</td>
                            <td class="small">{{ d.status_menpan || '-' }}</td>
                        </tr>
                        <tr v-if="buka === d.id" class="table-light">
                            <td></td>
                            <td colspan="9">
                                <div class="row g-3 small py-1">
                                    <div class="col-lg-6">
                                        <table class="table table-sm table-bordered mb-0 bg-white">
                                            <thead><tr><th>Jenjang</th><th class="num">Bezetting</th><th class="num">Rekom BKN</th><th class="num">Penetapan MenPAN</th></tr></thead>
                                            <tbody><tr v-for="(l, j) in jenjang" :key="j"><td>{{ l }}</td><td class="num">{{ num(d['bezetting_' + j]) }}</td><td class="num">{{ num(d['rekom_' + j]) }}</td><td class="num">{{ num(d['penetapan_' + j]) }}</td></tr></tbody>
                                        </table>
                                    </div>
                                    <div class="col-lg-6">
                                        <div v-for="[l, v] in surat(d)" :key="l" class="mb-1"><span class="text-muted">{{ l }}:</span> <span style="white-space: pre-line">{{ v }}</span></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="!datas.data.length"><td colspan="10" class="text-center text-muted py-4">{{ kosong }}</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><Pagination :links="datas.links" /></div>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import Pagination from '../../Components/Pagination.vue';
import StatCard from '../../Components/StatCard.vue';
import { num, waktu } from '../../utils';

const props = defineProps({ datas: Object, filters: Object, ringkasan: Object, opsi: Object, jenisLabel: Object, jenjang: Object, diimpor: String, canImport: Boolean });

const saringan = [
    { key: 'jabatan', label: 'Semua jabatan' }, { key: 'jenis', label: 'Semua jenis instansi' }, { key: 'pokja', label: 'Semua pokja' },
    { key: 'status', label: 'Semua status rekomendasi' }, { key: 'menpan', label: 'Semua status MenPAN' }, { key: 'tahun', label: 'Semua tahun rekom' },
];
const f = reactive(Object.fromEntries(['q', ...saringan.map((s) => s.key)].map((k) => [k, props.filters[k] || ''])));
const aktif = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v));
const urlUnduh = computed(() => '/rekom-jf/unduh?' + new URLSearchParams(aktif()));
const go = () => router.get('/rekom-jf', aktif(), { preserveState: true, replace: true });

const buka = ref(null);
const statusRekom = (s) => (s === 'DONE' ? 'Selesai' : s || '-');
const selisih = (a, b) => (a === null || b === null ? '-' : (a > b ? '+' : '') + num(a - b));
const surat = (d) => [
    ['Jenis rekomendasi', d.jenis_rekom], ['No. surat rekom BKN', d.nomor_rekom], ['Tgl. surat rekom BKN', d.tanggal_rekom],
    ['No. surat pengembalian', d.nomor_pengembalian], ['Tgl. surat pengembalian', d.tanggal_pengembalian],
    ['No. surat MenPAN', d.nomor_menpan], ['Tgl. surat MenPAN', d.tanggal_menpan], ['Penandatangan', d.penandatangan],
    ['Ditetapkan sesuai bezetting', d.sesuai_bezetting], ['Wilayah kerja', d.wilayah_kerja], ['Catatan', d.catatan],
].filter(([, v]) => v);

const kosong = computed(() => {
    if (Object.keys(aktif()).length) return 'Tidak ada data yang cocok dengan penyaring.';
    if (!props.diimpor) return 'Belum ada data. ' + (props.canImport ? 'Impor berkas Excel di atas.' : 'Administrator perlu mengimpor berkas rekap.');
    return usePage().props.auth.user?.role === 'operator_instansi'
        ? 'Instansi Anda belum terhubung dengan data ini. Minta administrator menyamakan nama instansi lalu mengimpor ulang.' : 'Belum ada data.';
});

const berkas = ref(null);
const unggah = useForm({ file: null });
const impor = async () => {
    if (props.diimpor) {
        const ok = await Swal.fire({ icon: 'warning', title: 'Ganti seluruh data?', text: 'Data yang diimpor sebelumnya akan diganti dengan isi berkas ini.', showCancelButton: true, confirmButtonText: 'Ya, ganti', cancelButtonText: 'Batal' });
        if (!ok.isConfirmed) return;
    }
    unggah.post('/rekom-jf/impor', { onSuccess: () => { unggah.reset(); berkas.value.value = ''; } });
};
</script>
