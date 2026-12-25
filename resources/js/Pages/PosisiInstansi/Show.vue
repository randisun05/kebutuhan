<template>
    <Head :title="'Posisi ' + data.nama" />
    <Link href="/posisi-instansi" class="small"><i class="fa fa-angle-left"></i> Semua instansi</Link>
    <div class="page-title">{{ data.nama }}</div>
    <div class="page-subtitle"><LabelPosisi :nilai="data.tahap" :label="label.tahap" /> <LabelPosisi :nilai="data.keisian" :label="label.keisian" /><span v-if="data.pokja"> · {{ data.pokja }}</span></div>

    <SalinanBezetting :status="salinanBezetting" />
    <div v-if="!data.dipetakan" class="alert alert-warning small py-2">Nama instansi ini belum dipetakan ke referensi instansi BKN (menu Alias Instansi), jadi pejabat yang ada sekarang belum dapat dicocokkan.</div>
    <div v-if="data.asal === 'foto'" class="alert alert-light border small py-2"><i class="fa fa-history me-1"></i> Dashboard belum punya data instansi ini. Kolom <b>Ada</b> memakai bezetting saat rekomendasi, bukan kondisi sekarang.</div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><StatCard label="Patokan" :value="data.patokan" icon="fa-flag" :hint="data.cadangan ? 'ada yang memakai rekomendasi BKN' : ''" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Pejabat ada" :value="ada(data)" icon="fa-users" color="#eb6834" :hint="data.tanpa_patokan ? num(data.tanpa_patokan) + ' pada jabatan tanpa patokan' : ''" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Keterisian" :value="(data.minimal && data.persen !== null ? '≥ ' : '') + pct(data.persen)" icon="fa-pie-chart" color="#0ca30c" /></div>
        <div class="col-6 col-xl-3"><StatCard label="Kekurangan" :value="data.persen === null ? null : data.kurang" icon="fa-arrow-down" color="#d03b3b" :hint="data.belum_pasti ? 'sebagian belum pasti (angka disamarkan)' : ''" /></div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Per jabatan dan jenjang</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Jabatan / jenjang</th><th>Tahap dan patokan</th><th class="num">Patokan</th><th class="num">Ada</th><th class="num">Kurang</th><th class="num">Lebih</th><th>Posisi</th></tr></thead>
            <tbody v-for="j in data.jabatan" :key="j.nama">
                <tr class="fw-semibold table-light">
                    <td>{{ j.nama }}</td>
                    <td class="small fw-normal"><LabelPosisi :nilai="j.tahap" :label="label.tahap" /> {{ j.sumber || (j.status_rekom ? 'status: ' + j.status_rekom : '') }}<span v-if="j.tahap === 'ditetapkan' && !j.utama"> (angka penetapan belum diisi)</span>
                        <Link v-if="j.rekomendasi_id" :href="`/rekomendasi-jf/${j.rekomendasi_id}`" class="ms-1">surat dan riwayat</Link></td>
                    <td class="num">{{ n(j.patokan) }}</td><td class="num">{{ ada(j) }}</td>
                    <td class="num">{{ ukur(j) ? num(j.kurang) : '–' }}</td><td class="num">{{ ukur(j) ? num(j.lebih) : '–' }}</td>
                    <td><LabelPosisi :nilai="j.keisian" :label="label.keisian" /></td>
                </tr>
                <tr v-for="r in j.jenjang" :key="r.jenjang">
                    <td class="ps-4">{{ r.jenjang }}</td><td></td><td class="num">{{ n(r.patokan) }}</td><td class="num">{{ ada(r) }}</td>
                    <td class="num">{{ ukur(r) ? (r.belum_pasti ? '?' : num(r.kurang)) : '–' }}</td><td class="num">{{ ukur(r) ? num(r.lebih) : '–' }}</td><td></td>
                </tr>
            </tbody>
        </table></div>
        <div class="card-body py-2 small text-muted">Kelebihan di satu jenjang tidak menutup kekurangan di jenjang lain. Tanda "–" berarti belum ada data, bukan nol. "Disamarkan" berarti Dashboard menyembunyikan angka kecil; kekurangannya ditulis "?" karena belum pasti.</div>
    </div>

    <div v-if="riwayat" class="card mb-3">
        <div class="card-header">Perubahan jumlah pejabat, 12 bulan terakhir</div>
        <div class="card-body"><LineChart :labels="riwayat.label" :datasets="[{ label: 'Pejabat ada (akhir bulan)', data: riwayat.nilai, color: COLORS.existing }]" :height="240" />
            <div class="small text-muted mt-1">Dari riwayat salinan Dashboard. Bulan sebelum salinan pertama kosong; angka yang disamarkan tidak ikut dihitung.</div></div>
    </div>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import StatCard from '../../Components/StatCard.vue';
import SalinanBezetting from '../../Components/SalinanBezetting.vue';
import LabelPosisi from '../../Components/LabelPosisi.vue';
import LineChart from '../../Components/LineChart.vue';
import { COLORS, minimal, num, pct } from '../../utils';

defineProps({ data: Object, riwayat: Object, pembinaId: Number, label: Object, salinanBezetting: Object });
const n = (v) => (v === null || v === undefined ? '–' : num(v));
const ada = (d) => (d.bezetting === null ? '–' : minimal(d.bezetting, d.minimal));
const ukur = (r) => r.patokan !== null && r.bezetting !== null;
</script>
