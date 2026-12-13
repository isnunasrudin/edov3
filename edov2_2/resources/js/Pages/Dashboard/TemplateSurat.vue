<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DaftarTemplateSurat from '@/Components/DaftarTemplateSurat.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TemplateSuratFormModal from '@/Components/TemplateSuratFormModal.vue';
import { showToast } from '@/composables/useToast';
import { TEMPLATE_SURAT_PUBLIK_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    templates: { type: Array, default: () => [] },
    indexCodes: { type: Array, default: () => [] },
    canManageAdmin: { type: Boolean, default: false },
});

const jenisAktif = ref('admin');
const modalOpen = ref(false);
const modalError = ref('');
const tabs = [
    { key: 'admin', label: 'Disediakan Admin', icon: 'ph-shield-check' },
    { key: 'saya', label: 'Template Saya', icon: 'ph-user' },
];

const totalAdmin = computed(() => props.templates.filter((template) => template.scope === 'ADMIN').length);
const totalPrivate = computed(() => props.templates.filter((template) => template.scope === 'PRIVATE').length);

function bukaForm(jenis) {
    jenisAktif.value = jenis;
    modalError.value = '';
    modalOpen.value = true;
}

function simpan(payload) {
    modalError.value = '';

    router.post('/dashboard/persuratan/template-surat', payload, {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            showToast('Template disimpan.');
        },
        onError: (errors) => {
            modalError.value = errors.name ?? errors.index_code_id ?? errors.scope ?? 'Template gagal disimpan.';
        },
    });
}
</script>

<template>
    <Head title="Template Surat · EDO v2" />
    <PageHeader eyebrow="Persuratan" title="Template Surat" icon="ph-files"
        description="Katalog format surat yang disediakan admin dan dapat dipakai tanpa login.">
        <template #actions>
            <Link :href="TEMPLATE_SURAT_PUBLIK_PATH" class="btn-secondary btn-sm min-h-11">
                <i class="ph-light ph-globe text-base" aria-hidden="true"></i> Katalog Publik
            </Link>
            <button v-if="canManageAdmin" type="button" class="btn-primary btn-sm min-h-11" @click="bukaForm('admin')">
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Buat Template Admin
            </button>
            <button type="button" class="btn-secondary btn-sm min-h-11" @click="bukaForm('saya')">
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Buat Template Saya
            </button>
        </template>
    </PageHeader>
    <p class="mt-3 flex items-start gap-2 text-xs text-muted">
        <i class="ph-light ph-info mt-0.5 shrink-0" aria-hidden="true"></i>
        <span>Template Admin tersedia bagi semua pengguna. Template Saya hanya terlihat dan dapat dikelola oleh akun pembuatnya.</span>
    </p>
    <div class="card mt-6 overflow-hidden">
        <DetailTabBar :tabs="tabs" :active="jenisAktif" label="Jenis template surat" @change="jenisAktif = $event" />
        <section v-show="jenisAktif === 'admin'" id="panel-admin" role="tabpanel" aria-labelledby="tab-admin" tabindex="0">
            <DaftarTemplateSurat jenis="admin" embedded :templates="templates" />
        </section>
        <section v-show="jenisAktif === 'saya'" id="panel-saya" role="tabpanel" aria-labelledby="tab-saya" tabindex="0">
            <DaftarTemplateSurat jenis="saya" embedded :templates="templates" />
        </section>
    </div>
    <p class="mt-3 text-xs text-muted">{{ totalAdmin }} template admin · {{ totalPrivate }} template pribadi</p>

    <TemplateSuratFormModal
        :open="modalOpen"
        :index-codes="indexCodes"
        :can-manage-admin="canManageAdmin"
        :error="modalError"
        @close="modalOpen = false"
        @submit="simpan"
    />
</template>
