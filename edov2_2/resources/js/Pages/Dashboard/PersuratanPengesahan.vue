<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { showToast } from '@/composables/useToast';
import { formatDate } from '@/utils/format';

defineOptions({ layout: AppLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    canApply: { type: Boolean, default: false },
    canReview: { type: Boolean, default: false },
    wizardUrl: { type: String, default: '' },
    ownApplications: { type: Array, default: () => [] },
    incomingApplications: { type: Array, default: () => [] },
});

const busy = ref('');
const deleteTarget = ref(null);
const deleteProcessing = ref(false);
const incomingTitle = computed(() => props.unit.level === 'pac' ? 'Permintaan Rekomendasi Pengesahan Masuk' : 'Permohonan Pengesahan Masuk');

function startApplication(url, kind, key) {
    if (busy.value) return;
    busy.value = key;
    router.post(url, { kind }, {
        onError: (errors) => showToast(Object.values(errors).flat()[0] ?? 'Pengajuan tidak dapat dibuka.', 'error'),
        onFinish: () => { busy.value = ''; },
    });
}

function askDeleteApplication(row) {
    if (deleteProcessing.value) return;
    deleteTarget.value = row;
}

function confirmDeleteApplication() {
    const target = deleteTarget.value;
    if (!target || deleteProcessing.value) return;
    deleteProcessing.value = true;
    router.delete(target.delete_url, {
        preserveScroll: true,
        onSuccess: () => showToast('Draf pengajuan dihapus.'),
        onError: (errors) => showToast(errors.application ?? 'Draf pengajuan gagal dihapus.', 'error'),
        onFinish: () => {
            deleteProcessing.value = false;
            deleteTarget.value = null;
        },
    });
}

function periodLabel(period) {
    const range = `${formatDate(period.start)} – ${formatDate(period.end)}`;

    return period.term_number ? `${range} · Kepengurusan ke-${period.term_number}` : range;
}
</script>

<template>
    <Head title="Pengesahan · Persuratan" />
    <PageHeader eyebrow="Persuratan" title="Pengesahan" icon="ph-seal-check"
        :description="`Alur rekomendasi dan pengesahan kepengurusan untuk ${unit.name}.`">
        <template #actions>
            <Link v-if="canApply" :href="wizardUrl" class="btn-primary min-h-11">
                <i class="ph-light ph-path text-base" aria-hidden="true"></i> Buat Pengajuan
            </Link>
            <Link href="/sh3d0w/persuratan/surat-masuk" class="btn-secondary min-h-11">Surat Masuk</Link>
            <Link href="/sh3d0w/persuratan/surat-keluar" class="btn-secondary min-h-11">Surat Keluar</Link>
        </template>
    </PageHeader>

    <section v-if="ownApplications.length || canApply" class="card mt-6 overflow-hidden" aria-label="Pengajuan saya">
        <div class="border-b border-line px-4 py-4 sm:px-5">
            <h2 class="text-sm font-bold">Pengajuan Saya</h2>
            <p class="mt-1 text-xs text-muted">Status permohonan dan langkah berikutnya untuk {{ unit.name }}.</p>
        </div>
        <div v-if="ownApplications.length" class="overflow-x-auto" role="region" aria-label="Tabel pengajuan saya" tabindex="0">
            <table class="tbl w-full min-w-[840px]">
                <caption class="sr-only">Riwayat pengajuan {{ unit.name }}</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Dokumen</th>
                        <th scope="col" class="th">Periode</th>
                        <th scope="col" class="th">Tujuan</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in ownApplications" :key="row.id" class="hover:bg-elevated/60">
                        <td class="td text-xs">
                            <p class="font-semibold">{{ row.kind_label }}</p>
                            <p v-if="row.request_number" class="mt-0.5 font-mono text-[11px] text-muted">{{ row.request_number }}</p>
                            <p v-if="row.recommendation_number" class="mt-0.5 font-mono text-[11px] text-muted">Rekomendasi: {{ row.recommendation_number }}</p>
                            <p v-if="row.result_number" class="mt-0.5 font-mono text-[11px] text-muted">Hasil: {{ row.result_number }}</p>
                        </td>
                        <td class="td text-xs">{{ periodLabel(row.period) }}</td>
                        <td class="td text-xs">{{ row.authority }}</td>
                        <td class="td text-xs">
                            <StatusBadge :status="row.status_label" />
                            <p v-if="row.latest_note" class="mt-1 max-w-56 whitespace-pre-wrap break-words text-[11px] text-muted">{{ row.latest_note }}</p>
                        </td>
                        <td class="td">
                            <div class="flex flex-wrap justify-end gap-2">
                                <button v-if="row.next_action" type="button" class="btn-primary btn-sm min-h-10"
                                    :disabled="!!busy"
                                    @click="startApplication(row.next_action.url, row.next_action.kind, `next-${row.id}`)">
                                    {{ busy === `next-${row.id}` ? 'Membuka…' : row.next_action.label }}
                                </button>
                                <Link :href="row.detail_url" class="btn-secondary btn-sm min-h-10">{{ row.action_label }}</Link>
                                <button v-if="row.can_delete" type="button" class="btn-secondary btn-sm min-h-10 hover:text-danger"
                                    :disabled="deleteProcessing" @click="askDeleteApplication(row)">Hapus Draf</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="p-4 text-sm text-muted sm:p-5">
            Belum ada pengajuan untuk {{ unit.name }}.
            <Link v-if="canApply" :href="wizardUrl" class="font-semibold text-brand hover:underline">Mulai wizard pengajuan</Link>
        </p>
    </section>

    <section v-if="canReview || incomingApplications.length" class="card mt-6 overflow-hidden" aria-label="Permintaan masuk">
        <div class="border-b border-line px-4 py-4 sm:px-5">
            <h2 class="text-sm font-bold">{{ incomingTitle }}</h2>
            <p class="mt-1 text-xs text-muted">Periksa berkas, minta perbaikan, atau terbitkan surat hasil.</p>
        </div>
        <div v-if="incomingApplications.length" class="overflow-x-auto" role="region" aria-label="Tabel permintaan masuk" tabindex="0">
            <table class="tbl w-full min-w-[820px]">
                <caption class="sr-only">{{ incomingTitle }}</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Dokumen</th>
                        <th scope="col" class="th">Pemohon</th>
                        <th scope="col" class="th">Periode</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in incomingApplications" :key="row.id" class="hover:bg-elevated/60">
                        <td class="td text-xs">
                            <p class="font-semibold">{{ row.kind_label }}</p>
                            <p v-if="row.request_number" class="mt-0.5 font-mono text-[11px] text-muted">{{ row.request_number }}</p>
                            <p v-if="row.recommendation_number" class="mt-0.5 font-mono text-[11px] text-muted">Rekomendasi: {{ row.recommendation_number }}</p>
                            <p v-if="row.result_number" class="mt-0.5 font-mono text-[11px] text-muted">Hasil: {{ row.result_number }}</p>
                        </td>
                        <td class="td text-xs font-medium">{{ row.applicant }}</td>
                        <td class="td text-xs">{{ periodLabel(row.period) }}</td>
                        <td class="td text-xs">
                            <StatusBadge :status="row.status_label" />
                            <p v-if="row.action_required" class="mt-1 text-[11px] font-semibold text-accent">Perlu ditindaklanjuti</p>
                            <p v-if="row.latest_note" class="mt-1 max-w-56 whitespace-pre-wrap break-words text-[11px] text-muted">{{ row.latest_note }}</p>
                        </td>
                        <td class="td text-right">
                            <Link :href="row.detail_url" :class="['btn-sm min-h-10', row.action_required ? 'btn-primary' : 'btn-secondary']">{{ row.action_label }}</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="p-4 text-sm text-muted sm:p-5">Belum ada permohonan masuk.</p>
    </section>

    <ConfirmModal :open="!!deleteTarget" title="Hapus draf pengajuan?"
        :message="`Draf ${deleteTarget?.kind_label ?? 'pengajuan'} untuk ${deleteTarget?.period ? `${formatDate(deleteTarget.period.start)} – ${formatDate(deleteTarget.period.end)}` : 'periode ini'} akan dihapus permanen.`"
        confirm-label="Hapus Draf"
        @close="!deleteProcessing && (deleteTarget = null)" @confirm="confirmDeleteApplication" />
</template>
