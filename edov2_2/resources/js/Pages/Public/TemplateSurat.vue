<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import DaftarTemplateSurat from '@/Components/DaftarTemplateSurat.vue';

defineOptions({ layout: PublicLayout, inheritAttrs: false });

defineProps({
    templates: { type: Array, default: null },
});
</script>

<template>
    <Head title="Template Surat Publik · EDO v2" />
    <div class="mx-auto max-w-5xl px-4 pt-10 sm:px-6 sm:pt-14 lg:px-8">
        <header>
            <span class="badge bg-brand-soft text-brand"><i class="ph-light ph-globe" aria-hidden="true"></i> Katalog publik</span>
            <h1 class="mt-3 text-3xl font-semibold tracking-[-0.04em] sm:text-4xl">Template Surat</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Pilih format surat yang disediakan admin. <strong>Pakai Template</strong> membuka salinan yang bisa diedit dan diunduh tanpa masuk atau mengubah template asli.
            </p>
        </header>
        <DaftarTemplateSurat publik :templates="templates" />
    </div>
</template>
