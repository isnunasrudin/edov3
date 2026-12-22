<script setup>
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import { showToast } from '@/composables/useToast';
import { formatDate } from '@/utils/format';
import { banomFromGender } from '@/utils/anggota';

const props = defineProps({
    eventId: { type: String, required: true },
    participants: { type: Array, default: () => [] },
    banoms: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const accepted = computed(() => props.participants.filter((row) => row.status === 'OK'));
const withNumbers = computed(() => accepted.value.filter((row) => row.certificate).length);

const editing = ref(null);
const deleting = ref(null);
const fileEditing = ref(null);
const fileDeleting = ref(null);
const fileInput = ref(null);
const fileError = ref('');
const error = ref('');
const form = reactive({ banom: '', issue_date: new Date().toISOString().slice(0, 10) });

const suggestedBanom = (row) => banomFromGender(row.member_gender) ?? 'IPNU';

function openForm(row) {
    editing.value = row;
    form.banom = props.banoms.includes(suggestedBanom(row)) ? suggestedBanom(row) : (props.banoms[0] ?? '');
    form.issue_date = new Date().toISOString().slice(0, 10);
    error.value = '';
}

function submit() {
    if (!editing.value) return;

    error.value = '';

    router.post(`/dashboard/kaderisasi/${props.eventId}/sertifikat/${editing.value.id}`, {
        banom: form.banom,
        issue_date: form.issue_date,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
            showToast('Nomor sertifikat diterbitkan.');
        },
        onError: (errors) => {
            error.value = errors.certificate ?? errors.banom ?? errors.issue_date ?? 'Nomor gagal diterbitkan.';
        },
    });
}

function openFile(row) {
    fileEditing.value = row;
    fileError.value = '';
    if (fileInput.value) fileInput.value.value = '';
}

function submitFile() {
    if (!fileEditing.value) return;

    const file = fileInput.value?.files?.[0];

    if (!file) {
        fileError.value = 'Pilih berkas terlebih dahulu.';
        return;
    }

    fileError.value = '';

    router.post(`/dashboard/kaderisasi/${props.eventId}/sertifikat/${fileEditing.value.id}/berkas`, { file }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            fileEditing.value = null;
            showToast('Berkas sertifikat disimpan.');
        },
        onError: (errors) => {
            fileError.value = errors.file ?? 'Berkas gagal disimpan.';
        },
    });
}

function removeFile() {
    if (!fileDeleting.value) return;

    router.delete(`/dashboard/kaderisasi/${props.eventId}/sertifikat/${fileDeleting.value.id}/berkas`, {
        preserveScroll: true,
        onSuccess: () => {
            fileDeleting.value = null;
            showToast('Berkas sertifikat dihapus.');
        },
        onError: () => {
            fileDeleting.value = null;
            showToast('Berkas gagal dihapus.', 'error');
        },
    });
}

function confirmVoid() {
    if (!deleting.value) return;

    router.delete(`/dashboard/kaderisasi/${props.eventId}/sertifikat/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
            showToast('Nomor sertifikat dibatalkan.');
        },
        onError: () => {
            deleting.value = null;
            showToast('Nomor gagal dibatalkan.', 'error');
        },
    });
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Nomor Sertifikat</h2>
                <p class="mt-1 text-xs text-muted">Satu nomor aktif per peserta disetujui. Nomor dibatalkan tetap tersimpan dan nomor baru melanjutkan seri.</p>
            </div>
            <span class="badge bg-brand-soft text-brand">{{ withNumbers }} / {{ accepted.length }} bernomor</span>
        </div>

        <div v-if="accepted.length" class="overflow-x-auto">
            <table class="tbl min-w-[720px]">
                <caption class="sr-only">Nomor sertifikat peserta</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Peserta</th>
                        <th scope="col" class="th">Banom</th>
                        <th scope="col" class="th">Nomor</th>
                        <th scope="col" class="th">Terbit</th>
                        <th scope="col" class="th">Berkas</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in accepted" :key="row.id">
                        <td class="td text-sm font-semibold">{{ row.member_name ?? '—' }}</td>
                        <td class="td text-xs">{{ banomFromGender(row.member_gender) ?? 'IPNU' }}</td>
                        <td class="td">
                            <span v-if="row.certificate" class="block break-all font-mono text-xs font-semibold">{{ row.certificate.number }}</span>
                            <span v-else class="text-xs text-muted">—</span>
                        </td>
                        <td class="td text-xs">{{ row.certificate ? formatDate(row.certificate.issue_date) : '—' }}</td>
                        <td class="td">
                            <div class="flex flex-wrap items-center gap-1">
                                <a v-if="row.certificate_file" :href="row.certificate_file.download_url" class="max-w-40 truncate text-xs font-semibold text-brand hover:underline">{{ row.certificate_file.name }}</a>
                                <span v-else class="text-xs text-muted">—</span>
                                <button v-if="canManage" type="button" class="btn-ghost btn-sm min-h-10" @click="openFile(row)">
                                    {{ row.certificate_file ? 'Ganti' : 'Unggah' }}
                                </button>
                                <button v-if="canManage && row.certificate_file" type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" :aria-label="`Hapus berkas ${row.member_name ?? 'peserta'}`" title="Hapus berkas" @click="fileDeleting = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button v-if="canManage && !row.certificate" type="button" class="btn-ghost btn-sm min-h-11" @click="openForm(row)">
                                    <i class="ph-light ph-certificate" aria-hidden="true"></i>
                                    Terbitkan
                                </button>
                                <button v-if="canManage && row.certificate" type="button" class="btn-ghost btn-sm min-h-11 text-danger" @click="deleting = row.certificate">
                                    <i class="ph-light ph-x-circle" aria-hidden="true"></i>
                                    Batalkan
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-certificate" title="Belum ada peserta disetujui" description="Setujui pendaftaran peserta sebelum menerbitkan nomor sertifikat." />

        <BaseModal :open="!!editing" title="Terbitkan Nomor Sertifikat" subtitle="Nomor mengikuti pengaturan banom dan seri jenis pengkaderan." @close="editing = null">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
                <div class="rounded-xl border border-line bg-elevated/50 p-3">
                    <p class="text-[11px] text-muted">Peserta</p>
                    <p class="text-sm font-semibold">{{ editing?.member_name ?? '—' }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="sertifikat-banom" class="label">Banom penerbit <span class="text-danger">*</span></label>
                        <select id="sertifikat-banom" v-model="form.banom" class="select min-h-11" required>
                            <option v-for="banom in banoms" :key="banom" :value="banom">{{ banom }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="sertifikat-date" class="label">Tanggal terbit <span class="text-danger">*</span></label>
                        <input id="sertifikat-date" v-model="form.issue_date" type="date" class="input min-h-11" required />
                    </div>
                </div>
                <p class="text-[11px] text-muted">Seri berjalan per jenis pengkaderan; nomor yang dibatalkan tidak dipakai ulang.</p>
                <div class="flex justify-end gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" @click="editing = null">Batal</button>
                    <button type="submit" class="btn-primary min-h-11">Terbitkan</button>
                </div>
            </form>
        </BaseModal>

        <BaseModal :open="!!fileEditing" :title="`Berkas Sertifikat ${fileEditing?.member_name ?? 'Peserta'}`" subtitle="PDF, JPG, PNG, atau WebP · maks. 10 MB." @close="fileEditing = null">
            <form class="space-y-4 p-5" @submit.prevent="submitFile">
                <p v-if="fileError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ fileError }}</p>
                <div>
                    <label for="sertifikat-berkas" class="label">Berkas</label>
                    <input id="sertifikat-berkas" ref="fileInput" type="file" class="input min-h-11 py-2 text-xs" accept="application/pdf,image/jpeg,image/png,image/webp" />
                </div>
                <div class="flex justify-end gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" @click="fileEditing = null">Batal</button>
                    <button type="submit" class="btn-primary min-h-11">Simpan Berkas</button>
                </div>
            </form>
        </BaseModal>

        <ConfirmModal
            :open="!!fileDeleting"
            title="Hapus berkas sertifikat?"
            :message="`Berkas “${fileDeleting?.certificate_file?.name ?? ''}” akan dihapus dari event ini.`"
            confirm-label="Hapus berkas"
            @close="fileDeleting = null"
            @confirm="removeFile"
        />

        <ConfirmModal
            :open="!!deleting"
            title="Batalkan nomor sertifikat?"
            :message="`Nomor “${deleting?.number ?? ''}” akan ditandai batal. Nomor tetap tersimpan sebagai riwayat.`"
            confirm-label="Batalkan nomor"
            @close="deleting = null"
            @confirm="confirmVoid"
        />
    </div>
</template>
