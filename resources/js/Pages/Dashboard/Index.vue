<template>
    <Head title="Dashboard" />

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <div class="page-title">Dashboard Monitoring Kebutuhan ASN</div>
            <div class="page-subtitle">Perbandingan kebutuhan hasil ABK (final) dengan pegawai existing, serta progres usulan hingga penetapan.</div>
        </div>
        <LiveBadge :updated-at="updatedAt" @refresh="refresh" />
    </div>

    <div class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
            <i class="fa fa-filter text-muted"></i>
            <select v-if="instansiOptions.length > 1" v-model="filter.instansi_id" class="form-select form-select-sm w-auto" @change="apply">
                <option value="">Semua instansi</option>
                <option v-for="i in instansiOptions" :key="i.id" :value="i.id">{{ i.nama }}</option>
            </select>
            <select v-model="filter.jenis" class="form-select form-select-sm w-auto" @change="apply">
                <option value="">Semua jenis jabatan</option>
                <option v-for="j in jenisOptions" :key="j.value" :value="j.value">{{ j.label }}</option>
            </select>
        </div>
    </div>

    <div v-if="bandingJf" class="card mb-3">
        <div class="card-header"><i class="fa fa-balance-scale me-1"></i> Kebutuhan instansi vs bezetting Dashboard</div>
        <div class="card-body py-2 small">
            <div v-if="!bandingJf.instansi" class="text-muted">Belum ada instansi yang kebutuhannya (rekomendasi) dapat dibandingkan dengan Dashboard.</div>
            <template v-else>
                <span class="badge bg-danger me-1">{{ bandingJf.kurang }} instansi kurang</span>
                <span class="badge bg-warning text-dark me-1">{{ bandingJf.belum_pasti }} belum pasti</span>
                <span class="badge bg-secondary">{{ bandingJf.belum_ada_data }} belum ada data Dashboard</span>
                <span class="text-muted ms-1">dari {{ bandingJf.instansi }} instansi. Tingkat instansi; sel disamarkan (&lt;5) tidak dihitung sebagai nol.</span>
            </template>
        </div>
    </div>

    <div v-if="ekosistem" class="card mb-3">
        <div class="card-header"><i class="fa fa-link me-1"></i> Dari ekosistem (Dashboard PUSBIN)<span v-if="ekosistem.lingkup === 'instansi'"> · {{ ekosistem.nama }}</span></div>
        <div class="card-body py-2 small">
            <div v-if="!ekosistem.rekap" class="text-muted">
                <template v-if="ekosistem.lingkup === 'instansi'">Rekap ujikom dan pembinaan dari Dashboard belum tersedia untuk instansi ini.</template>
                <template v-else>Rekap ujikom dan pembinaan dari Dashboard belum pernah disalin.</template>
            </div>
            <div v-else-if="ekosistem.lingkup === 'instansi' && !ekosistem.rekap.ber_id" class="text-muted">Instansi ini belum memiliki ID Instansi SIASN, sehingga rekap Dashboard tidak dapat dicocokkan.</div>
            <div v-else-if="ekosistem.lingkup === 'instansi' && !ekosistem.rekap.data" class="text-muted">Dashboard belum memiliki catatan ujikom atau pembinaan untuk instansi ini.</div>
            <div v-else class="row g-2">
                <template v-for="r in [ekosistem.lingkup === 'instansi' ? ekosistem.rekap.data : ekosistem.rekap]" :key="1">
                    <div class="col-md-6"><span class="fw-semibold">Uji kompetensi:</span>
                        <span v-if="r.ukom"> {{ minimal(r.ukom.hadir, r.ukom.minimal) }} hadir, {{ minimal(r.ukom.lulus, r.ukom.minimal) }} lulus<span v-if="r.ukom.tingkat !== null"> ({{ pct(r.ukom.tingkat) }})</span>, {{ r.ukom.periode }} periode<span v-if="r.ukom.instansi"> · {{ r.ukom.instansi }} instansi</span></span>
                        <span v-else class="text-muted"> belum ada catatan</span></div>
                    <div class="col-md-6"><span class="fw-semibold">Pembinaan:</span>
                        <span v-if="r.pembinaan"> {{ minimal(r.pembinaan.kegiatan, r.pembinaan.minimal) }} kegiatan, {{ minimal(r.pembinaan.peserta, r.pembinaan.minimal) }} peserta hadir, {{ minimal(r.pembinaan.konsultasi, r.pembinaan.minimal) }} konsultasi<span v-if="r.pembinaan.instansi"> · {{ r.pembinaan.instansi }} instansi</span></span>
                        <span v-else class="text-muted"> belum ada catatan</span></div>
                </template>
            </div>
            <div v-if="ekosistem.rekap" class="text-muted mt-1">Informasi saja, tidak masuk hitungan kebutuhan. Disalin {{ waktu(ekosistem.rekap.disalin.pembinaan || ekosistem.rekap.disalin.ukom) }}.</div>
        </div>
    </div>

    <div v-if="peringatanTerbaru.length" class="card mb-3 border-danger">
        <div class="card-header d-flex justify-content-between text-danger">
            <span><i class="fa fa-exclamation-triangle me-1"></i> Peringatan penting</span>
            <Link href="/peringatan" class="small">Semua peringatan <i class="fa fa-angle-right"></i></Link>
        </div>
        <ul class="list-group list-group-flush small">
            <li v-for="p in peringatanTerbaru" :key="p.id" class="list-group-item d-flex justify-content-between gap-2">
                <span><span class="badge me-1" :style="{ background: p.tingkat === 'kritis' ? '#d03b3b' : '#ec835a' }">{{ p.tingkat.toUpperCase() }}</span><b>{{ p.judul }}</b> — {{ p.pesan }}</span>
                <Link v-if="p.url" :href="p.url" class="text-nowrap">Buka <i class="fa fa-angle-right"></i></Link>
            </li>
        </ul>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-2"><StatCard label="Kebutuhan (ABK)" :value="summary.kebutuhan" icon="fa-bullseye" color="#2a78d6" :hint="summary.jumlah_jabatan + ' posisi jabatan'" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Existing" :value="summary.existing" icon="fa-users" color="#eb6834" :hint="'Pemenuhan ' + pct(summary.persentase)" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Kekurangan" :value="summary.kurang" icon="fa-arrow-down" color="#d03b3b" value-class="text-kurang" :hint="summary.jabatan_kurang + ' posisi kurang'" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Kelebihan (gemuk)" :value="summary.lebih" icon="fa-arrow-up" color="#b77900" value-class="text-lebih" :hint="summary.jabatan_lebih + ' posisi lebih'" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Jabatan kosong" :value="summary.jabatan_kosong" icon="fa-circle-o" color="#6b7280" hint="Dibutuhkan, belum terisi" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Pensiun ≤ 5 th" :value="summary.pensiun" icon="fa-hourglass-half" color="#4a3aa7" :hint="'Formasi ditetapkan: ' + num(summary.formasi)" /></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>Kebutuhan vs Existing per Instansi</span>
                    <Link href="/monitoring" class="small">Detail <i class="fa fa-angle-right"></i></Link>
                </div>
                <div class="card-body">
                    <BarChart :labels="perInstansi.map(r => r.nama)" :datasets="[
                        { label: 'Kebutuhan (ABK)', data: perInstansi.map(r => r.kebutuhan), color: COLORS.kebutuhan },
                        { label: 'Existing', data: perInstansi.map(r => r.existing), color: COLORS.existing },
                    ]" />
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>Progres Usulan Kebutuhan</span>
                    <Link href="/usulan" class="small">Lihat <i class="fa fa-angle-right"></i></Link>
                </div>
                <ul class="list-group list-group-flush">
                    <li v-for="u in usulan" :key="u.status" class="list-group-item d-flex justify-content-between align-items-center">
                        <Link :href="`/usulan?status=${u.status}`" class="text-decoration-none text-reset">
                            <span class="badge me-2" :class="'bg-' + u.color">&nbsp;</span>{{ u.label }}
                        </Link>
                        <span class="fw-semibold num">{{ num(u.jumlah) }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Instansi dengan ketidakseimbangan terbesar</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Instansi</th><th class="num">Kebutuhan</th><th class="num">Existing</th><th class="num">Kurang</th><th class="num">Lebih</th><th>Pemenuhan</th><th>Kondisi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="r in perInstansi.slice(0, 10)" :key="r.id">
                                <td><Link :href="`/monitoring/instansi/${r.id}`">{{ r.nama }}</Link></td>
                                <td class="num">{{ num(r.kebutuhan) }}</td>
                                <td class="num">{{ num(r.existing) }}</td>
                                <td class="num text-kurang">{{ num(r.kurang) }}</td>
                                <td class="num text-lebih">{{ num(r.lebih) }}</td>
                                <td style="min-width: 110px">
                                    <div class="small">{{ pct(r.persentase) }}</div>
                                    <div class="progress progress-thin"><div class="progress-bar" :class="barClass(r.persentase)" :style="{ width: Math.min(r.persentase || 0, 100) + '%' }"></div></div>
                                </td>
                                <td><Kondisi :status="r.kondisi" /></td>
                            </tr>
                            <tr v-if="!perInstansi.length"><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header">Kurang vs Lebih per Jenis Jabatan</div>
                <div class="card-body">
                    <BarChart horizontal stacked :height="260" :labels="perJenis.map(r => r.label)" :datasets="[
                        { label: 'Kurang', data: perJenis.map(r => -r.kurang), color: COLORS.kurang },
                        { label: 'Lebih', data: perJenis.map(r => r.lebih), color: COLORS.lebih },
                    ]" />
                </div>
            </div>
            <div class="card">
                <div class="card-header">Penetapan terbaru</div>
                <ul class="list-group list-group-flush">
                    <li v-for="p in penetapanTerbaru" :key="p.id" class="list-group-item">
                        <Link :href="`/penetapan/${p.id}`" class="fw-semibold">{{ p.nomor_sk }}</Link>
                        <div class="small text-muted">{{ p.instansi?.nama }} · {{ tanggal(p.tanggal_sk) }} · {{ num(p.total_ditetapkan) }} formasi</div>
                    </li>
                    <li v-if="!penetapanTerbaru.length" class="list-group-item text-muted small">Belum ada penetapan.</li>
                </ul>
            </div>
        </div>
    </div>
</template>

<script setup>
import { reactive } from 'vue';
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import StatCard from '../../Components/StatCard.vue';
import BarChart from '../../Components/BarChart.vue';
import Kondisi from '../../Components/Kondisi.vue';
import LiveBadge from '../../Components/LiveBadge.vue';
import { minimal, num, pct, tanggal, waktu, barClass, COLORS } from '../../utils';

const props = defineProps({
    filters: Object, instansiOptions: Array, jenisOptions: Array, summary: Object,
    perInstansi: Array, perJenis: Array, usulan: Array, penetapanTerbaru: Array, peringatanTerbaru: Array, updatedAt: String, ekosistem: Object, bandingJf: Object,
});

const LIVE = ['summary', 'perInstansi', 'perJenis', 'usulan', 'penetapanTerbaru', 'peringatanTerbaru', 'updatedAt', 'inbox', 'peringatan'];
usePoll(30000, { only: LIVE });

const filter = reactive({ instansi_id: props.filters.instansi_id || '', jenis: props.filters.jenis || '' });
const apply = () => router.get('/dashboard', Object.fromEntries(Object.entries(filter).filter(([, v]) => v)), { preserveState: true, replace: true });
const refresh = () => router.reload({ only: LIVE });
</script>
