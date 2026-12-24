<template>
    <div class="card border-0 shadow mb-3" data-uji="sambungkan">
        <div class="card-body">
            <button v-if="!terbuka" type="button" class="btn btn-sm btn-outline-secondary" @click="terbuka = true">Ganti alamat atau token, atau sambungkan ulang</button>
            <form v-else @submit.prevent="jalankan">
                <h2 class="fs-6 fw-bold">Sambungkan ke Dashboard</h2>
                <p class="small text-muted mb-2">Salin alamat dan token dari Dashboard, menu <b>Peta Integrasi</b>. Sesudah itu semuanya berjalan sendiri.</p>
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label for="sambung-alamat" class="form-label small">Alamat Dashboard</label>
                        <input id="sambung-alamat" v-model.trim="alamat" type="text" inputmode="url" class="form-control" placeholder="https://dashboard.contoh.go.id" :disabled="jalan" required>
                    </div>
                    <div class="col-md-5">
                        <label for="sambung-token" class="form-label small">Token</label>
                        <input id="sambung-token" v-model.trim="token" type="password" autocomplete="off" class="form-control" :placeholder="tokenTerisi ? 'kosongkan bila tidak diganti' : 'tempel token di sini'" :disabled="jalan" :required="!tokenTerisi">
                    </div>
                    <div class="col-md-2"><button class="btn btn-primary w-100" :disabled="jalan">{{ jalan ? 'Berjalan…' : 'Sambungkan' }}</button></div>
                </div>
            </form>
            <ul v-if="mulai" class="list-unstyled small mt-3 mb-0" aria-live="polite">
                <li v-for="l in langkah" :key="l.kode" class="mb-1" :data-langkah="l.kode" :data-status="hasil[l.kode]?.status || 'menunggu'">
                    <span class="d-inline-block text-center fw-bold" style="width: 1.5rem" :class="tanda(l.kode)[1]">{{ tanda(l.kode)[0] }}</span>{{ l.nama }}
                    <span v-if="hasil[l.kode]?.pesan" :class="hasil[l.kode].status === 'gagal' ? 'text-danger fw-bold' : 'text-muted'"> {{ hasil[l.kode].pesan }}</span>
                </li>
            </ul>
            <div v-if="akhir" class="alert mt-3 mb-0 py-2" :class="akhir[0]" role="status">{{ akhir[1] }}</div>
        </div>
    </div>
</template>

<script setup>
/**
 * Tombol "Sambungkan" (paket klien Dashboard 2.4.0). Memanggil `url` satu langkah demi satu langkah dan berhenti pada kegagalan pertama.
 * Token hanya dikirim pada langkah pertama dan dikosongkan dari layar sesudah diterima.
 */
import { computed, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({ url: String, langkah: Array, formulir: Object, terhubung: Boolean });
const emit = defineEmits(['selesai']);

const alamat = ref(props.formulir.base_url);
const token = ref('');
const tokenTerisi = ref(props.formulir.token_terisi);
const terbuka = ref(!props.terhubung);
const jalan = ref(false);
const mulai = ref(false);
const hasil = reactive({});

const TANDA = { selesai: ['✓', 'text-success'], perhatian: ['!', 'text-warning'], dilewati: ['–', 'text-muted'], gagal: ['✗', 'text-danger'], berjalan: ['…', 'text-primary'] };
const tanda = (kode) => TANDA[hasil[kode]?.status] || ['○', 'text-muted'];
const akhir = computed(() => {
    const s = Object.values(hasil).map((h) => h.status);
    if (jalan.value || !s.length) return null;
    if (s.includes('gagal')) return ['alert-danger', 'Belum selesai. Ikuti petunjuk merah di atas, lalu klik Sambungkan lagi; data yang sudah terkirim tidak dikirim dua kali.'];
    if (s.includes('perhatian')) return ['alert-warning', 'Tersambung. Ada yang perlu dilihat, lihat tanda ! di atas.'];
    return ['alert-success', 'Selesai. Data sudah mengalir dan seterusnya berjalan otomatis.'];
});

async function jalankan() {
    if (jalan.value) return;
    Object.keys(hasil).forEach((k) => delete hasil[k]);
    mulai.value = jalan.value = true;
    for (const l of props.langkah) {
        hasil[l.kode] = { status: 'berjalan', pesan: '' };
        hasil[l.kode] = await satu(l.kode);
        if (hasil[l.kode].status === 'gagal') break;
        if (l.kode === 'koneksi') {
            token.value = '';
            tokenTerisi.value = true;
        }
    }
    jalan.value = false;
    emit('selesai');
}

async function satu(langkah) {
    try {
        const { data } = await axios.post(props.url, { langkah, ...(langkah === 'koneksi' ? { base_url: alamat.value, token: token.value } : {}) });
        if (data?.status) return data;
    } catch (e) {
        const s = e.response?.status;
        if (s === 401 || s === 419) return { status: 'gagal', pesan: 'Sesi Anda sudah berakhir. Muat ulang halaman ini lalu masuk lagi.' };
        if (s === 403) return { status: 'gagal', pesan: 'Akun Anda tidak berhak menyambungkan aplikasi. Minta admin teknis melakukannya.' };
        if (s === 429) return { status: 'gagal', pesan: 'Terlalu sering dicoba. Tunggu satu menit.' };
    }
    return { status: 'gagal', pesan: 'Prosesnya terhenti sebelum selesai. Klik Sambungkan lagi untuk melanjutkan.' };
}
</script>
