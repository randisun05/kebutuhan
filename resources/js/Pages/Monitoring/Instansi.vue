<template>
    <Head :title="'Monitoring ' + instansi.nama" />

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <Link v-if="!isOperator" href="/monitoring" class="small"><i class="fa fa-angle-left"></i> Semua instansi</Link>
            <div class="page-title">{{ instansi.nama }}</div>
            <div class="page-subtitle">Breakdown kebutuhan vs existing per unit kerja. Angka "Total" sudah termasuk seluruh sub-unit di bawahnya.</div>
        </div>
        <LiveBadge :updated-at="updatedAt" @refresh="refresh" />
    </div>

    <div v-if="bolehAtur" class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2 small">
            <span class="fw-semibold"><i class="fa fa-sliders me-1"></i> Jalur kebutuhan:</span>
            <span class="badge" :class="instansi.jalur_kebutuhan === 'manual' ? 'bg-warning text-dark' : 'bg-primary'">{{ instansi.jalur_kebutuhan === 'manual' ? 'Manual dari existing' : 'Standar (ABK)' }}</span>
            <span class="text-muted me-auto">Kebutuhan sementara dipakai pada posisi yang belum punya ABK final.</span>
            <button v-if="batchTerakhir" class="btn btn-sm btn-outline-danger" @click="batalkanIsi(batchTerakhir)"><i class="fa fa-undo me-1"></i> Batalkan pengisian terakhir</button>
            <button class="btn btn-sm btn-outline-secondary" @click="isiDariExisting"><i class="fa fa-magic me-1"></i> Isi dari existing / formasi</button>
            <a class="btn btn-sm btn-outline-secondary" href="/kebutuhan-sementara/template"><i class="fa fa-download me-1"></i> Template Excel</a>
            <button class="btn btn-sm btn-outline-primary" @click="berkas.click()"><i class="fa fa-upload me-1"></i> Impor Excel</button>
            <input ref="berkas" type="file" accept=".xlsx,.xls,.csv" class="d-none" @change="imporExcel">
        </div>
    </div>

    <div v-if="menunggu.length" class="card mb-3 border-warning">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa fa-hourglass-half me-1"></i> {{ menunggu.length }} kebutuhan sementara menunggu persetujuan</span>
            <span class="d-flex gap-2">
                <button class="btn btn-sm btn-success" @click="setujui('setujui')">Setujui semua</button>
                <button class="btn btn-sm btn-outline-danger" @click="setujui('tolak')">Tolak semua</button>
            </span>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Unit</th><th>Jabatan</th><th class="num">Jumlah</th><th>Dasar</th><th></th></tr></thead>
            <tbody><tr v-for="m in menunggu" :key="m.id">
                <td>{{ m.unit_kerja?.nama }}</td><td>{{ m.jabatan?.nama }}</td><td class="num">{{ m.jumlah }}</td><td class="small text-muted">{{ m.dasar }}</td>
                <td class="text-end text-nowrap"><button class="btn btn-sm btn-light" @click="setujui('setujui', [m.id])">Setujui</button> <button class="btn btn-sm btn-light text-danger" @click="setujui('tolak', [m.id])">Tolak</button></td>
            </tr></tbody>
        </table></div>
    </div>

    <MonitoringFilter :filters="filters" :jenis-options="jenisOptions" :url="`/monitoring/instansi/${instansi.id}`" :instansi-id="instansi.id" />

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-2"><StatCard label="Kebutuhan" :value="summary.kebutuhan" icon="fa-bullseye" color="#2a78d6" :hint="summary.jumlah_jabatan + ' posisi'" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Existing" :value="summary.existing" icon="fa-users" color="#eb6834" :hint="'Pemenuhan ' + pct(summary.persentase)" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Kurang" :value="summary.kurang" icon="fa-arrow-down" color="#d03b3b" value-class="text-kurang" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Lebih (gemuk)" :value="summary.lebih" icon="fa-arrow-up" color="#b77900" value-class="text-lebih" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Jabatan kosong" :value="summary.jabatan_kosong" icon="fa-circle-o" color="#6b7280" /></div>
        <div class="col-6 col-xl-2"><StatCard label="Pensiun ≤ 5 th" :value="summary.pensiun" icon="fa-hourglass-half" color="#4a3aa7" /></div>
    </div>

    <div v-if="kesiapan && kesiapan.total" class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-3 small">
            <span class="fw-semibold"><i class="fa fa-calculator me-1"></i> Kesiapan ABK {{ kesiapan.persen }}%</span>
            <div class="progress progress-thin flex-grow-1" style="min-width: 120px; max-width: 260px"><div class="progress-bar" :class="kesiapan.persen >= 80 ? 'bg-success' : 'bg-warning'" :style="{ width: kesiapan.persen + '%' }"></div></div>
            <span class="text-muted">{{ kesiapan.mutakhir }} ABK mutakhir · {{ kesiapan.lama }} ABK lama (&lt; {{ kesiapan.min_tahun }}) · {{ kesiapan.sementara }} kebutuhan sementara · {{ kesiapan.belum }} belum ada dasar, dari {{ kesiapan.total }} posisi</span>
            <Link :href="`/anjab?instansi_id=${instansi.id}`" class="ms-auto">Kelola ABK <i class="fa fa-angle-right"></i></Link>
        </div>
    </div>

    <div v-if="bandingJf" class="card mb-3">
        <div class="card-header">Kebutuhan instansi vs bezetting Dashboard (tingkat instansi)</div>
        <div class="card-body py-2 small">
            <div v-if="bandingJf.status === 'tanpa_id'" class="text-muted">Instansi ini belum memiliki ID Instansi SIASN, sehingga tidak dapat dibandingkan dengan Dashboard.</div>
            <div v-else-if="bandingJf.status === 'belum_ada_data'" class="text-muted">Belum ada data bezetting dari Dashboard untuk instansi ini.</div>
            <div v-else-if="!bandingJf.baris.length" class="text-muted">Belum ada kebutuhan (rekomendasi) maupun bezetting JF untuk dibandingkan.</div>
            <template v-else>
                <div class="mb-2">
                    <span class="badge bg-danger me-1">{{ bandingJf.ringkas.kurang }} kurang</span>
                    <span class="badge bg-warning text-dark me-1">{{ bandingJf.ringkas.belum_pasti }} belum pasti</span>
                    <span class="badge bg-success me-1">{{ bandingJf.ringkas.cukup + bandingJf.ringkas.lebih }} cukup/lebih</span>
                    <span class="badge bg-secondary">{{ bandingJf.ringkas.tanpa_kebutuhan }} tanpa kebutuhan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-1">
                        <thead><tr><th>Jabatan</th><th>Jenjang</th><th class="text-end">Kebutuhan</th><th class="text-end">Bezetting Dashboard</th><th class="text-end">Selisih</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr v-for="(r, i) in bandingJf.baris" :key="i">
                                <td>{{ r.jabatan }}</td><td>{{ r.jenjang }}</td>
                                <td class="text-end">{{ r.kebutuhan === null ? '-' : num(r.kebutuhan) }}<div v-if="r.sumber" class="text-muted" style="font-size: .7rem">{{ r.sumber }}</div></td>
                                <td class="text-end">{{ sel({ jumlah: r.bezetting, minimal: r.minimal }) }}</td>
                                <td class="text-end">{{ r.selisih === null ? '-' : (r.selisih > 0 ? '+' : '') + num(r.selisih) }}</td>
                                <td><span class="badge" :class="{ kurang: 'bg-danger', belum_pasti: 'bg-warning text-dark', cukup: 'bg-success', lebih: 'bg-info text-dark', tanpa_kebutuhan: 'bg-secondary' }[r.status]">{{ { kurang: 'kurang', belum_pasti: 'belum pasti', cukup: 'cukup', lebih: 'lebih', tanpa_kebutuhan: 'tanpa kebutuhan' }[r.status] }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <div class="text-muted">Perbandingan per instansi, bukan per unit kerja, dan terpisah dari hitungan per unit di bawah. "&lt;5" berarti disamarkan Dashboard (bukan nol); "&ge;" berarti minimal, sehingga status "belum pasti" muncul bila kebutuhan melebihi angka yang diketahui.</div>
        </div>
    </div>

    <div v-if="bezettingDashboard" class="card mb-3">
        <div class="card-header">Bezetting JF dari Dashboard (agregat)</div>
        <div class="card-body py-2 small">
            <div v-if="!bezettingDashboard.ber_id" class="text-muted">Instansi ini belum memiliki ID Instansi SIASN, sehingga bezetting Dashboard tidak dapat dicocokkan.</div>
            <div v-else-if="!bezettingDashboard.jabatan.length" class="text-muted">Dashboard belum memiliki bezetting JF untuk instansi ini.</div>
            <div v-else class="table-responsive">
                <table class="table table-sm table-bordered mb-1">
                    <thead><tr><th>Jabatan fungsional</th><th v-for="(nama, kode) in bezettingDashboard.jenjang" :key="kode" class="text-end">{{ nama }}</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        <tr v-for="j in bezettingDashboard.jabatan" :key="j.nama">
                            <td>{{ j.nama }}</td>
                            <td v-for="(nama, kode) in bezettingDashboard.jenjang" :key="kode" class="text-end">{{ sel(j.sel[kode]) }}</td>
                            <td class="text-end fw-semibold">{{ sel({ jumlah: j.total, minimal: j.minimal }) }}</td>
                        </tr>
                    </tbody>
                    <tfoot><tr><th :colspan="Object.keys(bezettingDashboard.jenjang).length + 1">Total JF</th><th class="text-end">{{ sel({ jumlah: bezettingDashboard.total, minimal: bezettingDashboard.minimal }) }}</th></tr></tfoot>
                </table>
            </div>
            <div class="text-muted">"&lt;5" berarti jumlahnya disamarkan Dashboard (kurang dari 5 orang) dan tidak dihitung sebagai nol; tanda "&ge;" berarti total minimal. Hanya angka agregat, tidak masuk hitungan kebutuhan. Daftar pegawai dan perhitungan pensiun per orang belum tersedia dari sumber ini. Disalin {{ waktu(bezettingDashboard.disalin) }}.</div>
        </div>
    </div>

    <div v-if="pensiunDashboard && pensiunDashboard.ber_id && pensiunDashboard.jabatan.length" class="card mb-3">
        <div class="card-header">Proyeksi pensiun JF dari Dashboard (agregat)</div>
        <div class="card-body py-2 small">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-1">
                    <thead><tr><th>Jabatan fungsional</th><th v-for="t in pensiunDashboard.tahun" :key="t" class="text-end">{{ t }}</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        <tr v-for="j in pensiunDashboard.jabatan" :key="j.nama">
                            <td>{{ j.nama }}</td>
                            <td v-for="t in pensiunDashboard.tahun" :key="t" class="text-end">{{ sel(j.sel[t]) }}</td>
                            <td class="text-end fw-semibold">{{ sel({ jumlah: j.total, minimal: j.minimal }) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="text-muted">Jumlah JF yang pensiun per tahun menurut Dashboard. "&lt;5" berarti disamarkan (kurang dari 5 orang), bukan nol; "&ge;" berarti minimal. Disalin {{ waktu(pensiunDashboard.disalin) }}.</div>
        </div>
    </div>

    <div v-if="rekapDashboard" class="card mb-3">
        <div class="card-header">Uji kompetensi dan pembinaan (dari Dashboard)</div>
        <div class="card-body py-2 small">
            <div v-if="!rekapDashboard.ber_id" class="text-muted">Instansi ini belum memiliki ID Instansi SIASN, sehingga rekap dari Dashboard tidak dapat dicocokkan. Administrator mengisinya di menu Instansi.</div>
            <div v-else-if="!rekapDashboard.data" class="text-muted">Dashboard belum memiliki catatan uji kompetensi atau pembinaan untuk instansi ini.</div>
            <div v-else class="row g-2">
                <div class="col-md-6">
                    <span class="fw-semibold">Uji kompetensi:</span>
                    <span v-if="rekapDashboard.data.ukom"> {{ num(rekapDashboard.data.ukom.hadir) }} hadir, {{ num(rekapDashboard.data.ukom.lulus) }} lulus<span v-if="rekapDashboard.data.ukom.tingkat !== null"> ({{ pct(rekapDashboard.data.ukom.tingkat) }})</span>, {{ rekapDashboard.data.ukom.periode }} periode</span>
                    <span v-else class="text-muted"> belum ada catatan</span>
                </div>
                <div class="col-md-6">
                    <span class="fw-semibold">Pembinaan:</span>
                    <span v-if="rekapDashboard.data.pembinaan"> {{ num(rekapDashboard.data.pembinaan.kegiatan) }} kegiatan, {{ num(rekapDashboard.data.pembinaan.peserta) }} peserta hadir, {{ num(rekapDashboard.data.pembinaan.konsultasi) }} konsultasi<span v-if="rekapDashboard.data.pembinaan.terakhir">; terakhir {{ tanggal(rekapDashboard.data.pembinaan.terakhir) }}</span></span>
                    <span v-else class="text-muted"> belum ada catatan</span>
                </div>
            </div>
            <div class="text-muted mt-1">Informasi saja, tidak masuk hitungan kebutuhan.<span v-if="rekapDashboard.disalin.pembinaan || rekapDashboard.disalin.ukom"> Disalin {{ waktu(rekapDashboard.disalin.pembinaan || rekapDashboard.disalin.ukom) }}.</span></div>
        </div>
    </div>

    <div v-if="$page.props.ai" class="card mb-3 border-info">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa fa-magic text-info me-1"></i> Analisis AI</span>
            <button class="btn btn-sm btn-info text-white" :disabled="ai.proses" @click="analisis">
                <i class="fa" :class="ai.proses ? 'fa-spinner fa-spin' : 'fa-magic'"></i> {{ ai.proses ? 'Menganalisis…' : (ai.html ? 'Buat ulang' : 'Buat analisis') }}
            </button>
        </div>
        <div v-if="ai.html || ai.error" class="card-body">
            <div v-if="ai.error" class="alert alert-warning mb-0">{{ ai.error }}</div>
            <div v-else class="ai-hasil" v-html="ai.html"></div>
            <div v-if="ai.html" class="small text-muted mt-2">{{ infoRiwayat(ai.riwayat) }} Dibuat AI dari angka monitoring; gunakan sebagai bahan pertimbangan, bukan keputusan.</div>
        </div>
        <div v-else class="card-body small text-muted py-2">Ringkasan kondisi, masalah utama, dan rekomendasi tindakan dari data monitoring instansi ini.</div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Kurang vs Lebih per Unit Kerja (unit sendiri)</div>
                <div class="card-body">
                    <BarChart horizontal stacked :height="Math.max(260, chartUnits.length * 26)" :labels="chartUnits.map(u => u.nama)" :datasets="[
                        { label: 'Kurang', data: chartUnits.map(u => -u.own.kurang), color: COLORS.kurang },
                        { label: 'Lebih', data: chartUnits.map(u => u.own.lebih), color: COLORS.lebih },
                    ]" />
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">Per Jenis Jabatan</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Jenis</th><th class="num">Kebutuhan</th><th class="num">Existing</th><th class="num">Kurang</th><th class="num">Lebih</th><th>Kondisi</th></tr></thead>
                        <tbody>
                            <tr v-for="j in perJenis" :key="j.jenis">
                                <td>{{ j.label }}</td>
                                <td class="num">{{ num(j.kebutuhan) }}</td>
                                <td class="num">{{ num(j.existing) }}</td>
                                <td class="num text-kurang">{{ num(j.kurang) }}</td>
                                <td class="num text-lebih">{{ num(j.lebih) }}</td>
                                <td><Kondisi :status="j.kondisi" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Rekap per Unit Kerja</span>
            <div class="btn-group btn-group-sm">
                <button class="btn" :class="mode === 'total' ? 'btn-primary' : 'btn-outline-primary'" @click="mode = 'total'">Total (incl. sub-unit)</button>
                <button class="btn" :class="mode === 'own' ? 'btn-primary' : 'btn-outline-primary'" @click="mode = 'own'">Unit sendiri</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="col-unit">Unit Kerja</th><th>Eselon</th><th class="num">Posisi</th><th class="num">Kebutuhan</th><th class="num">Existing</th>
                        <th class="num">Selisih</th><th class="num">Kurang</th><th class="num">Lebih</th><th class="num">Kosong</th>
                        <th class="num">Pensiun ≤5th</th><th class="num">Formasi</th><th>Pemenuhan</th><th>Kondisi</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="u in units" :key="u.id">
                        <td class="col-unit" :class="'unit-depth-' + Math.min(u.depth, 3)">
                            <i class="fa me-1 text-muted" :class="u.has_children ? 'fa-folder-open-o' : 'fa-file-o'"></i>
                            <Link :href="`/monitoring/unit/${u.id}`">{{ u.nama }}</Link>
                        </td>
                        <td>{{ u.eselon || '-' }}</td>
                        <td class="num">{{ num(u[mode].jumlah_jabatan) }}</td>
                        <td class="num">{{ num(u[mode].kebutuhan) }}</td>
                        <td class="num">{{ num(u[mode].existing) }}</td>
                        <td class="num fw-semibold" :class="u[mode].selisih < 0 ? 'text-kurang' : (u[mode].selisih > 0 ? 'text-lebih' : '')">{{ u[mode].selisih > 0 ? '+' : '' }}{{ num(u[mode].selisih) }}</td>
                        <td class="num text-kurang">{{ num(u[mode].kurang) }}</td>
                        <td class="num text-lebih">{{ num(u[mode].lebih) }}</td>
                        <td class="num">{{ num(u[mode].jabatan_kosong) }}</td>
                        <td class="num">{{ num(u[mode].pensiun) }}</td>
                        <td class="num">{{ num(u[mode].formasi) }}</td>
                        <td style="min-width: 100px">
                            <div class="small">{{ pct(u[mode].persentase) }}</div>
                            <div class="progress progress-thin"><div class="progress-bar" :class="barClass(u[mode].persentase)" :style="{ width: Math.min(u[mode].persentase || 0, 100) + '%' }"></div></div>
                        </td>
                        <td><Kondisi :status="u[mode].kondisi" /></td>
                        <td><Link :href="`/monitoring/unit/${u.id}`" class="btn btn-sm btn-light" title="Rincian per jabatan"><i class="fa fa-list"></i></Link></td>
                    </tr>
                    <tr v-if="!units.length"><td colspan="14" class="text-center text-muted py-4">Belum ada unit kerja.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';
import { isiMassal, batalkanIsi } from '../../kebutuhanSementara';
import { Head, Link, router, usePage, usePoll } from '@inertiajs/vue3';
import StatCard from '../../Components/StatCard.vue';
import BarChart from '../../Components/BarChart.vue';
import Kondisi from '../../Components/Kondisi.vue';
import LiveBadge from '../../Components/LiveBadge.vue';
import MonitoringFilter from '../../Components/MonitoringFilter.vue';
import { infoRiwayat } from '../../ai';
import { num, pct, tanggal, waktu, barClass, COLORS } from '../../utils';

const props = defineProps({ instansi: Object, filters: Object, jenisOptions: Array, summary: Object, units: Array, perJenis: Array, updatedAt: String, analisisAi: Object, kesiapan: Object, bolehAtur: Boolean, rekapDashboard: Object, bezettingDashboard: Object, bandingJf: Object, pensiunDashboard: Object, batchTerakhir: Object, menunggu: { type: Array, default: () => [] } });

// sel agregat Dashboard: disamarkan tampil "<5", sebagian disamarkan tampil "≥N"
const sel = (c) => (!c ? '-' : c.minimal ? (c.jumlah > 0 ? `≥${num(c.jumlah)}` : '<5') : num(c.jumlah));
const mode = ref('total');
const berkas = ref(null);

const isiDariExisting = () => isiMassal({ instansiId: props.instansi.id, target: 'seluruh instansi ' + props.instansi.nama });
const setujui = (aksi, ids = []) => router.post('/kebutuhan-sementara/persetujuan', { instansi_id: props.instansi.id, aksi, ids }, { preserveScroll: true });
const imporExcel = (e) => {
    const file = e.target.files[0];
    if (file) router.post('/kebutuhan-sementara/import', { instansi_id: props.instansi.id, file }, { forceFormData: true, preserveScroll: true });
    e.target.value = '';
};
const isOperator = computed(() => usePage().props.auth.user.role === 'operator_instansi');
const chartUnits = computed(() => props.units.filter((u) => u.own.kurang || u.own.lebih));

// analisis tersimpan tampil langsung; AI hanya dipanggil saat "Buat analisis"/"Buat ulang"
const ai = reactive({ proses: false, html: props.analisisAi?.html || '', riwayat: props.analisisAi?.riwayat || null, error: '' });
// filter berubah: tampilkan analisis tersimpan untuk filter tersebut
watch(() => props.analisisAi, (v) => Object.assign(ai, { html: v?.html || '', riwayat: v?.riwayat || null, error: '' }));
const analisis = async () => {
    Object.assign(ai, { proses: true, error: '' });
    try {
        const { data } = await axios.post(`/ai/monitoring/${props.instansi.id}`, { jenis: props.filters.jenis, q: props.filters.q, baru: !!ai.html });
        Object.assign(ai, { html: data.html, riwayat: data.riwayat });
    } catch (e) {
        ai.error = e.response?.data?.message || 'Analisis AI gagal. Silakan coba lagi.';
    } finally {
        ai.proses = false;
    }
};

const LIVE = ['summary', 'units', 'perJenis', 'updatedAt'];
usePoll(30000, { only: LIVE });
const refresh = () => router.reload({ only: LIVE });
</script>
