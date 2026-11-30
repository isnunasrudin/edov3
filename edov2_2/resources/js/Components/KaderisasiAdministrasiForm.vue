<script setup>
import { computed, ref, shallowRef, useId, watch } from 'vue';
import ConfirmModal from './ConfirmModal.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import StatusBadge from './StatusBadge.vue';
import { kaderisasi } from '@/stores/dashboard';
import { adminAccept } from '@/stores/kaderisasi';
import { adminFileKey, ADMIN_TYPES, singleAdminFile } from '@/stores/kaderisasiReferensi';
import { showToast } from '@/composables/useToast';
import { downloadFile } from '@/utils/export';
import { formatNumber } from '@/utils/format';
import { pickImageAttachment } from '@/utils/imageCrop';

const props = defineProps({ programId: { type: String, required: true } });
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const type = ref('tor');
const sessionName = ref('');
const file = shallowRef(null);
const fileInput = ref(null);
const imageEditor = ref(null);
const maxFileMb = computed(() => type.value === 'photo' ? 10 : 20);
const deleting = ref(null);
const error = ref('');
const selectedKey = ref(null);
const requiresSession = computed(() => !singleAdminFile(type.value));

const files = computed(() => kaderisasi.daftarBerkas(props.programId));
const checklist = computed(() => kaderisasi.kebutuhanBerkas(props.programId));
const selectedItem = computed(() => checklist.value.find((row) => row.key === selectedKey.value));
const rows = computed(() => {
    const used = new Set();
    const byTypeAndSession = new Map(files.value.map((row) => [adminFileKey(row.type, row.sessionName), row]));
    const required = checklist.value.map((item) => {
        const saved = byTypeAndSession.get(adminFileKey(item.type, item.sessionName));
        if (saved) used.add(saved.id);
        return { key: `item:${item.key}`, item, saved, label: item.label, sessionName: item.perMaterial ? '' : item.sessionName };
    });
    const others = files.value.filter((row) => !used.has(row.id)).map((saved) => ({
        key: `file:${saved.id}`, item: null, saved,
        label: ADMIN_TYPES.find((row) => row.value === saved.type)?.label ?? 'Berkas lain',
        sessionName: saved.sessionName.startsWith('material:') ? 'Berkas materi di luar checklist' : saved.sessionName,
    }));
    return required.concat(others);
});

function resetForm() {
    selectedKey.value = null;
    sessionName.value = '';
    file.value = null;
    error.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

function useItem(item) {
    resetForm();
    type.value = item.type;
    selectedKey.value = item.key;
    sessionName.value = item.sessionName;
    fileInput.value?.focus();
}

watch(selectedItem, (item) => {
    if (selectedKey.value && !item) resetForm();
    else if (item && (item.type !== type.value || item.sessionName !== sessionName.value)) resetForm();
});

async function selectFile(event) {
    const selected = await pickImageAttachment(event.target, imageEditor.value);
    if (!selected) return;
    file.value = selected;
    error.value = '';
}

function upload() {
    const result = kaderisasi.simpanBerkas(props.programId, { type: type.value, sessionName: sessionName.value, file: file.value });
    error.value = result.error ?? '';
    if (!result.berkas) return;
    resetForm();
    showToast('Berkas administrasi disimpan di sesi ini.', 'success');
}

function download(row) {
    if (row.file) downloadFile(row.file.name, row.file, row.file.type);
}

function confirmDelete() {
    if (!deleting.value) return;
    const removed = kaderisasi.hapusBerkas(props.programId, deleting.value.id);
    deleting.value = null;
    showToast(removed ? 'Berkas administrasi dihapus.' : 'Berkas tidak ditemukan pada event ini.', removed ? 'success' : 'error');
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Administrasi Kegiatan</h2>
                <p class="mt-1 text-xs text-muted">Checklist mengikuti template jenis kegiatan. Unggah berkas untuk item checklist atau tambahkan berkas di luar checklist. Berkas hanya tersedia di sesi ini.</p>
            </div>
            <span class="badge bg-brand-soft text-brand">{{ files.length }} berkas tersimpan</span>
        </div>

        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" novalidate @submit.prevent="upload">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label :for="field('type')" class="label">Jenis berkas <span class="text-danger">*</span></label>
                    <select :id="field('type')" v-model="type" class="select min-h-11" :disabled="!!selectedItem" required @change="resetForm">
                        <option v-for="group in ADMIN_TYPES" :key="group.value" :value="group.value">{{ group.label }}</option>
                    </select>
                </div>
                <div v-if="selectedItem">
                    <p class="label">Item checklist</p>
                    <p class="text-xs font-semibold">{{ selectedItem.label }}</p>
                    <button type="button" class="btn-ghost btn-sm min-h-11" @click="resetForm">Unggah di luar checklist</button>
                </div>
                <div v-else-if="requiresSession">
                    <label :for="field('session')" class="label">{{ type === 'photo' ? 'Nama sesi' : 'Nama berkas' }} <span class="text-danger">*</span></label>
                    <input :id="field('session')" v-model="sessionName" class="input min-h-11" :placeholder="type === 'photo' ? 'Pembukaan' : 'Surat Pengesahan'" maxlength="100" required />
                </div>
                <div :class="requiresSession && 'sm:col-span-2'">
                    <label :for="field('file')" class="label">Pilih berkas <span class="text-danger">*</span></label>
                    <input :id="field('file')" ref="fileInput" type="file" class="input min-h-11 py-2 text-xs" :accept="adminAccept(type).join(',')" :aria-describedby="field('hint')" :required="!file" @change="selectFile" />
                    <p :id="field('hint')" class="mt-1 text-[11px] text-muted">{{ type === 'photo' ? 'JPG, PNG, atau WebP · maks. 10 MB' : 'PDF, DOC, DOCX, JPG, PNG, atau WebP · maks. 20 MB' }}. Gambar bisa diedit atau dibiarkan asli.</p>
                    <p v-if="file" class="mt-1 break-all text-xs font-semibold" role="status">Berkas terpilih: {{ file.name }}</p>
                    <ImageCropDialog ref="imageEditor" title="Atur Gambar Lampiran" :max-input-mb="maxFileMb" :max-output-mb="maxFileMb" :max-dimension="2400" allow-original />
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <p class="max-w-sm text-[11px] text-muted">Unggahan baru menggantikan TOR/LPJ sebelumnya atau berkas dengan jenis dan nama sesi yang sama.</p>
                <button type="submit" class="btn-primary min-h-11"><i class="ph-light ph-upload-simple" aria-hidden="true"></i> Simpan Berkas</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <caption class="sr-only">Daftar berkas administrasi event pengkaderan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Jenis</th>
                        <th scope="col" class="th">Berkas</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in rows" :key="row.key">
                        <td class="td">
                            <p class="text-sm font-semibold">{{ row.label }}</p>
                            <p v-if="row.sessionName" class="break-words text-[11px] text-muted">{{ row.sessionName }}</p>
                        </td>
                        <td class="td">
                            <template v-if="row.saved">
                                <p class="max-w-64 break-all text-xs">{{ row.saved.file.name }}</p>
                                <p class="text-[11px] text-muted">{{ formatNumber(Math.ceil(row.saved.file.size / 1024)) }} KB</p>
                            </template>
                            <span v-else class="text-xs text-muted">—</span>
                        </td>
                        <td class="td"><StatusBadge :status="row.saved ? (row.item ? 'Lengkap' : 'Tersimpan') : 'Belum diunggah'" /></td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button v-if="row.item" type="button" class="btn-ghost btn-sm min-h-11" :aria-label="`${row.saved ? 'Ganti' : 'Pilih'} berkas ${row.label}`" @click="useItem(row.item)">{{ row.saved ? 'Ganti' : 'Unggah' }}</button>
                                <template v-if="row.saved">
                                    <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Unduh ${row.saved.file.name}`" title="Unduh berkas" @click="download(row.saved)"><i class="ph-light ph-download-simple" aria-hidden="true"></i></button>
                                    <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Hapus ${row.saved.file.name}`" title="Hapus berkas" @click="deleting = row.saved"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                </template>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!rows.length"><td colspan="4" class="td text-xs text-muted">Belum ada item checklist atau berkas tersimpan.</td></tr>
                </tbody>
            </table>
        </div>

        <ConfirmModal
            :open="!!deleting"
            title="Hapus berkas administrasi?"
            :message="`Berkas “${deleting?.file?.name ?? ''}” akan dihapus dari event ini.`"
            confirm-label="Hapus berkas"
            @close="deleting = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
