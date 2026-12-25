<template>
    <aside class="app-sidebar" :class="{ open }">
        <div class="brand d-flex justify-content-between align-items-start">
            <div>
                <div class="title"><i class="fa fa-sitemap me-2"></i>SIMONKEB</div>
                <small>Monitoring Kebutuhan ASN</small>
            </div>
            <button class="btn btn-sm text-white d-lg-none" @click="$emit('close')"><i class="fa fa-times"></i></button>
        </div>

        <nav class="nav flex-column pb-4">
            <template v-for="group in menu" :key="group.label">
                <div class="menu-label" v-if="group.items.some(visible)">{{ group.label }}</div>
                <template v-for="item in group.items" :key="item.href">
                    <Link v-if="visible(item)" :href="item.href" class="nav-link" :class="{ active: isActive(item) }">
                        <i class="fa" :class="item.icon"></i>
                        <span class="flex-grow-1">{{ item.label }}</span>
                        <span v-if="item.badge && $page.props.inbox" class="badge rounded-pill bg-warning text-dark">{{ $page.props.inbox }}</span>
                        <span v-if="item.badgeKey && $page.props[item.badgeKey]" class="badge rounded-pill bg-danger">{{ $page.props[item.badgeKey] }}</span>
                    </Link>
                </template>
            </template>
            <button v-if="$page.props.auth.user?.role === 'admin'" class="nav-link btn text-start small opacity-75 mt-3" @click="aturMenuUmum">
                <i class="fa" :class="$page.props.menuUmum ? 'fa-eye-slash' : 'fa-eye'"></i>
                <span>{{ $page.props.menuUmum ? 'Sembunyikan' : 'Tampilkan' }} menu semua pegawai</span>
            </button>
        </nav>
    </aside>
</template>

<script>
import { Link, router } from '@inertiajs/vue3';
import { tanya } from '../confirm';

// umum: true = menu untuk SEMUA pegawai; hanya tampil bila saklarnya dinyalakan administrator (App\Support\MenuUmum)
// ALL = peran operasional umum. Peran 'pembina' sengaja tidak termasuk: ia hanya melihat modul instansi pembina (ditulis eksplisit)
const ALL = ['admin', 'verifikator_bkn', 'validator_kemenpan', 'operator_instansi', 'pimpinan'];

export default {
    components: { Link },
    props: { open: Boolean },
    emits: ['close'],
    data() {
        return {
            menu: [
                { label: 'JF Manajemen ASN', items: [
                    { label: 'Posisi Instansi JF', href: '/posisi-instansi', icon: 'fa-flag', roles: ['admin', 'verifikator_bkn', 'validator_kemenpan', 'operator_instansi', 'pimpinan', 'pembina'] },
                    { label: 'Rekomendasi JF MASN', href: '/rekomendasi-jf', icon: 'fa-balance-scale', roles: ['admin', 'verifikator_bkn', 'validator_kemenpan', 'operator_instansi', 'pimpinan', 'pembina'] },
                    { label: 'Perbandingan Kebutuhan JF', href: '/perbandingan-jf', icon: 'fa-columns', roles: ['admin', 'verifikator_bkn', 'validator_kemenpan', 'operator_instansi', 'pimpinan', 'pembina'] },
                    { label: 'Eksisting JF (dari Dashboard)', href: '/pegawai-jf', icon: 'fa-users', roles: ['admin', 'operator_instansi'] },
                    { label: 'Peringatan Dini', href: '/peringatan', icon: 'fa-exclamation-triangle', roles: ALL, badgeKey: 'peringatan' },
                ] },
                { label: 'Monitoring', items: [
                    { label: 'Dashboard', href: '/dashboard', umum: true, icon: 'fa-tachometer', roles: ALL },
                    { label: 'Monitoring Kebutuhan', href: '/monitoring', umum: true, icon: 'fa-bar-chart', roles: ALL },
                    { label: 'Dashboard Data', href: '/analitik', umum: true, icon: 'fa-pie-chart', roles: ALL },
                    { label: 'Laporan', href: '/laporan', umum: true, icon: 'fa-file-text', roles: ALL },
                ] },
                { label: 'Hulu: Organisasi & Data', items: [
                    { label: 'Organisasi & Unit Kerja', href: '/unit-kerja', umum: true, icon: 'fa-sitemap', roles: ['admin', 'operator_instansi'] },
                    { label: 'Peta Jabatan', href: '/peta-jabatan', umum: true, icon: 'fa-th-list', roles: ALL },
                    { label: 'Padanan Unit SIASN', href: '/padanan-unit', umum: true, icon: 'fa-link', roles: ['admin', 'operator_instansi'] },
                ] },
                { label: 'Hulu: ABK & Perencanaan', items: [
                    { label: 'Manajemen ABK', href: '/anjab', umum: true, icon: 'fa-calculator', roles: ALL },
                    { label: 'Efektivitas Unit', href: '/anjab-rekap-unit', umum: true, icon: 'fa-tachometer', roles: ALL },
                    { label: 'Proyeksi 5 Tahun', href: '/proyeksi', umum: true, icon: 'fa-line-chart', roles: ALL },
                    { label: 'Redistribusi Pegawai', href: '/redistribusi', umum: true, icon: 'fa-random', roles: ALL },
                ] },
                { label: 'Hilir: Usulan s.d. Penetapan', items: [
                    { label: 'Usulan Kebutuhan', href: '/usulan', umum: true, icon: 'fa-inbox', roles: ALL, badge: true },
                    { label: 'Penetapan Kebutuhan', href: '/penetapan', umum: true, icon: 'fa-gavel', roles: ALL },
                    { label: 'Pengisian Formasi', href: '/formasi', umum: true, icon: 'fa-user-plus', roles: ALL },
                ] },
                { label: 'Referensi', items: [
                    { label: 'Instansi', href: '/instansi', icon: 'fa-building', roles: ['admin'] },
                    { label: 'Jabatan', href: '/jabatan', umum: true, icon: 'fa-briefcase', roles: ['admin'] },
                    { label: 'Master JF & Sumber', href: '/jf-master', icon: 'fa-cubes', roles: ['admin', 'pembina'] },
                    { label: 'Alias Instansi', href: '/alias-instansi', icon: 'fa-random', roles: ['admin'] },
                    { label: 'Profil Impor', href: '/impor-profil', icon: 'fa-columns', roles: ['admin', 'pembina'] },
                    { label: 'Pengguna', href: '/users', icon: 'fa-user-secret', roles: ['admin'] },
                    { label: 'Log Audit', href: '/audit', icon: 'fa-shield', roles: ['admin'] },
                    { label: 'Integrasi', href: '/integrasi', icon: 'fa-plug', roles: ['admin'] },
                    { label: 'Pedoman & Regulasi', href: '/pedoman', icon: 'fa-book', roles: ALL },
                    { label: 'Panduan Pengguna', href: '/panduan', icon: 'fa-life-ring', roles: ['admin', 'verifikator_bkn', 'validator_kemenpan', 'operator_instansi', 'pimpinan', 'pembina'] },
                ] },
            ],
        };
    },
    methods: {
        aturMenuUmum() {
            const tampil = !this.$page.props.menuUmum;
            tanya(tampil ? 'Tampilkan menu semua pegawai?' : 'Sembunyikan menu semua pegawai?',
                (tampil ? 'ABK, usulan, formasi, dan menu umum lain akan tampil.' : 'Yang tampil hanya menu JF Manajemen ASN. Datanya tidak dihapus.') + ' Berlaku untuk semua pengguna.',
                () => router.post('/pengaturan/menu-umum', { tampil }));
        },
        visible(item) {
            return item.roles.includes(this.$page.props.auth.user?.role) && (!item.umum || this.$page.props.menuUmum);
        },
        isActive(item) {
            return this.$page.url === item.href || this.$page.url.startsWith(item.href + '/') || this.$page.url.startsWith(item.href + '?');
        },
    },
};
</script>
