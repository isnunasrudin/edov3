<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import NomorSertifikatDaftar from '@/Components/NomorSertifikatDaftar.vue';
import { PENGATURAN_SERTIFIKAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });

defineProps({
    events: { type: Array, required: true },
    canManage: { type: Boolean, default: false },
});
</script>

<template>
    <Head title="Nomor Sertifikat · EDO v2" />
    <PageHeader eyebrow="Persuratan" title="Nomor Sertifikat"
        description="Catat satu nomor per peserta untuk kegiatan pengkaderan yang diselenggarakan pimpinan di bawah Cabang Trenggalek."
        icon="ph-certificate">
        <template #actions>
            <Link :href="PENGATURAN_SERTIFIKAT_PATH" class="btn-secondary min-h-11">
                <i class="ph-light ph-sliders-horizontal text-base" aria-hidden="true"></i> Pengaturan
            </Link>
        </template>
    </PageHeader>

    <NomorSertifikatDaftar :events="events" :can-manage="canManage" />
</template>
