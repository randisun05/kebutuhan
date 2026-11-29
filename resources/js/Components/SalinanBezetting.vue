<template>
    <!-- Umur dan kesehatan salinan bezetting dari API Dashboard (data disalin terjadwal, bukan dibaca langsung) -->
    <div v-if="status" :class="['small', masalah ? 'alert alert-warning py-2 mb-2' : 'text-muted mb-2']">
        <i class="fa fa-database me-1"></i>
        <template v-if="status.berhasil">
            Bezetting dari Dashboard<span v-if="rinci"> ({{ status.pembina }})</span>: salinan data per <b>{{ tanggal(status.tanggal_data) }}</b>, ditarik {{ waktu(status.berhasil) }}.
        </template>
        <template v-else>Bezetting dari Dashboard<span v-if="rinci"> ({{ status.pembina }})</span> belum pernah berhasil ditarik.</template>
        <span v-if="status.berhasil && status.usang"> Salinan berumur {{ status.umur_hari }} hari; angkanya bisa sudah berbeda dengan Dashboard.</span>
        <span v-if="status.gagal"> Tarikan terakhir gagal ({{ waktu(status.gagal.waktu) }}): {{ status.gagal.pesan }}</span>
        <template v-if="rinci && status.berhasil">
            <div class="mt-1">Tarikan terakhir: {{ status.dinolkan }} angka dinolkan karena tidak ada lagi di Dashboard, {{ status.tak_cocok }} baris tak cocok.
                <span v-if="!status.selisih.length" class="text-success">Total salinan sama dengan total Dashboard untuk setiap jabatan × jenjang.</span>
                <span v-else class="text-danger">Total salinan berbeda dengan Dashboard pada {{ status.selisih.length }} jabatan × jenjang:</span>
            </div>
            <table v-if="status.selisih.length" class="table table-sm mt-1 mb-0 w-auto">
                <thead><tr><th>Jabatan</th><th>Jenjang</th><th class="text-end">Dashboard</th><th class="text-end">Salinan</th><th class="text-end">Selisih</th></tr></thead>
                <tbody><tr v-for="s in status.selisih" :key="s.jabatan + s.jenjang"><td>{{ s.jabatan }}</td><td>{{ s.jenjang }}</td><td class="text-end">{{ num(s.dashboard) }}</td><td class="text-end">{{ num(s.salinan) }}</td><td class="text-end">{{ num(s.selisih) }}</td></tr></tbody>
            </table>
        </template>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { num, tanggal, waktu } from '../utils';

const props = defineProps({ status: Object, rinci: Boolean });
const masalah = computed(() => props.status && (props.status.usang || props.status.gagal || (props.rinci && props.status.selisih?.length)));
</script>
