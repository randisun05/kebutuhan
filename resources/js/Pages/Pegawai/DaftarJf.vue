<template>
    <Head title="Daftar Pegawai JF MASN" />
    <div class="page-title mb-1">Daftar Pegawai JF MASN</div>
    <div class="page-subtitle mb-3">Diambil langsung dari Dashboard saat halaman dibuka. Daftar ini tidak disimpan di SIMONKEB, dan setiap pembukaan tercatat di log audit.</div>

    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <select v-model="f.instansi_id" class="form-select form-select-sm w-auto" :disabled="instansiOptions.length < 2" @change="f.jabatan = ''; cari()">
            <option value="">- pilih instansi -</option>
            <option v-for="i in instansiOptions" :key="i.id" :value="i.id">{{ i.nama }}</option>
        </select>
        <select v-model="f.jabatan" class="form-select form-select-sm w-auto" style="max-width: 320px" @change="cari">
            <option value="">Semua jabatan</option>
            <option v-for="j in jabatanOptions" :key="j.kode" :value="j.kode">{{ j.nama }}</option>
        </select>
        <select v-model="f.jenjang" class="form-select form-select-sm w-auto" @change="cari">
            <option value="">Semua jenjang</option>
            <option v-for="j in jenjangOptions" :key="j.kode" :value="j.kode">{{ j.nama }}</option>
        </select>
    </div></div>

    <div v-if="hasil.status !== 'ok'" class="alert alert-warning">{{ hasil.pesan }}</div>
    <div v-else class="card"><div class="card-body table-responsive">
        <table class="table table-sm table-hover mb-2">
            <thead><tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Jenjang</th><th>Status</th></tr></thead>
            <tbody>
                <tr v-for="p in hasil.data" :key="p.nip">
                    <td class="font-monospace small">{{ p.nip }}</td><td>{{ p.nama }}</td><td>{{ p.jabatan }}</td><td>{{ p.jenjang }}</td>
                    <td><span class="badge" :class="p.status === 'aktif' ? 'bg-success' : 'bg-secondary'">{{ p.status === 'aktif' ? 'aktif' : 'tidak aktif' }}</span></td>
                </tr>
                <tr v-if="!hasil.data.length"><td colspan="5" class="text-center text-muted py-3">Tidak ada pegawai untuk pilihan ini.</td></tr>
            </tbody>
        </table>
        <div class="d-flex gap-2">
            <Link v-if="after" :href="url(0)" class="btn btn-sm btn-light">&laquo; Awal</Link>
            <Link v-if="hasil.berikut" :href="url(hasil.berikut)" class="btn btn-sm btn-outline-primary">Berikutnya &raquo;</Link>
        </div>
    </div></div>
</template>

<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({ instansiOptions: Array, filters: Object, jenjangOptions: Array, jabatanOptions: Array, hasil: Object, after: Number });
const f = reactive({ instansi_id: props.filters.instansi_id || '', jabatan: props.filters.jabatan || '', jenjang: props.filters.jenjang || '' });
const query = (after) => Object.fromEntries(Object.entries({ ...f, after: after || '' }).filter(([, v]) => v));
const url = (after) => '/pegawai-jf?' + new URLSearchParams(query(after)).toString();
const cari = () => router.get('/pegawai-jf', query(0), { preserveState: false, replace: true });
</script>
