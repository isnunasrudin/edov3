<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PenomoranSuratSettings from '@/Components/PenomoranSuratSettings.vue';
import SuratBersamaSettings from '@/Components/SuratBersamaSettings.vue';
import { showToast } from '@/composables/useToast';
import { usePageQuery } from '@/composables/usePageQuery';
import { LINGKUP_KODE } from '@/utils/nomorSurat';
import { ARSIP_SURAT, JENIS_SURAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    rules: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const { query, replaceQuery } = usePageQuery();
const banom = computed(() => Object.hasOwn(LINGKUP_KODE, query.value.get('banom')) ? query.value.get('banom') : 'IPNU');
const rule = computed(() => props.rules.find((row) => row.scope === banom.value && row.index_code_id === null) ?? null);
const submitError = ref('');

function simpan(payload) {
    submitError.value = '';
    router.put(`/dashboard/persuratan/pengaturan/${banom.value}`, payload, {
        preserveScroll: true,
        onSuccess: () => showToast(`Aturan penomoran ${banom.value} disimpan.`),
        onError: (errors) => {
            submitError.value = errors.number_format ?? errors.sequence_scope ?? errors.reset_policy ?? 'Aturan gagal disimpan.';
        },
    });
}
</script>

<template>
    <Head title="Pengaturan Persuratan · EDO v2" />
    <PageHeader eyebrow="Data Master" title="Pengaturan Persuratan"
        description="Atur susunan dan urutan nomor Surat Keluar per banom. Perubahan berlaku untuk nomor berikutnya."
        icon="ph-sliders-horizontal">
        <template #actions>
            <Link :href="ARSIP_SURAT.keluar.href" class="btn-secondary min-h-11">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Surat Keluar
            </Link>
        </template>
    </PageHeader>

    <div class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line bg-elevated/40 px-4 py-3 sm:px-5">
            <div class="space-y-1">
                <p class="text-xs leading-relaxed text-muted">Format terpisah per banom. Hitungan berjalan sendiri untuk tiap Pimpinan penerbit.</p>
                <Link :href="JENIS_SURAT_PATH" :data="banom === 'IPNU' ? {} : { banom }" class="inline-flex items-center gap-1 text-xs font-semibold text-brand hover:underline">
                    Kelola kode di Data Master → Jenis Surat <i class="ph-light ph-arrow-up-right" aria-hidden="true"></i>
                </Link>
            </div>
            <div class="w-full sm:w-52">
                <label for="aturan-surat-banom" class="label">Lingkup format</label>
                <select id="aturan-surat-banom" :value="banom" class="select" @change="replaceQuery({ banom: $event.target.value === 'IPNU' ? null : $event.target.value })">
                    <option v-for="(label, org) in LINGKUP_KODE" :key="org" :value="org">{{ label }}</option>
                </select>
            </div>
        </div>
        <div v-if="banom === 'BERSAMA'" class="p-4 sm:p-5">
            <p class="mb-3 rounded-xl bg-info-soft p-3 text-xs text-info">Pengaturan Surat Bersama masih memakai sesi prototipe.</p>
            <SuratBersamaSettings />
        </div>
        <PenomoranSuratSettings v-else :key="banom" :banom="banom" :rule="rule" :can-manage="canManage" :submit-error="submitError" @submit="simpan" />
    </div>
</template>
