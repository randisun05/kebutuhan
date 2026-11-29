<template>
    <span v-if="!kode" class="badge bg-light text-muted border">belum ditautkan</span>
    <span v-else class="d-inline-flex align-items-center gap-1" :title="judul">
        <code class="small">{{ pendek }}</code>
        <i class="fa" :class="ikon"></i>
    </span>
</template>

<script setup>
import { computed } from 'vue';

// Kode referensi baku Dashboard beserta status verifikasinya terhadap salinan referensi.
const props = defineProps({ kode: String, t: { type: Object, default: () => ({}) } });
const pendek = computed(() => (props.kode && props.kode.length > 12 ? props.kode.slice(0, 8) + '…' : props.kode));
const ikon = computed(() => ({
    tertaut: 'fa-check-circle text-success',
    belum_diverifikasi: 'fa-clock-o text-muted',
    tidak_dikenal: 'fa-times-circle text-danger',
    nonaktif: 'fa-exclamation-triangle text-warning',
}[props.t?.status] || 'fa-question-circle text-muted'));
const judul = computed(() => [props.kode, props.t?.label, props.t?.nama, props.t?.diganti_oleh ? 'diganti oleh ' + props.t.diganti_oleh : null].filter(Boolean).join(' · '));
</script>
