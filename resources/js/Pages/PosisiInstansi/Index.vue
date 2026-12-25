<template>
    <Head title="Posisi Instansi (JF MASN)" />
    <div class="page-title">Posisi Instansi (JF MASN)</div>
    <div class="page-subtitle">Kebutuhan yang sudah ada dibandingkan dengan pejabat yang ada sekarang. Patokannya <b>penetapan KemenPANRB</b>; bila belum ditetapkan, dipakai <b>rekomendasi BKN</b>.</div>

    <div v-if="pembinaOptions.length > 1" class="mb-2 d-flex align-items-center gap-2">
        <span class="small text-muted">Instansi pembina:</span>
        <select v-model="f.pembina_id" class="form-select form-select-sm w-auto" @change="router.get('/posisi-instansi', { pembina_id: f.pembina_id }, { replace: true })"><option v-for="p in pembinaOptions" :key="p.id" :value="p.id">{{ p.nama }}</option></select>
    </div>

    <SalinanBezetting :status="salinanBezetting" />
    <div v-if="ringkasan.foto" class="alert alert-light border small py-2 mb-2">
        <i class="fa fa-info-circle me-1"></i> {{ num(ringkasan.foto) }} dari {{ num(ringkasan.instansi) }} instansi belum punya data di Dashboard, sehingga memakai <b>bezetting saat rekomendasi</b> (bertanda <i class="fa fa-history"></i>), bukan kondisi sekarang.
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><StatCard label="Keterisian" :value="(ringkasan.minimal && ringkasan.persen !== null ? '≥ ' : '') + pct(ringkasan.persen)" icon="fa-pie-chart" :hint="`${num(ringkasan.terisi)} terisi dari patokan ${num(ringkasan.patokan)}`" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Kekurangan" :value="ringkasan.kurang" icon="fa-arrow-down" color="#d03b3b" :hint="`di ${num(ringkasan.keisian.kurang)} dari ${num(ringkasan.instansi)} instansi`" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Menunggu penetapan" :value="ringkasan.tahap.menunggu + ringkasan.tahap.sebagian" icon="fa-clock-o" color="#b77900" :hint="`instansi; ${num(ringkasan.tahap.ditetapkan)} sudah ditetapkan`" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Belum ada rekomendasi" :value="ringkasan.tahap.belum" icon="fa-minus-circle" color="#6b7280" hint="instansi" /></div>
    </div>

    <div class="card mb-2"><div class="card-body py-2 d-flex flex-wrap gap-2">
        <input v-model="f.q" class="form-control form-control-sm w-auto" placeholder="Cari instansi..." aria-label="Cari instansi" @keyup.enter="go">
        <select v-model="f.jabatan" class="form-select form-select-sm w-auto" aria-label="Jabatan" @change="go"><option value="">Semua jabatan</option><option v-for="j in jabatanOptions" :key="j" :value="j">{{ j }}</option></select>
        <select v-model="f.tahap" class="form-select form-select-sm w-auto" aria-label="Tahap" @change="go"><option value="">Semua tahap</option><option v-for="(t, k) in label.tahap" :key="k" :value="k">{{ t }}</option></select>
        <select v-model="f.keisian" class="form-select form-select-sm w-auto" aria-label="Keterisian" @change="go"><option value="">Semua keterisian</option><option v-for="(t, k) in label.keisian" :key="k" :value="k">{{ t }}</option></select>
        <select v-model="f.urut" class="form-select form-select-sm w-auto" aria-label="Urutan" @change="go"><option v-for="(t, k) in label.urut" :key="k" :value="k">Urut: {{ t }}</option></select>
        <button class="btn btn-sm btn-primary" aria-label="Cari" @click="go"><i class="fa fa-search"></i></button>
        <a :href="'/posisi-instansi/unduh?' + qs" class="btn btn-sm btn-success ms-auto"><i class="fa fa-file-excel-o me-1"></i> Excel</a>
    </div></div>

    <div class="card">
        <div class="table-responsive"><table class="table table-hover mb-0">
            <thead><tr><th>Instansi</th><th>Tahap</th><th class="num">Patokan</th><th class="num">Pejabat ada</th><th style="min-width: 130px">Terisi</th><th class="num">Kurang</th><th class="num">Lebih</th><th>Posisi</th><th></th></tr></thead>
            <tbody>
                <tr v-for="d in datas.data" :key="d.kunci">
                    <td>{{ d.nama }}<div v-if="d.pokja" class="small text-muted">{{ d.pokja }}</div><span v-if="!d.dipetakan" class="badge bg-warning text-dark" title="Nama ini belum dipetakan ke referensi instansi BKN, jadi belum dapat dicocokkan dengan Dashboard">belum dipetakan</span></td>
                    <td><LabelPosisi :nilai="d.tahap" :label="label.tahap" /></td>
                    <td class="num">{{ n(d.patokan) }}<div v-if="d.cadangan" class="small text-muted">{{ d.tahap === 'sebagian' ? 'sebagian rekom BKN' : 'rekom BKN' }}</div></td>
                    <td class="num">{{ ada(d) }} <i v-if="d.asal === 'foto' && d.bezetting !== null" class="fa fa-history text-muted" title="Bezetting saat rekomendasi, bukan kondisi sekarang"></i><div v-if="d.tanpa_patokan && d.patokan !== null" class="small text-muted" title="Pejabat pada jabatan yang belum punya patokan">{{ num(d.tanpa_patokan) }} tanpa patokan</div></td>
                    <td><template v-if="d.persen !== null">{{ d.minimal ? '≥ ' : '' }}{{ pct(d.persen) }}<div class="progress progress-thin mt-1"><div class="progress-bar" :class="barClass(d.persen)" :style="{ width: Math.min(100, d.persen) + '%' }"></div></div></template><span v-else class="text-muted">–</span></td>
                    <td class="num">{{ d.persen === null ? '–' : num(d.kurang) }}</td>
                    <td class="num">{{ d.persen === null ? '–' : num(d.lebih) }}</td>
                    <td><LabelPosisi :nilai="d.keisian" :label="label.keisian" /></td>
                    <td class="text-end"><Link :href="`/posisi-instansi/${d.kunci}?pembina_id=${pembinaId}`" class="btn btn-sm btn-light text-nowrap">Rincian <i class="fa fa-angle-right"></i></Link></td>
                </tr>
                <tr v-if="!datas.data.length"><td colspan="9" class="text-center text-muted py-4">Tidak ada data.</td></tr>
            </tbody>
        </table></div>
        <div class="card-body pt-2"><Pagination :links="datas.links" /></div>
    </div>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StatCard from '../../Components/StatCard.vue';
import SalinanBezetting from '../../Components/SalinanBezetting.vue';
import LabelPosisi from '../../Components/LabelPosisi.vue';
import Pagination from '../../Components/Pagination.vue';
import { barClass, minimal, num, pct } from '../../utils';

const props = defineProps({ datas: Object, ringkasan: Object, pembinaOptions: Array, pembinaId: Number, jabatanOptions: Array, label: Object, filters: Object, salinanBezetting: Object });
const f = reactive({ q: '', jabatan: '', tahap: '', keisian: '', urut: 'kurang', ...props.filters, pembina_id: props.pembinaId });
const isi = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v));
const go = () => router.get('/posisi-instansi', isi(f), { preserveState: true, replace: true });
const qs = computed(() => new URLSearchParams(isi({ ...props.filters, pembina_id: props.pembinaId })).toString());
const n = (v) => (v === null || v === undefined ? '–' : num(v));
const ada = (d) => (d.bezetting === null ? '–' : minimal(d.bezetting, d.minimal));
</script>
