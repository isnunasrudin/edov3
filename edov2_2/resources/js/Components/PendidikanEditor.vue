<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import PendidikanFormFields from './PendidikanFormFields.vue';
import EmptyState from './EmptyState.vue';
import { showToast } from '@/composables/useToast';

const props = defineProps({ profile: { type: Object, required: true } });

const editing = ref(null);
const formOpen = ref(false);
const error = ref('');
const deletingId = ref(null);

watch(() => props.profile, () => {
    if (formOpen.value) formOpen.value = false;
    editing.value = null;
    error.value = '';
}, { deep: true });

function bukaForm(row = null) {
    editing.value = row;
    error.value = '';
    formOpen.value = true;
}

function simpan(payload) {
    const url = editing.value
        ? `/dashboard/pribadi/pendidikan/${editing.value.id}`
        : '/dashboard/pribadi/pendidikan';
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
            editing.value = null;
            showToast('Riwayat pendidikan disimpan.');
        },
        onError: (errors) => {
            error.value = errors.level ?? errors.institution_name ?? 'Pendidikan gagal disimpan.';
        },
    };

    editing.value ? router.patch(url, payload, options) : router.post(url, payload, options);
}

function hapus(row) {
    if (deletingId.value !== null) return;

    deletingId.value = row.id;
    router.delete(`/dashboard/pribadi/pendidikan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Riwayat pendidikan dihapus.'),
        onError: () => showToast('Pendidikan gagal dihapus.', 'error'),
        onFinish: () => { deletingId.value = null; },
    });
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3 sm:px-5">
            <div>
                <h2 class="text-sm font-bold">Riwayat pendidikan</h2>
                <p class="mt-0.5 text-xs text-muted">Catat jenjang, institusi, dan tahun pendidikan Anda.</p>
            </div>
            <button type="button" class="btn-secondary min-h-10" @click="bukaForm()">
                <i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Pendidikan
            </button>
        </div>

        <div v-if="formOpen" class="border-b border-line bg-elevated/30 p-4 sm:p-5">
            <div class="mb-3 flex items-center justify-between gap-2">
                <p class="text-xs font-semibold">{{ editing ? 'Ubah pendidikan' : 'Tambah pendidikan' }}</p>
                <button type="button" class="text-[11px] font-semibold text-muted hover:text-ink" @click="formOpen = false">Tutup form</button>
            </div>
            <PendidikanFormFields :row="editing" :error="error" @submit="simpan" @cancel="formOpen = false" />
        </div>

        <div v-if="profile.education.length" class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <thead class="bg-elevated/70"><tr><th class="th">Jenjang</th><th class="th">Institusi</th><th class="th">Tahun</th><th class="th">Status</th><th class="th text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in profile.education" :key="row.id">
                        <td class="td text-xs font-semibold">{{ row.level }}</td>
                        <td class="td text-xs">{{ row.institution_name }}<span v-if="row.field_of_study"> · {{ row.field_of_study }}</span></td>
                        <td class="td text-xs">{{ row.start_year ?? '—' }}–{{ row.end_year ?? '—' }}</td>
                        <td class="td text-xs">{{ row.status ?? '—' }}</td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button type="button" class="icon-btn-sm h-10 w-10" aria-label="Ubah pendidikan" @click="bukaForm(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                <button type="button" class="icon-btn-sm h-10 w-10 hover:text-danger disabled:cursor-wait disabled:opacity-40" aria-label="Hapus pendidikan" :disabled="deletingId === row.id" @click="hapus(row)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else class="py-10" icon="ph-graduation-cap" title="Belum ada riwayat pendidikan" description="Tambahkan riwayat pendidikan pertama Anda." />
    </div>
</template>
