<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import { showToast } from '@/composables/useToast';
import { formatNumber } from '@/utils/format';

const props = defineProps({
    eventId: { type: String, required: true },
    checklist: { type: Array, default: () => [] },
    attachments: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const TYPES = [
    { value: 'tor', label: 'TOR' },
    { value: 'lpj', label: 'LPJ' },
    { value: 'photo', label: 'Dokumentasi' },
    { value: 'other', label: 'Berkas lain' },
];
const single = (type) => type === 'tor' || type === 'lpj';
const typeLabel = (type) => TYPES.find((row) => row.value === type)?.label ?? 'Berkas lain';

const uploadType = ref('tor');
const sessionName = ref('');
const selectedFile = ref(null);
const fileInput = ref(null);
const error = ref('');
const deleting = ref(null);
const submitting = ref(false);

const rows = computed(() => {
    const byKey = new Map(props.attachments.map((row) => [`${row.type}:${row.session_key}`, row]));
    const used = new Set();
    const required = props.checklist.map((item) => {
        const saved = byKey.get(`${item.type}:${item.session_key}`) ?? null;
        if (saved) used.add(saved.id);

        return {
            key: `item:${item.id}`,
            label: item.label,
            type: item.type,
            sessionKey: item.session_key,
            required: item.required,
            saved,
        };
    });
    const others = props.attachments
        .filter((row) => !used.has(row.id))
        .map((saved) => ({
            key: `file:${saved.id}`,
            label: typeLabel(saved.type),
            type: saved.type,
            sessionKey: saved.session_key,
            required: false,
            saved,
        }));

    return required.concat(others);
});

const requiresSession = computed(() => !single(uploadType.value));

function resetUpload() {
    uploadType.value = 'tor';
    sessionName.value = '';
    selectedFile.value = null;
    error.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

function pick(row) {
    resetUpload();
    uploadType.value = row.type;
    sessionName.value = row.sessionKey;
    fileInput.value?.focus();
}

function onFile(event) {
    selectedFile.value = event.target.files?.[0] ?? null;
}

function submit() {
    if (!selectedFile.value) {
        error.value = 'Pilih berkas terlebih dahulu.';
        return;
    }

    error.value = '';
    submitting.value = true;

    router.post(`/dashboard/kaderisasi/${props.eventId}/berkas`, {
        attachment_type: uploadType.value,
        session_key: single(uploadType.value) ? '' : sessionName.value,
        file: selectedFile.value,
    }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            submitting.value = false;
            resetUpload();
            showToast('Berkas administrasi disimpan.', 'success');
        },
        onError: (errors) => {
            submitting.value = false;
            error.value = errors.session_key ?? errors.file ?? errors.attachment_type ?? 'Berkas gagal disimpan.';
        },
    });
}

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(`/dashboard/kaderisasi/${props.eventId}/berkas/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
            showToast('Berkas administrasi dihapus.', 'success');
        },
        onError: () => {
            deleting.value = null;
            showToast('Berkas gagal dihapus.', 'error');
        },
    });
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Administrasi Kegiatan</h2>
                <p class="mt-1 text-xs text-muted">Checklist mengikuti jenis kegiatan. Unggah berkas untuk item checklist atau tambahkan berkas lain.</p>
            </div>
            <span class="badge bg-brand-soft text-brand">{{ attachments.length }} berkas tersimpan</span>
        </div>

        <form v-if="canManage" class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="berkas-type" class="label">Jenis berkas <span class="text-danger">*</span></label>
                    <select id="berkas-type" v-model="uploadType" class="select min-h-11" @change="sessionName = ''">
                        <option v-for="row in TYPES" :key="row.value" :value="row.value">{{ row.label }}</option>
                    </select>
                </div>
                <div v-if="requiresSession">
                    <label for="berkas-session" class="label">Nama sesi / berkas <span class="text-danger">*</span></label>
                    <input id="berkas-session" v-model="sessionName" class="input min-h-11" maxlength="100" placeholder="Pembukaan" />
                </div>
                <div :class="requiresSession ? 'sm:col-span-2' : ''">
                    <label for="berkas-file" class="label">Berkas <span class="text-danger">*</span></label>
                    <input id="berkas-file" ref="fileInput" type="file" class="input min-h-11 py-2 text-xs" :accept="uploadType === 'photo' ? 'image/jpeg,image/png,image/webp' : 'application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png,image/webp'" @change="onFile" />
                    <p class="mt-1 text-[11px] text-muted">{{ uploadType === 'photo' ? 'JPG, PNG, atau WebP · maks. 10 MB.' : 'PDF, DOC, DOCX, JPG, PNG, atau WebP · maks. 20 MB.' }}</p>
                </div>
            </div>
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <p class="max-w-sm text-[11px] text-muted">Unggahan baru menggantikan berkas dengan jenis dan nama sesi yang sama.</p>
                <button type="submit" class="btn-primary min-h-11" :disabled="submitting">
                    <i class="ph-light ph-upload-simple" aria-hidden="true"></i>
                    Simpan Berkas
                </button>
            </div>
        </form>

        <div v-if="rows.length" class="overflow-x-auto">
            <table class="tbl min-w-[680px]">
                <caption class="sr-only">Daftar berkas administrasi event pengkaderan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Item</th>
                        <th scope="col" class="th">Berkas</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in rows" :key="row.key">
                        <td class="td">
                            <p class="text-sm font-semibold">{{ row.label }}</p>
                            <p v-if="row.sessionKey && !single(row.type)" class="text-[11px] text-muted">{{ row.sessionKey }}</p>
                        </td>
                        <td class="td">
                            <template v-if="row.saved">
                                <p class="max-w-64 break-all text-xs">{{ row.saved.name }}</p>
                                <p class="text-[11px] text-muted">{{ formatNumber(Math.ceil((row.saved.size ?? 0) / 1024)) }} KB</p>
                            </template>
                            <span v-else class="text-xs text-muted">—</span>
                        </td>
                        <td class="td">
                            <span v-if="row.saved" class="badge bg-success-soft text-success">Lengkap</span>
                            <span v-else class="badge border border-line bg-elevated text-muted">Belum diunggah</span>
                        </td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button v-if="canManage" type="button" class="btn-ghost btn-sm min-h-11" :aria-label="`${row.saved ? 'Ganti' : 'Unggah'} berkas ${row.label}`" @click="pick(row)">
                                    {{ row.saved ? 'Ganti' : 'Unggah' }}
                                </button>
                                <a v-if="row.saved" :href="row.saved.download_url" class="icon-btn-sm h-11 w-11" :aria-label="`Unduh ${row.saved.name}`" title="Unduh berkas">
                                    <i class="ph-light ph-download-simple" aria-hidden="true"></i>
                                </a>
                                <button v-if="canManage && row.saved" type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Hapus ${row.saved.name}`" title="Hapus berkas" @click="deleting = row.saved">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-folder-open" title="Belum ada item administrasi" description="Checklist untuk jenis kegiatan ini belum tersedia." />

        <ConfirmModal
            :open="!!deleting"
            title="Hapus berkas administrasi?"
            :message="`Berkas “${deleting?.name ?? ''}” akan dihapus dari event ini.`"
            confirm-label="Hapus berkas"
            @close="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
