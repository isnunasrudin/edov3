<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { showToast } from '@/composables/useToast';
import { formatLongDate } from '@/utils/format';

defineOptions({ layout: AppLayout });
const props = defineProps({ application: Object, actions: Array, recommendation: Object, nextAction: Object, canDelete: Boolean, deleteUrl: String, saveUrl: String });
const labels = { DRAFT: 'Draf', SUBMITTED: 'Diajukan', REVISION: 'Perlu Perbaikan', PROCESSING: 'Sedang Diproses', REJECTED: 'Ditolak', ISSUED: 'Terbit' };
const actionLabels = computed(() => ({
    submit: 'Kirim Pengajuan', accept: 'Terima untuk Diproses', revise: 'Minta Perbaikan', reject: 'Tolak',
    issue: props.application.kind === 'RECOMMENDATION' ? 'Terbitkan Rekomendasi' : 'Terbitkan Pengesahan',
}));
const title = computed(() => props.application.kind === 'RECOMMENDATION' ? 'Permohonan Rekomendasi Pengesahan' : 'Permohonan Pengesahan');
const action = ref(props.actions.includes('submit') ? 'submit' : '');
const startingNext = ref(false);
const confirmDeleteOpen = ref(false);
const deleting = ref(false);
const form = useForm({ action: '', note: '', number: '', date: '', files: {}, links: {}, pdf: null });
const statusLabel = computed(() => {
    if (props.application.status === 'ISSUED') {
        return props.application.kind === 'RECOMMENDATION' ? 'Rekomendasi Diterbitkan' : 'Pengesahan Diterbitkan';
    }

    return labels[props.application.status] ?? props.application.status;
});
const eventLabel = (event) => {
    if (event.action === 'ISSUED') {
        return event.stage === 'RECOMMENDATION' ? 'Rekomendasi Diterbitkan' : 'Pengesahan Diterbitkan';
    }
    if (event.action === 'RATIFICATION_STARTED') return 'Ajukan Pengesahan';

    return labels[event.action] ?? event.action;
};
const latest = computed(() => props.application.history.find((event) => event.action === 'SUBMITTED'));

function chooseFile(slot, file) {
    delete form.links[slot];
    if (file) form.files[slot] = file;
    else delete form.files[slot];
}

function chooseRecommendation(slot, checked) {
    delete form.files[slot];
    if (checked) form.links[slot] = props.recommendation.id;
    else delete form.links[slot];
}

function startNext() {
    if (!props.nextAction || startingNext.value) return;
    startingNext.value = true;
    router.post(props.nextAction.url, { kind: props.nextAction.kind }, {
        onError: (errors) => {
            showToast(Object.values(errors).flat()[0] ?? 'Pengajuan tidak dapat dibuka.', 'error');
        },
        onFinish: () => { startingNext.value = false; },
    });
}

function deleteDraft() {
    if (!props.deleteUrl || deleting.value) return;
    deleting.value = true;
    router.delete(props.deleteUrl, {
        onError: (errors) => showToast(errors.application ?? 'Draf pengajuan gagal dihapus.', 'error'),
        onFinish: () => { deleting.value = false; confirmDeleteOpen.value = false; },
    });
}

function submit() {
    form.action = action.value;
    form.post(props.saveUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => { form.reset(); action.value = ''; },
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" icon="ph-seal-check">
        <template #actions>
            <button v-if="nextAction" type="button" class="btn-primary min-h-10" :disabled="startingNext" @click="startNext">
                {{ startingNext ? 'Membuka…' : nextAction.label }}
            </button>
            <button v-if="canDelete" type="button" class="btn-secondary min-h-10 hover:text-danger" :disabled="deleting" @click="confirmDeleteOpen = true">Hapus Draf</button>
            <Link :href="application.pengesahan_url" class="btn-secondary min-h-10">Kembali ke Pengesahan</Link>
        </template>
    </PageHeader>
    <div class="mt-6 grid gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <section class="card min-w-0 space-y-5 p-4 sm:p-6" aria-label="Detail pengajuan">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="label">Pemohon</dt><dd>{{ application.applicant }}</dd></div>
                <div><dt class="label">Pimpinan Tujuan</dt><dd>{{ application.authority }}</dd></div>
                <div><dt class="label">Periode</dt><dd><Link :href="application.period_url" class="text-brand hover:underline">{{ formatLongDate(application.term_start) }} – {{ formatLongDate(application.term_end) }}</Link></dd></div>
                <div><dt class="label">Status</dt><dd>{{ statusLabel }}</dd></div>
                <div v-if="application.request_number"><dt class="label">Surat Permohonan</dt><dd>{{ application.request_number }} · {{ formatLongDate(application.request_date) }}</dd></div>
                <div v-if="application.result_number"><dt class="label">Surat Hasil</dt><dd>{{ application.result_number }} · {{ formatLongDate(application.result_date) }}</dd><Link v-if="application.result_url" :href="application.result_url" class="text-brand hover:underline">Detail surat</Link><a v-else-if="application.result_pdf" :href="application.result_pdf" class="text-brand hover:underline">Unduh PDF</a></div>
                <div v-if="recommendation"><dt class="label">Rekomendasi PAC</dt><dd>{{ recommendation.number }}</dd></div>
            </dl>

            <section v-if="latest?.files.length" class="border-t border-line pt-4">
                <h2 class="text-sm font-bold">Lampiran Terakhir</h2>
                <ul class="mt-2 divide-y divide-line">
                    <li v-for="file in latest.files" :key="file.label" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                        <div>{{ file.label }} <span class="text-xs text-muted">· {{ file.source === 'LINK' ? 'Rekomendasi EDO' : 'Dokumen Luar EDO' }}</span></div>
                        <a :href="file.url" class="break-all text-brand hover:underline">{{ file.name }}</a>
                    </li>
                </ul>
            </section>

            <form v-if="actions.includes('submit')" class="space-y-4 border-t border-line pt-4" @submit.prevent="submit">
                <div v-if="!application.request_number" class="grid gap-3 sm:grid-cols-2">
                    <div><label for="request-number" class="label">Nomor Surat Permohonan</label><input id="request-number" v-model="form.number" class="input" maxlength="160" required /></div>
                    <div><label for="request-date" class="label">Tanggal Surat</label><input id="request-date" v-model="form.date" class="input" type="date" required /></div>
                </div>
                <div v-for="(item, slot) in application.checklist" :key="slot" class="space-y-2">
                    <label class="label" :for="item.source === 'LINK' ? `request-link-${slot}` : `request-file-${slot}`">{{ item.name }} <span v-if="item.required" class="text-danger">*</span></label>
                    <input v-if="item.source !== 'LINK'" :id="`request-file-${slot}`" :key="Boolean(form.links[slot])" type="file" accept=".pdf,.docx" class="input py-2" :disabled="Boolean(form.links[slot])" @change="chooseFile(slot, $event.target.files[0])" />
                    <label v-if="recommendation && item.source !== 'UPLOAD'" class="flex items-center gap-2 text-sm">
                        <input :id="`request-link-${slot}`" :checked="Boolean(form.links[slot])" type="checkbox" @change="chooseRecommendation(slot, $event.target.checked)" />
                        Gunakan Rekomendasi {{ recommendation.number }}
                    </label>
                    <p v-else-if="item.source === 'LINK'" class="text-sm text-muted">Rekomendasi PAC untuk periode ini belum terbit.</p>
                    <p v-if="application.attachments[slot]" class="text-xs text-muted">Tersimpan: {{ application.attachments[slot].name }}</p>
                </div>
                <button class="btn-primary" type="submit" :disabled="form.processing">{{ application.status === 'REVISION' ? 'Kirim Ulang Pengajuan' : 'Kirim Pengajuan' }}</button>
            </form>

            <section v-else-if="actions.length" class="space-y-3 border-t border-line pt-4">
                <div class="flex flex-wrap gap-2">
                    <button v-for="option in actions" :key="option" type="button" class="btn-secondary" :aria-pressed="action === option" @click="action = option">{{ actionLabels[option] }}</button>
                </div>
                <form v-if="action && actions.includes(action)" class="space-y-3" @submit.prevent="submit">
                    <div v-if="action === 'issue'" class="grid gap-3 sm:grid-cols-2">
                        <div><label for="result-number" class="label">Nomor Surat Hasil</label><input id="result-number" v-model="form.number" class="input" maxlength="160" required /></div>
                        <div><label for="result-date" class="label">Tanggal Terbit</label><input id="result-date" v-model="form.date" class="input" type="date" required /></div>
                        <div class="sm:col-span-2"><label for="result-file" class="label">PDF Surat yang Ditandatangani</label><input id="result-file" type="file" class="input py-2" accept=".pdf" required @change="form.pdf = $event.target.files[0] ?? null" /></div>
                    </div>
                    <div v-if="action === 'revise' || action === 'reject'"><label for="review-note" class="label">Catatan</label><textarea id="review-note" v-model="form.note" class="input min-h-20" maxlength="2000" required /></div>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Konfirmasi {{ actionLabels[action] }}</button>
                </form>
            </section>
            <ul v-if="form.hasErrors" role="alert" class="space-y-1 rounded-lg bg-danger-soft p-3 text-sm text-danger"><li v-for="(error, key) in form.errors" :key="key">{{ error }}</li></ul>
        </section>
        <aside class="card self-start p-4 sm:p-5">
            <h2 class="text-sm font-bold">Riwayat Pengajuan</h2>
            <p v-if="!application.history.length" class="mt-2 text-sm text-muted">Pengajuan belum dikirim.</p>
            <ol v-else class="mt-2 divide-y divide-line">
                <li v-for="event in application.history" :key="event.id" class="space-y-1 py-3">
                    <p class="text-sm font-semibold">{{ eventLabel(event) }}</p>
                    <p class="text-xs text-muted">{{ event.actor }} · {{ formatLongDate(event.date.slice(0, 10)) }}<span v-if="event.stage"> · {{ event.stage === 'RECOMMENDATION' ? 'Tahap Rekomendasi' : 'Tahap Pengesahan' }}</span></p>
                    <p v-if="event.note" class="whitespace-pre-wrap break-words text-sm">{{ event.note }}</p>
                    <a v-for="file in event.files" :key="file.label" :href="file.url" class="block break-all text-xs text-brand hover:underline">{{ file.label }}: {{ file.name }}</a>
                </li>
            </ol>
        </aside>
    </div>

    <ConfirmModal :open="confirmDeleteOpen" title="Hapus draf pengajuan?"
        message="Draf pengajuan yang belum pernah dikirim akan dihapus permanen."
        confirm-label="Hapus Draf"
        @close="!deleting && (confirmDeleteOpen = false)" @confirm="deleteDraft" />
</template>
