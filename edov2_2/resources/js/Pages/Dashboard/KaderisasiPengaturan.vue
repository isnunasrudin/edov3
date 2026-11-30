<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import KaderisasiKatalog from '@/Components/KaderisasiKatalog.vue';
import KaderisasiSkemaPenilaian from '@/Components/KaderisasiSkemaPenilaian.vue';
import KaderisasiTemplateAdministrasi from '@/Components/KaderisasiTemplateAdministrasi.vue';
import { useQueryTab } from '@/composables/usePageQuery';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const tabs = [
    { key: 'katalog', label: 'Katalog Materi' },
    { key: 'penilaian', label: 'Penilaian' },
    { key: 'administrasi', label: 'Template Administrasi' },
];
const { tab, setTab } = useQueryTab(tabs);
</script>

<template>
    <Head title="Pengaturan Pengkaderan · EDO v2" />
    <PageHeader eyebrow="Kaderisasi" title="Pengaturan Pengkaderan" description="Kelola referensi yang dipakai lintas event. Perubahan hanya tersedia dalam sesi prototipe." icon="ph-sliders-horizontal">
        <template #actions><Link href="/dashboard/kaderisasi" class="btn-secondary min-h-11"><i class="ph-light ph-arrow-left" aria-hidden="true"></i> Daftar Event</Link></template>
    </PageHeader>
    <div class="card mt-5 overflow-hidden">
        <DetailTabBar :tabs="tabs" :active="tab" label="Pengaturan pengkaderan" @change="setTab" />
        <div class="p-5 sm:p-6">
            <div v-show="tab === 'katalog'" id="panel-katalog" role="tabpanel" aria-labelledby="tab-katalog" tabindex="0"><KaderisasiKatalog /></div>
            <div v-show="tab === 'penilaian'" id="panel-penilaian" role="tabpanel" aria-labelledby="tab-penilaian" tabindex="0"><KaderisasiSkemaPenilaian /></div>
            <div v-show="tab === 'administrasi'" id="panel-administrasi" role="tabpanel" aria-labelledby="tab-administrasi" tabindex="0"><KaderisasiTemplateAdministrasi /></div>
        </div>
    </div>
</template>
