<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import KaderisasiKatalog from '@/Components/KaderisasiKatalog.vue';
import KaderisasiSkema from '@/Components/KaderisasiSkema.vue';
import KaderisasiTemplateAdministrasi from '@/Components/KaderisasiTemplateAdministrasi.vue';
import { useQueryTab } from '@/composables/usePageQuery';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    materials: { type: Array, required: true },
    trainingTypes: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const formalTypes = computed(() => props.trainingTypes.filter((row) => row.type === 'FORMAL'));

const tabs = [
    { key: 'katalog', label: 'Katalog Materi' },
    { key: 'penilaian', label: 'Penilaian' },
    { key: 'administrasi', label: 'Template Administrasi' },
];
const { tab, setTab } = useQueryTab(tabs);
</script>

<template>
    <Head title="Pengaturan Pengkaderan · EDO v2" />
    <PageHeader eyebrow="Kaderisasi" title="Pengaturan Pengkaderan"
        description="Kelola katalog materi, skema penilaian, dan rentang predikat lintas event."
        icon="ph-sliders-horizontal">
        <template #actions><Link href="/dashboard/kaderisasi" class="btn-secondary min-h-11"><i class="ph-light ph-arrow-left" aria-hidden="true"></i> Daftar Event</Link></template>
    </PageHeader>
    <div class="card mt-5 overflow-hidden">
        <DetailTabBar :tabs="tabs" :active="tab" label="Pengaturan pengkaderan" @change="setTab" />
        <div class="p-5 sm:p-6">
            <div v-show="tab === 'katalog'" id="panel-katalog" role="tabpanel" aria-labelledby="tab-katalog" tabindex="0">
                <KaderisasiKatalog :materials="materials" :training-types="formalTypes" :can-manage="canManage" />
            </div>
            <div v-show="tab === 'penilaian'" id="panel-penilaian" role="tabpanel" aria-labelledby="tab-penilaian" tabindex="0">
                <KaderisasiSkema :training-types="formalTypes" :can-manage="canManage" />
            </div>
            <div v-show="tab === 'administrasi'" id="panel-administrasi" role="tabpanel" aria-labelledby="tab-administrasi" tabindex="0">
                <p class="mb-3 rounded-xl bg-info-soft p-3 text-xs text-info">Template administrasi global belum dipindahkan ke server; checklist per event sudah berjalan.</p>
                <KaderisasiTemplateAdministrasi />
            </div>
        </div>
    </div>
</template>
