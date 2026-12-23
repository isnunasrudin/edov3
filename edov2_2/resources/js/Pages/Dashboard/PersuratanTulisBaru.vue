<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import EditorLayout from '@/Layouts/EditorLayout.vue';
import SuratEditorV2 from '@/Components/SuratEditorV2.vue';
import EmptyState from '@/Components/EmptyState.vue';
import BaseModal from '@/Components/BaseModal.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { showToast } from '@/composables/useToast';
import { ambilSplashEditor, splashSiap } from '@/utils/navigationSplash';
import { ARSIP_SURAT, EDITOR_SURAT_BARU_PATH } from '@/utils/persuratan';

defineOptions({ layout: EditorLayout });

const props = defineProps({
    letter: { type: Object, default: null },
    recipientOptions: { type: Array, default: () => [] },
});

const editorRef = ref(null);
const editorVersion = ref(0);
const initialDocument = ref(props.letter?.document ?? null);
const savedAt = ref(props.letter?.updated_at ?? '');
const splash = ambilSplashEditor(EDITOR_SURAT_BARU_PATH);
const berkasInput = ref(null);
const unggah = useForm({ file: null });
const issueOpen = ref(false);
const pendingRecipient = ref(null);
const issueForm = useForm({ organizational_unit_id: null, idempotency_key: null, recipient_ids: [] });
const availableRecipients = computed(() => props.recipientOptions.filter((option) => !issueForm.recipient_ids.includes(option.value)));
const selectedRecipients = computed(() => props.recipientOptions.filter((option) => issueForm.recipient_ids.includes(option.value)));
const requiresPdf = computed(() => issueForm.recipient_ids.length > 0 && !props.letter?.berkas);

const adaDraf = computed(() => Boolean(props.letter?.id));
const savedLabel = computed(() => {
    if (!savedAt.value) return 'Belum disimpan';

    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(savedAt.value));
});

onMounted(() => {
    splashSiap(splash);
});

function saveDraft(payload = editorRef.value?.getPayload?.()) {
    if (!adaDraf.value) {
        showToast('Buat draf dari Arsip Surat Keluar terlebih dulu.', 'error');

        return;
    }

    if (!payload) return;

    router.patch(`/sh3d0w/persuratan/draf/${props.letter.id}`, {
        document: payload,
        subject: props.letter.subject,
        letter_date: props.letter.letter_date,
        index_code_id: props.letter.index_code_id,
        updated_at: props.letter.updated_at,
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            savedAt.value = new Date().toISOString();
            showToast('Draf disimpan di server.');
        },
        onError: (errors) => {
            showToast(errors.document ?? 'Draf gagal disimpan.', 'error');
        },
    });
}

function resetDraft() {
    initialDocument.value = null;
    editorVersion.value += 1;
    showToast('Editor dikosongkan. Simpan untuk menerapkan.', 'info');
}

function pilihBerkas(event) {
    const file = event.target.files?.[0];

    if (!file || !adaDraf.value) return;

    unggah.file = file;
    unggah.post(`/sh3d0w/persuratan/${props.letter.id}/berkas`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showToast('PDF terunggah.');
            event.target.value = '';
        },
        onError: (errors) => {
            showToast(errors.file ?? 'PDF gagal diunggah.', 'error');
        },
    });
}

function hapusDraf() {
    if (!adaDraf.value) return;

    router.delete(`/sh3d0w/persuratan/draf/${props.letter.id}`, { preserveScroll: true });
}

function addRecipient(id) {
    if (!id || issueForm.recipient_ids.includes(id)) return;

    issueForm.recipient_ids.push(id);
    pendingRecipient.value = null;
}

function terbitkan() {
    if (!adaDraf.value || requiresPdf.value || issueForm.processing) return;

    issueForm.organizational_unit_id = props.letter.unit.id;
    issueForm.idempotency_key ??= globalThis.crypto?.randomUUID?.() ?? `${props.letter.id}-${Date.now()}`;
    const isSending = issueForm.recipient_ids.length > 0;

    issueForm.post(`/sh3d0w/persuratan/${props.letter.id}/terbitkan`, {
        onSuccess: () => showToast(isSending ? 'Surat diterbitkan dan dikirim.' : 'Surat diterbitkan.', 'success'),
    });
}
</script>

<template>
    <Head title="Tulis Surat · Editor Baru · EDO v2" />

    <div class="h-dvh min-h-dvh overflow-hidden bg-canvas p-2 sm:p-3">
        <SuratEditorV2
            v-if="adaDraf"
            :key="editorVersion"
            ref="editorRef"
            :initial-document="initialDocument"
            @save="saveDraft"
            @reset="resetDraft"
            @ready="splashSiap(splash)"
        >
            <template #header-actions>
                <Link :href="ARSIP_SURAT.keluar.href" class="btn-secondary btn-sm min-h-10">
                    <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                    Kembali
                </Link>
                <button type="button" class="btn-secondary btn-sm min-h-10" @click="berkasInput?.click()">
                    <i class="ph-light ph-upload-simple text-base" aria-hidden="true"></i>
                    Unggah PDF
                </button>
                <input ref="berkasInput" type="file" accept="application/pdf" class="sr-only" @change="pilihBerkas" />
                <button type="button" class="btn-secondary btn-sm min-h-10" @click="hapusDraf">
                    <i class="ph-light ph-trash text-base" aria-hidden="true"></i>
                    Hapus draf
                </button>
                <button type="button" class="btn-secondary btn-sm min-h-10" @click="saveDraft()">
                    <i class="ph-light ph-floppy-disk text-base" aria-hidden="true"></i>
                    Simpan draf
                </button>
                <button type="button" class="btn-primary btn-sm min-h-10" @click="issueOpen = true">
                    <i class="ph-light ph-seal-check text-base" aria-hidden="true"></i>
                    Terbitkan
                </button>
            </template>

            <template #status-footer>
                <span>Draf server</span>
                <span aria-hidden="true">·</span>
                <span>{{ letter.unit.name }}</span>
                <span aria-hidden="true">·</span>
                <span>Terakhir disimpan: <strong class="font-semibold text-ink">{{ savedLabel }}</strong></span>
                <template v-if="letter.berkas">
                    <span aria-hidden="true">·</span>
                    <a :href="letter.berkas.url" class="font-semibold text-brand hover:underline">{{ letter.berkas.name }}</a>
                </template>
            </template>
        </SuratEditorV2>

        <div v-else class="mx-auto max-w-xl pt-16">
            <EmptyState icon="ph-file-text" title="Belum ada draf"
                description="Buat draf dari halaman Arsip Surat Keluar, lalu editor terbuka dengan dokumen yang bisa disimpan di server." />
            <div class="mt-4 flex justify-center">
                <Link :href="ARSIP_SURAT.keluar.href" class="btn-primary min-h-11">Buka Arsip Surat Keluar</Link>
            </div>
        </div>
    </div>

    <BaseModal :open="issueOpen" title="Terbitkan Surat" @close="!issueForm.processing && (issueOpen = false)">
        <form class="space-y-4" @submit.prevent="terbitkan">
            <SearchSelect id="issue-recipient" v-model="pendingRecipient" label="Penerima di EDO"
                :options="availableRecipients" placeholder="Pilih pimpinan…"
                :disabled="issueForm.processing || issueForm.recipient_ids.length >= 50" @update:model-value="addRecipient" />
            <ul v-if="selectedRecipients.length" class="divide-y divide-line">
                <li v-for="recipient in selectedRecipients" :key="recipient.value" class="flex items-center justify-between gap-3 py-1 text-sm">
                    <span>{{ recipient.label }}</span>
                    <button type="button" class="icon-btn-sm size-10" :aria-label="`Hapus penerima ${recipient.label}`"
                        :disabled="issueForm.processing" @click="issueForm.recipient_ids = issueForm.recipient_ids.filter((id) => id !== recipient.value)">
                        <i class="ph-light ph-x" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>
            <p v-if="requiresPdf" class="text-sm text-danger" role="status">Unggah PDF final di editor sebelum mengirim surat.</p>
            <p v-if="Object.keys(issueForm.errors).length" class="text-sm text-danger" role="alert">{{ Object.values(issueForm.errors).flat()[0] }}</p>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" class="btn-secondary" :disabled="issueForm.processing" @click="issueOpen = false">Batal</button>
                <button type="submit" class="btn-primary" :disabled="requiresPdf || issueForm.processing">
                    {{ selectedRecipients.length ? 'Terbitkan & Kirim' : 'Terbitkan Tanpa Mengirim' }}
                </button>
            </div>
        </form>
    </BaseModal>
</template>
