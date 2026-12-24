<template><span class="d-none"></span></template>

<script>
import Swal from 'sweetalert2';
import { router } from '@inertiajs/vue3';

const ICON = { success: 'success', error: 'error', warning: 'warning', info: 'info' };

export default {
    mounted() {
        this.show();
        // hasil aksi baru (bukan muat ulang berkala) selalu ditampilkan, walau pesannya sama dengan sebelumnya
        let aksi = false;
        const baru = () => { if (aksi) this.lastShown = null; };
        this.off = [
            router.on('start', (e) => { aksi = e.detail.visit.method !== 'get'; }),
            router.on('success', baru),
            router.on('error', baru),
            router.on('finish', () => this.$nextTick(this.show)),
        ];
    },
    unmounted() {
        this.off?.forEach((off) => off());
    },
    methods: {
        show() {
            const session = this.$page.props.session || {};
            const errors = this.$page.props.errors || {};
            for (const key of Object.keys(ICON)) {
                if (session[key] && this.lastShown !== session[key] + key) {
                    this.lastShown = session[key] + key;
                    Swal.fire({ icon: ICON[key], title: session[key], timer: key === 'success' ? 2200 : undefined, showConfirmButton: key !== 'success' });
                    return;
                }
            }
            // error alur kerja (bukan error field form) ditampilkan sebagai popup
            const flowError = errors.aksi || errors.details || errors.catatan || errors.nomor_sk || errors.items
                || errors[Object.keys(errors).find((k) => k.startsWith('details.'))];
            if (flowError && this.lastShown !== flowError) {
                this.lastShown = flowError;
                Swal.fire({ icon: 'error', title: 'Gagal', text: flowError });
            }
        },
    },
};
</script>
