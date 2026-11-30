<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PenomoranSuratSettings from '@/Components/PenomoranSuratSettings.vue';
import { usePageQuery } from '@/composables/usePageQuery';
import { BANOM_PIMPINAN } from '@/utils/pimpinan';
import { NOMOR_SERTIFIKAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const { query, replaceQuery } = usePageQuery();
const banom = computed(() => query.value.get('banom') === 'IPPNU' ? 'IPPNU' : 'IPNU');
const kembali = computed(() => ({
    ...(banom.value === 'IPPNU' ? { tab: 'ippnu' } : {}),
    ...(query.value.get('jenis') ? { jenis: query.value.get('jenis') } : {}),
}));
</script>

<template>
    <Head title="Pengaturan Nomor Sertifikat · EDO v2" />
    <PageHeader eyebrow="Nomor Sertifikat" title="Pengaturan Nomor Sertifikat"
        description="Atur format dan urutan nomor otomatis per banom. Pengaturan berlaku untuk nomor berikutnya dalam sesi demo."
        icon="ph-sliders-horizontal">
        <template #actions>
            <Link :href="NOMOR_SERTIFIKAT_PATH" :data="kembali" class="btn-secondary min-h-11">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Nomor Sertifikat
            </Link>
        </template>
    </PageHeader>
    <div class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line bg-elevated/40 px-4 py-3 sm:px-5">
            <p class="text-xs text-muted">Jika reset per periode, sistem memakai masa khidmat/bakti PC Trenggalek sesuai banom dan tanggal terbit.</p>
            <div class="w-full sm:w-40">
                <label for="aturan-sertifikat-banom" class="label">Banom</label>
                <select id="aturan-sertifikat-banom" :value="banom" class="select" @change="replaceQuery({ banom: $event.target.value === 'IPNU' ? null : $event.target.value })">
                    <option v-for="org in BANOM_PIMPINAN" :key="org" :value="org">{{ org }}</option>
                </select>
            </div>
        </div>
        <PenomoranSuratSettings :key="banom" :banom="banom" dokumen="sertifikat" />
    </div>
</template>
