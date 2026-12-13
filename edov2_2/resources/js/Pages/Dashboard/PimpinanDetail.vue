<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PimpinanProfilServer from '@/Components/PimpinanProfilServer.vue';

defineOptions({ layout: AppLayout, inheritAttrs: false });

defineProps({
    id: { type: String, required: true },
    unit: { type: Object, default: null },
});
</script>

<template>
    <Head :title="unit ? `${unit.name} · EDO v2` : 'Detail Pimpinan · EDO v2'" />
    <PimpinanProfilServer v-if="unit" :unit="unit" />
    <div v-else class="card p-10 text-center">
        <EmptyState icon="ph-buildings" title="Pimpinan tidak ditemukan" description="Data pimpinan mungkin sudah dihapus atau bukan ID server." />
        <Link href="/dashboard/pimpinan" class="btn-primary mt-5">Kembali ke daftar pimpinan</Link>
    </div>
</template>
