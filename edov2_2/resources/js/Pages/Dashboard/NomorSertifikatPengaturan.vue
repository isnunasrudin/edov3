<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PenomoranSuratSettings from '@/Components/PenomoranSuratSettings.vue';
import { usePageQuery } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { BANOM_PIMPINAN } from '@/utils/pimpinan';
import { NOMOR_SERTIFIKAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    rules: { type: Array, required: true },
    canManage: { type: Boolean, default: false },
});

const { query, replaceQuery } = usePageQuery();
const banom = computed(() => query.value.get('banom') === 'IPPNU' ? 'IPPNU' : 'IPNU');
const rule = computed(() => props.rules.find((row) => row.organization_code === banom.value) ?? null);
const submitError = ref('');
const kembali = computed(() => ({
    ...(banom.value === 'IPPNU' ? { tab: 'ippnu' } : {}),
    ...(query.value.get('jenis') ? { jenis: query.value.get('jenis') } : {}),
}));

function simpan(payload) {
    submitError.value = '';

    router.put(`/dashboard/persuratan/nomor-sertifikat/pengaturan/${banom.value}`, payload, {
        preserveScroll: true,
        onSuccess: () => showToast(`Aturan penomoran ${banom.value} disimpan.`),
        onError: (errors) => {
            submitError.value = errors.number_format ?? errors.reset_policy ?? errors.minimum_digits ?? 'Aturan gagal disimpan.';
        },
    });
}
</script>

<template>
    <Head title="Pengaturan Nomor Sertifikat · EDO v2" />
    <PageHeader eyebrow="Nomor Sertifikat" title="Pengaturan Nomor Sertifikat"
        description="Atur format dan urutan nomor otomatis per banom. Perubahan berlaku untuk nomor berikutnya; nomor yang sudah terbit tidak diubah."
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
        <p v-if="!canManage" class="border-b border-line bg-info-soft px-4 py-3 text-xs text-info sm:px-5">
            Akun ini hanya dapat melihat aturan. Perubahan memerlukan kapabilitas pengaturan.
        </p>
        <PenomoranSuratSettings :key="banom" :banom="banom" dokumen="sertifikat" :rule="rule" :can-manage="canManage" :submit-error="submitError" @submit="simpan" />
    </div>
</template>
