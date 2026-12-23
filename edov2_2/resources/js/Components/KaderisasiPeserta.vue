<script setup>
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import StatusBadge from './StatusBadge.vue';
import { showToast } from '@/composables/useToast';
import { labelKlasifikasi, labelStatusPeserta, STATUS_PESERTA } from '@/utils/kaderisasi';

const props = defineProps({
    eventId: { type: String, required: true },
    participants: { type: Array, default: () => [] },
    memberOptions: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const modalOpen = ref(false);
const editing = ref(null);
const deleting = ref(null);
const error = ref('');
const form = reactive({ member_id: '', status: 'SUBMITTED', is_external: null });

const availableMembers = computed(() => {
    const enrolled = new Set(props.participants.map((row) => row.member_id));

    return props.memberOptions.filter((row) => !enrolled.has(row.id));
});

const unclassified = computed(() =>
    props.participants.filter((row) => row.status !== 'REJECTED' && row.is_external === null).length,
);

function openForm(entry = null) {
    editing.value = entry;
    form.member_id = entry?.member_id ?? '';
    form.status = entry?.status ?? 'SUBMITTED';
    form.is_external = entry?.is_external ?? null;
    error.value = '';
    modalOpen.value = true;
}

function submit() {
    error.value = '';

    const payload = editing.value
        ? { status: form.status, is_external: form.is_external }
        : { member_id: form.member_id };

    const url = editing.value
        ? `/sh3d0w/kaderisasi/${props.eventId}/peserta/${editing.value.id}`
        : `/sh3d0w/kaderisasi/${props.eventId}/peserta`;

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            showToast(editing.value ? 'Pendaftaran diperbarui.' : 'Peserta ditambahkan dengan status menunggu konfirmasi.');
        },
        onError: (errors) => {
            error.value = errors.classification ?? errors.is_external ?? errors.status
                ?? errors.member_id ?? 'Pendaftaran gagal disimpan.';
        },
    };

    if (editing.value) {
        router.patch(url, payload, options);
    } else {
        router.post(url, payload, options);
    }
}

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(`/sh3d0w/kaderisasi/${props.eventId}/peserta/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
            showToast('Peserta dilepas dari event.');
        },
        onError: () => {
            deleting.value = null;
            showToast('Pendaftaran tidak dapat dihapus.', 'error');
        },
    });
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Pendaftaran Peserta</h2>
                <p class="mt-1 text-xs text-muted">{{ participants.length }} pendaftaran tercatat · {{ unclassified }} belum diklasifikasi (selain yang ditolak)</p>
            </div>
            <button v-if="canManage" type="button" class="btn-add min-h-11" :disabled="!availableMembers.length" @click="openForm()">
                <i class="ph-light ph-user-plus" aria-hidden="true"></i>
                Tambah Peserta
            </button>
        </div>
        <p v-if="canManage && !availableMembers.length" class="text-xs text-muted">Tidak ada anggota aktif lain yang dapat ditambahkan.</p>

        <div v-if="participants.length" class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <caption class="sr-only">Pendaftaran dan klasifikasi peserta kegiatan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Nama</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th">Klasifikasi</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in participants" :key="row.id" class="hover:bg-elevated/60">
                        <td class="td text-sm font-semibold">{{ row.member_name ?? '—' }}</td>
                        <td class="td"><StatusBadge :status="labelStatusPeserta(row.status)" /></td>
                        <td class="td text-xs">{{ labelKlasifikasi(row.is_external) }}</td>
                        <td class="td">
                            <div v-if="canManage" class="flex justify-end gap-1">
                                <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Ubah pendaftaran ${row.member_name ?? 'peserta'}`" title="Ubah pendaftaran" @click="openForm(row)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Lepas ${row.member_name ?? 'peserta'}`" title="Lepas peserta" @click="deleting = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                            <span v-else class="block text-right text-xs text-muted">—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-users-three" title="Belum ada peserta" description="Tambahkan anggota aktif untuk membuat pendaftaran." />
    </div>

    <BaseModal :open="modalOpen" :title="editing ? 'Ubah Pendaftaran' : 'Tambah Peserta'" subtitle="Status dan klasifikasi berlaku untuk event ini saja." @close="modalOpen = false">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>

            <div v-if="editing" class="rounded-xl border border-line bg-elevated/50 p-3">
                <p class="text-[11px] text-muted">Anggota</p>
                <p class="text-sm font-semibold">{{ editing.member_name ?? 'Anggota' }}</p>
            </div>
            <div v-else>
                <label for="peserta-anggota" class="label">Anggota <span class="text-danger">*</span></label>
                <select id="peserta-anggota" v-model="form.member_id" class="select min-h-11" required data-autofocus>
                    <option value="" disabled>Pilih anggota</option>
                    <option v-for="member in availableMembers" :key="member.id" :value="member.id">{{ member.name }}</option>
                </select>
            </div>

            <div v-if="editing" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="peserta-status" class="label">Status <span class="text-danger">*</span></label>
                    <select id="peserta-status" v-model="form.status" class="select min-h-11">
                        <option v-for="status in STATUS_PESERTA" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>
                <div>
                    <label for="peserta-klasifikasi" class="label">Klasifikasi <span v-if="form.status === 'OK'" class="text-danger">*</span></label>
                    <select id="peserta-klasifikasi" v-model="form.is_external" class="select min-h-11" :aria-required="form.status === 'OK'">
                        <option :value="null">Belum diklasifikasi</option>
                        <option :value="false">Internal</option>
                        <option :value="true">Eksternal</option>
                    </select>
                    <p class="mt-1 text-[11px] text-muted">Wajib sebelum menyetujui peserta. Kuota dicek saat menyimpan.</p>
                </div>
            </div>
            <p v-else class="rounded-xl bg-brand-soft p-3 text-xs text-brand">Pendaftaran baru berstatus Menunggu Konfirmasi. Setelah ditambahkan, buka Ubah untuk memilih klasifikasi dan menyetujui peserta.</p>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="modalOpen = false">Batal</button>
                <button type="submit" :class="[editing ? 'btn-primary' : 'btn-add', 'min-h-11']" :disabled="!editing && !form.member_id">{{ editing ? 'Simpan Pendaftaran' : 'Tambah Peserta' }}</button>
            </div>
        </form>
    </BaseModal>

    <ConfirmModal
        :open="!!deleting"
        title="Lepas peserta?"
        :message="`Pendaftaran ${deleting?.member_name ?? 'peserta ini'} akan dilepas dari event. Akun anggota tidak dihapus.`"
        confirm-label="Lepas peserta"
        @close="deleting = null"
        @confirm="confirmDelete"
    />
</template>
