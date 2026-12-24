<template>
    <Head :title="data ? 'Ubah Rekomendasi JF MASN' : 'Tambah Rekomendasi JF MASN'" />
    <div class="page-title mb-3">{{ data ? 'Ubah' : 'Tambah' }} Rekomendasi JF MASN</div>

    <div v-if="hanyaPenetapan" class="alert alert-info small">Anda dapat mengisi bagian <b>Penetapan MenPAN</b>. Bagian lain diisi oleh BKN.</div>

    <form style="max-width: 1000px" @submit.prevent="submit">
        <fieldset :disabled="hanyaPenetapan">
            <div class="card mb-3"><div class="card-header">Instansi dan jabatan</div><div class="card-body row g-3">
                <Field class="col-md-7" label="Nama instansi" :error="form.errors.instansi_nama" help="Pilih dari daftar bila sudah ada, agar tidak ganda">
                    <input v-model="form.instansi_nama" list="daftar-instansi" class="form-control" @change="lengkapi">
                    <datalist id="daftar-instansi"><option v-for="i in instansiOptions" :key="i.nama" :value="i.nama" /></datalist>
                </Field>
                <Field class="col-md-5" label="Jabatan" :error="form.errors.jabatan_nama"><select v-model="form.jabatan_nama" class="form-select"><option value="">- pilih -</option><option v-for="j in jabatanOptions" :key="j">{{ j }}</option></select></Field>
                <Field class="col-md-4" label="Jenis instansi" :error="form.errors.jenis_instansi"><select v-model="form.jenis_instansi" class="form-select"><option :value="null">-</option><option v-for="(l, k) in jenisOptions" :key="k" :value="k">{{ l }}</option></select></Field>
                <Field class="col-md-3" label="Pokja" :error="form.errors.pokja"><input v-model="form.pokja" class="form-control" placeholder="POKJA 1"></Field>
                <Field class="col-md-5" label="Wilayah kerja" :error="form.errors.wilayah_kerja"><input v-model="form.wilayah_kerja" class="form-control" placeholder="Kantor Regional …"></Field>
            </div></div>

            <div class="card mb-3"><div class="card-header">Rekomendasi BKN</div><div class="card-body row g-3">
                <Field class="col-md-4" label="Status rekomendasi" :error="form.errors.status_rekom"><select v-model="form.status_rekom" class="form-select"><option v-for="(l, k) in statusOptions" :key="k" :value="k">{{ l }}</option></select></Field>
                <Field class="col-md-4" label="Jenis rekomendasi" :error="form.errors.jenis_rekom"><select v-model="form.jenis_rekom" class="form-select"><option :value="null">-</option><option v-for="j in jenisRekomOptions" :key="j">{{ j }}</option></select></Field>
                <Field class="col-md-4" label="Ditetapkan sesuai bezetting" :error="form.errors.sesuai_bezetting"><select v-model="form.sesuai_bezetting" class="form-select"><option :value="null">-</option><option>Ya</option><option>Tidak</option></select></Field>
                <Field class="col-md-7" label="Nomor surat rekom" :error="form.errors.nomor_rekom" help="Satu surat per baris. Surat baru ditambahkan di bawah, bukan mengganti."><textarea v-model="form.nomor_rekom" class="form-control" rows="2" /></Field>
                <Field class="col-md-5" label="Tanggal surat rekom" :error="form.errors.tanggal_rekom" help="Urutan baris sama dengan nomor surat, misalnya 05/01/2026"><textarea v-model="form.tanggal_rekom" class="form-control" rows="2" /></Field>
                <Field class="col-md-7" label="Nomor surat pengembalian" :error="form.errors.nomor_pengembalian"><input v-model="form.nomor_pengembalian" class="form-control"></Field>
                <Field class="col-md-5" label="Tanggal surat pengembalian" :error="form.errors.tanggal_pengembalian"><input v-model="form.tanggal_pengembalian" class="form-control"></Field>
            </div></div>
        </fieldset>

        <div class="card mb-3"><div class="card-header">Jumlah per jenjang</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Jenjang</th><th v-for="(l, b) in blok" :key="b" style="min-width: 120px">{{ l }}</th></tr></thead>
                <tbody><tr v-for="(l, j) in jenjang" :key="j">
                    <td>{{ l }}</td>
                    <td v-for="(lb, b) in blok" :key="b">
                        <input v-model="form[`${b}_${j}`]" type="number" min="0" class="form-control form-control-sm" :class="{ 'is-invalid': form.errors[`${b}_${j}`] }" :disabled="hanyaPenetapan && b !== 'penetapan'" :aria-label="`${lb} ${l}`">
                        <div v-if="form.errors[`${b}_${j}`]" class="invalid-feedback d-block">{{ form.errors[`${b}_${j}`] }}</div>
                    </td>
                </tr></tbody>
                <tfoot><tr class="fw-semibold"><td>Total</td><td v-for="(l, b) in blok" :key="b">{{ total(b) }}</td></tr></tfoot>
            </table></div>
            <div class="card-body pt-2 form-text mt-0">Kosongkan bila belum ada datanya. Isi 0 bila memang nol.</div>
        </div>

        <div class="card mb-3"><div class="card-header">Penetapan MenPAN</div><div class="card-body row g-3">
            <Field class="col-md-7" label="Nomor surat MenPAN" :error="form.errors.nomor_menpan" help="Satu surat per baris"><textarea v-model="form.nomor_menpan" class="form-control" rows="2" /></Field>
            <Field class="col-md-5" label="Tanggal surat MenPAN" :error="form.errors.tanggal_menpan"><textarea v-model="form.tanggal_menpan" class="form-control" rows="2" /></Field>
            <Field class="col-12" label="Penandatangan" :error="form.errors.penandatangan"><input v-model="form.penandatangan" class="form-control"></Field>
        </div></div>

        <div v-if="!hanyaPenetapan" class="card mb-3"><div class="card-body">
            <Field label="Catatan internal" :error="form.errors.catatan" help="Tidak terlihat oleh operator instansi"><textarea v-model="form.catatan" class="form-control" rows="2" /></Field>
        </div></div>

        <div class="d-flex gap-2"><button class="btn btn-primary" :disabled="form.processing"><i class="fa fa-save me-1"></i> Simpan</button><Link href="/rekom-jf" class="btn btn-light">Batal</Link></div>
    </form>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { num } from '../../utils';

const props = defineProps({
    data: Object, hanyaPenetapan: Boolean, instansiOptions: Array, jabatanOptions: Array, jenisOptions: Object,
    statusOptions: Object, jenisRekomOptions: Array, jenjang: Object,
});

const blok = { bezetting: 'Bezetting', rekom: 'Rekom BKN', penetapan: 'Penetapan MenPAN' };
const angka = Object.keys(blok).flatMap((b) => Object.keys(props.jenjang).map((j) => `${b}_${j}`));
const teks = ['jenis_instansi', 'pokja', 'wilayah_kerja', 'jenis_rekom', 'sesuai_bezetting', 'nomor_rekom', 'tanggal_rekom', 'nomor_pengembalian',
    'tanggal_pengembalian', 'nomor_menpan', 'tanggal_menpan', 'penandatangan', 'catatan'];

const form = useForm({
    instansi_nama: props.data?.instansi_nama ?? '', jabatan_nama: props.data?.jabatan_nama ?? '', status_rekom: props.data?.status_rekom ?? 'Belum Usul',
    ...Object.fromEntries([...teks, ...angka].map((k) => [k, props.data?.[k] ?? null])),
});

const total = (b) => {
    const isi = Object.keys(props.jenjang).map((j) => form[`${b}_${j}`]).filter((v) => v !== null && v !== '');
    return isi.length ? num(isi.reduce((t, v) => t + Number(v), 0)) : num(props.data?.[`${b}_total`]);
};

// instansi yang sudah dikenal: isi jenis, pokja, dan wilayah bila masih kosong
const lengkapi = () => {
    const i = props.instansiOptions.find((o) => o.nama === form.instansi_nama);
    if (!i) return;
    form.jenis_instansi ||= i.jenis;
    form.pokja ||= i.pokja;
    form.wilayah_kerja ||= i.wilayah;
};

const submit = () => (props.data ? form.put(`/rekom-jf/${props.data.id}`) : form.post('/rekom-jf'));
</script>
