<template>
    <Head title="Status Integrasi" />
    <div class="container-fluid mb-5 mt-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h1 class="h5 mb-1">Status Integrasi</h1>
                <p class="text-muted small mb-0">Keadaan pertukaran data SIMONKEB dengan Dashboard PUSBIN, dalam bahasa biasa.</p>
            </div>
            <Link href="/integrasi/lanjutan" class="btn btn-sm btn-outline-secondary"><i class="fa fa-cogs me-1"></i> Lanjutan (admin teknis)</Link>
        </div>

        <div class="alert shadow border-0" :class="WARNA[keadaan.kode]" data-uji="keadaan"><b class="fs-5">{{ keadaan.judul }}</b><div>{{ keadaan.kalimat }}</div></div>

        <Sambungkan url="/integrasi/sambungkan" v-bind="sambungkan" :terhubung="keadaan.kode !== 'terputus'" @selesai="router.reload()" />

        <div class="card border-0 shadow mb-3">
            <div class="card-header">Perlu tindakan</div>
            <ul class="list-group list-group-flush">
                <li v-for="(t, i) in tindakan" :key="i" class="list-group-item d-flex gap-2">
                    <span class="lampu mt-1" :class="`lampu-${t.tingkat}`"></span><span>{{ t.teks }}</span>
                </li>
                <li v-if="!tindakan.length" class="list-group-item text-muted">{{ keadaan.kode === 'terputus' ? 'Sambungkan dulu ke Dashboard.' : 'Tidak ada.' }}</li>
            </ul>
        </div>

        <div class="row g-3">
            <div class="col-md-3"><div class="card border-0 shadow h-100"><div class="card-body">
                <div class="small text-muted">Sambungan ke Dashboard</div>
                <div class="fw-semibold">{{ kartu.tersambung ? 'Tersambung' : 'Belum tersambung' }}</div>
                <div class="small text-muted">Panggilan terakhir: {{ fmt(kartu.panggilan_terakhir) }}</div>
            </div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow h-100"><div class="card-body">
                <div class="small text-muted">Kiriman data</div>
                <div class="fw-semibold">{{ kartu.terkirim }} terkirim · {{ kartu.menunggu }} menunggu</div>
                <div class="small text-muted">Terakhir terkirim: {{ fmt(kartu.terkirim_terakhir) }}</div>
            </div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow h-100"><div class="card-body">
                <div class="small text-muted">Referensi baku dari Dashboard</div>
                <div class="fw-semibold">Disalin {{ fmt(kartu.referensi_disalin) }}</div>
            </div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow h-100"><div class="card-body">
                <div class="small text-muted">Rekap dari Dashboard</div>
                <div class="small">Ujikom: {{ fmt(kartu.rekap_ukom) }}</div>
                <div class="small">Pembinaan: {{ fmt(kartu.rekap_pembinaan) }}</div>
            </div></div></div>
        </div>
    </div>
</template>

<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Sambungkan from '../../Components/Sambungkan.vue';

const WARNA = { lancar: 'alert-success', tindakan: 'alert-warning', terputus: 'alert-danger' };
defineProps({ keadaan: Object, sambungkan: Object, tindakan: Array, kartu: Object });
const fmt = (v) => (v ? new Date(v).toLocaleString('id-ID') : 'belum pernah');
</script>

<style scoped>
.lampu { display: inline-block; width: 12px; height: 12px; border-radius: 50%; flex: none; }
.lampu-otomatis { background: #adb5bd; }
.lampu-kuning { background: #ffc107; }
.lampu-merah { background: #dc3545; }
</style>
