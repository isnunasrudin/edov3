<script setup>
import { nextTick, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DaftarTemplateSurat from '@/Components/DaftarTemplateSurat.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import NavigationSplashLink from '@/Components/NavigationSplashLink.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { showToast } from '@/composables/useToast';
import { adminTemplateSuratDemo, akunMasukDemo, masukAdminTemplateDemo } from '@/stores/sessionDemo';
import { EDITOR_TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PUBLIK_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const jenisAktif = ref('admin');
const TEMPLATE_SAYA_BARU_PATH = `${EDITOR_TEMPLATE_SURAT_PATH}?jenis=saya`;
const tabs = [
    { key: 'admin', label: 'Disediakan Admin', icon: 'ph-shield-check' },
    { key: 'saya', label: 'Template Saya', icon: 'ph-user' },
];

function cobaAdmin() {
    if (!masukAdminTemplateDemo()) {
        showToast('Akun Admin Demo tidak tersedia.', 'error');
        return;
    }
    showToast('Sesi Admin Demo untuk Template Surat aktif.', 'info');
    nextTick(() => document.getElementById('buat-template-surat')?.focus());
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
            <NavigationSplashLink v-if="adminTemplateSuratDemo" id="buat-template-surat" :href="EDITOR_TEMPLATE_SURAT_PATH" class="btn-primary btn-sm min-h-11">
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Buat Template Admin
            </NavigationSplashLink>
            <NavigationSplashLink v-if="akunMasukDemo" :href="TEMPLATE_SAYA_BARU_PATH" class="btn-secondary btn-sm min-h-11">
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Buat Template Saya
            </NavigationSplashLink>
            <button v-else-if="!akunMasukDemo" type="button" class="btn-secondary btn-sm min-h-11" @click="cobaAdmin">
                <i class="ph-light ph-shield-check text-base" aria-hidden="true"></i> Coba Admin Demo
            </button>
        </template>
    </PageHeader>
    <p class="mt-3 flex items-start gap-2 text-xs text-muted">
        <i class="ph-light ph-info mt-0.5 shrink-0" aria-hidden="true"></i>
        <span v-if="adminTemplateSuratDemo">Template Admin tersedia bagi semua pengguna. Template Saya hanya terlihat dan dapat dikelola oleh akun pembuatnya.</span>
        <span v-else>Template Admin disediakan untuk semua pengguna. Template Saya tersimpan pada akun demo Anda dan hanya terlihat oleh Anda.</span>
    </p>
    <div class="card mt-6 overflow-hidden">
        <DetailTabBar :tabs="tabs" :active="jenisAktif" label="Jenis template surat" @change="jenisAktif = $event" />
        <section v-show="jenisAktif === 'admin'" id="panel-admin" role="tabpanel" aria-labelledby="tab-admin" tabindex="0">
            <DaftarTemplateSurat jenis="admin" embedded />
        </section>
        <section v-show="jenisAktif === 'saya'" id="panel-saya" role="tabpanel" aria-labelledby="tab-saya" tabindex="0">
            <DaftarTemplateSurat jenis="saya" embedded />
        </section>
    </div>
</template>
