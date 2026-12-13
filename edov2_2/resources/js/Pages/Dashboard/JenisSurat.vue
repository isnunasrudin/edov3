<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import KodeSuratSettings from '@/Components/KodeSuratSettings.vue';
import { usePageQuery } from '@/composables/usePageQuery';
import { LINGKUP_KODE } from '@/utils/nomorSurat';

defineOptions({ layout: AppLayout, inheritAttrs: false });

defineProps({
    indexCodes: { type: Array, default: () => [] },
});

const { query, replaceQuery } = usePageQuery();
const banom = computed(() => Object.hasOwn(LINGKUP_KODE, query.value.get('banom')) ? query.value.get('banom') : 'IPNU');
</script>

<template>
    <Head title="Jenis Surat · EDO v2" />
    <PageHeader eyebrow="Data Master" title="Jenis Surat"
        description="Kelola kode indeks surat Umum, Khusus, dan Bersama untuk IPNU dan IPPNU."
        icon="ph-tag" />

    <div class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line bg-elevated/40 px-4 py-3 sm:px-5">
            <p class="text-xs text-muted">Katalog ini dipakai pada form Surat Masuk dan Surat Keluar. Perubahan tersimpan di server; kode yang sudah dipakai tidak dapat dihapus.</p>
            <div class="w-full sm:w-52">
                <label for="jenis-surat-banom" class="label">Lingkup kode</label>
                <select id="jenis-surat-banom" :value="banom" class="select" @change="replaceQuery({ banom: $event.target.value === 'IPNU' ? null : $event.target.value })">
                    <option v-for="(label, org) in LINGKUP_KODE" :key="org" :value="org">{{ label }}</option>
                </select>
            </div>
        </div>
        <KodeSuratSettings :key="banom" :banom="banom" :index-codes="indexCodes" />
    </div>
</template>
