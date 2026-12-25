<template>
    <span class="badge" :class="GAYA[nilai]"><i class="fa me-1" :class="IKON[nilai]"></i>{{ label[nilai] }}</span>
</template>

<script setup>
// Label tahap dan keterisian di Posisi Instansi: ikon + teks, warna hanya penguat
defineProps({ nilai: String, label: Object });

const GAYA = {
    ditetapkan: 'bg-success', sebagian: 'bg-info text-dark', menunggu: 'bg-warning text-dark', belum: 'bg-secondary',
    kurang: 'bg-danger', belum_pasti: 'bg-warning text-dark', lebih: 'bg-info text-dark', terpenuhi: 'bg-success', tanpa_bezetting: 'bg-secondary', tanpa_patokan: 'bg-light text-dark border',
};
const IKON = {
    ditetapkan: 'fa-gavel', sebagian: 'fa-adjust', menunggu: 'fa-clock-o', belum: 'fa-minus-circle',
    kurang: 'fa-arrow-down', belum_pasti: 'fa-question-circle', lebih: 'fa-arrow-up', terpenuhi: 'fa-check', tanpa_bezetting: 'fa-database', tanpa_patokan: 'fa-minus',
};
</script>
