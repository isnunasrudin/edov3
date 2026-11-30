<script setup>
import { nextTick } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DaftarTemplateSurat from '@/Components/DaftarTemplateSurat.vue';
import NavigationSplashLink from '@/Components/NavigationSplashLink.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { showToast } from '@/composables/useToast';
import { adminTemplateSuratDemo, akunMasukDemo, masukAdminTemplateDemo } from '@/stores/sessionDemo';
import { EDITOR_TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PUBLIK_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });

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
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Buat Template
            </NavigationSplashLink>
            <button v-else-if="!akunMasukDemo" type="button" class="btn-secondary btn-sm min-h-11" @click="cobaAdmin">
                <i class="ph-light ph-shield-check text-base" aria-hidden="true"></i> Coba Admin Demo
            </button>
        </template>
    </PageHeader>
    <p class="mt-3 flex items-start gap-2 text-xs text-muted">
        <i class="ph-light ph-info mt-0.5 shrink-0" aria-hidden="true"></i>
        <span v-if="adminTemplateSuratDemo">Anda sedang memakai Admin Demo. Template yang disimpan muncul di katalog publik pada sesi ini saja.</span>
        <span v-else>Hanya admin yang mengelola template. Memakai template membuka salinan, tanpa mencatat arsip atau mengambil nomor surat.</span>
    </p>
    <DaftarTemplateSurat />
</template>
