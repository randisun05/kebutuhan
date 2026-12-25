<template>
    <Head title="Padanan Unit SIASN" />
    <div class="page-title mb-1">Padanan Unit SIASN</div>
    <div class="page-subtitle mb-3">Memasangkan unit kerja menurut Dashboard (kunci ID instansi + ID unit SIASN) dengan unit kerja di SIMONKEB. Usulan dari kemiripan nama hanya saran; Anda yang menyetujui. Unit yang belum dipadankan tidak ikut hitungan eksisting.</div>

    <div class="card mb-3"><div class="card-body py-2">
        <select v-model="idInstansi" class="form-select form-select-sm w-auto" :disabled="instansiOptions.length < 2" @change="router.get('/padanan-unit', { instansi_id: idInstansi }, { preserveState: false })">
            <option value="">- pilih instansi -</option>
            <option v-for="i in instansiOptions" :key="i.id" :value="i.id">{{ i.nama }}</option>
        </select>
    </div></div>

    <div v-if="!instansi" class="alert alert-info">Pilih instansi.</div>
    <div v-else-if="!instansi.siasn_instansi_id" class="alert alert-warning">Instansi ini belum punya ID Instansi SIASN (menu Instansi).</div>
    <div v-else-if="!ringkas || !ringkas.unit_dashboard" class="alert alert-warning">Belum ada salinan agregat unit dari Dashboard untuk instansi ini. Jalankan <code>php artisan integrasi:tarik-unit --instansi={{ instansi.id }}</code> atau tunggu penarikan malam.</div>
    <template v-else>
        <div class="alert alert-light border small">
            <b>{{ ringkas.unit_dashboard }}</b> unit di Dashboard; <b>{{ ringkas.belum_dipadankan }}</b> belum dipadankan (<b>{{ ringkas.jumlah_belum }}</b> JF belum terhitung ke unit KEB).
            <span v-if="ringkas.tanpa_unit_kerja"> Ada <b>{{ ringkas.tanpa_unit_kerja }}</b> JF tanpa unit kerja di Dashboard, tidak dapat dipadankan.</span>
            Disalin: {{ waktu(ringkas.disalin) }}.
        </div>
        <div class="card"><div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Unit di Dashboard</th><th class="text-end">JF</th><th>Unit kerja KEB</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="r in unorList" :key="r.unor_id">
                        <td>{{ r.nama || '(tanpa nama)' }}<div class="small text-muted font-monospace">{{ r.unor_id }}</div></td>
                        <td class="text-end">{{ r.jumlah }}</td>
                        <td>
                            <select v-model="pilihan[r.unor_id]" class="form-select form-select-sm">
                                <option :value="null">belum dipadankan</option>
                                <option v-for="u in unitOptions" :key="u.id" :value="u.id">{{ u.nama }}</option>
                            </select>
                            <div v-if="r.usulan && !r.unit_kerja_id && pilihan[r.unor_id] !== r.usulan" class="small mt-1">
                                Usulan (nama mirip): {{ namaUnit(r.usulan) }}
                                <a href="#" class="ms-1" @click.prevent="pilihan[r.unor_id] = r.usulan">pakai usulan</a>
                            </div>
                        </td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-primary" :disabled="pilihan[r.unor_id] === r.unit_kerja_id" @click="simpan(r)">Simpan</button>
                            <span v-if="r.unit_kerja_id" class="badge bg-success ms-1">dipadankan</span>
                            <span v-else class="badge bg-warning text-dark ms-1">belum dipadankan</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div></div>
    </template>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { waktu } from '../../utils';

const props = defineProps({ instansiOptions: Array, instansi: Object, unorList: Array, ringkas: Object, unitOptions: Array });
const idInstansi = ref(props.instansi?.id || '');
const pilihan = reactive(Object.fromEntries(props.unorList.map((r) => [r.unor_id, r.unit_kerja_id])));
const namaUnit = (id) => props.unitOptions.find((u) => u.id === id)?.nama || '';
const simpan = (r) => router.put('/padanan-unit', { instansi_id: props.instansi.id, unor_id: r.unor_id, unit_kerja_id: pilihan[r.unor_id] }, { preserveScroll: true });
</script>
