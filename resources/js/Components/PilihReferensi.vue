<template>
    <div>
        <div class="input-group">
            <input class="form-control" readonly :value="tampil" :placeholder="'belum dipilih'" :class="{ 'is-invalid': error }">
            <button type="button" class="btn btn-outline-secondary" @click="buka = !buka">{{ buka ? 'Tutup' : 'Pilih' }}</button>
            <button v-if="modelValue" type="button" class="btn btn-outline-danger" title="Kosongkan" @click="pilih(null)"><i class="fa fa-times"></i></button>
        </div>
        <div v-if="buka" class="border rounded mt-1 p-2 bg-white">
            <input v-model="q" class="form-control form-control-sm mb-2" placeholder="Ketik nama untuk mencari…" @input="cariTunda">
            <div v-if="!disinkron" class="small text-muted">Referensi belum disalin dari Dashboard (menu Integrasi → Lanjutan → Referensi).</div>
            <div v-else-if="!hasil.length" class="small text-muted">{{ memuat ? 'Mencari…' : 'Tidak ada yang cocok.' }}</div>
            <button v-for="h in hasil" :key="h.kode" type="button" class="list-group-item list-group-item-action small py-1" @click="pilih(h)">{{ h.nama }}</button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';

const props = defineProps({ modelValue: { type: String, default: '' }, jenis: String, namaAwal: { type: String, default: null }, error: String });
const emit = defineEmits(['update:modelValue']);
const buka = ref(false);
const q = ref('');
const hasil = ref([]);
const disinkron = ref(true);
const memuat = ref(false);
const nama = ref(props.namaAwal);
let tunda = null;

const tampil = computed(() => (props.modelValue ? `${nama.value || 'tidak ada di referensi'} (${props.modelValue})` : ''));
const cari = async () => {
    memuat.value = true;
    try {
        const { data } = await axios.get('/referensi/cari', { params: { jenis: props.jenis, q: q.value } });
        hasil.value = data.data;
        disinkron.value = data.disinkron;
    } finally {
        memuat.value = false;
    }
};
const cariTunda = () => { clearTimeout(tunda); tunda = setTimeout(cari, 300); };
const pilih = (h) => {
    nama.value = h?.nama ?? null;
    emit('update:modelValue', h?.kode ?? '');
    buka.value = false;
};
cari();
</script>
