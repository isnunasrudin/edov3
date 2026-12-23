<script setup>
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import { showToast } from '@/composables/useToast';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    materials: { type: Array, default: () => [] },
    trainingTypes: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const formalTypes = computed(() => props.trainingTypes.filter((row) => row.type === 'FORMAL'));
const modalOpen = ref(false);
const editing = ref(null);
const deleting = ref(null);
const error = ref('');
const form = reactive({ code: '', name: '', names_by_gender: { L: '', P: '' }, is_active: true, is_required: false, training_type_codes: [] });

function openForm(row = null) {
    editing.value = row;
    form.code = row?.code ?? '';
    form.name = row?.name ?? '';
    form.names_by_gender = { L: row?.names_by_gender?.L ?? row?.name ?? '', P: row?.names_by_gender?.P ?? row?.name ?? '' };
    form.is_active = row?.is_active ?? true;
    form.is_required = row?.is_required ?? false;
    form.training_type_codes = [...(row?.training_type_codes ?? [])];
    error.value = '';
    modalOpen.value = true;
}

function toggleType(code) {
    form.training_type_codes = form.training_type_codes.includes(code)
        ? form.training_type_codes.filter((row) => row !== code)
        : [...form.training_type_codes, code];
}

function submit() {
    error.value = '';
    const payload = {
        code: form.code.trim(),
        name: pascalCase(form.name),
        names_by_gender: { L: pascalCase(form.names_by_gender.L), P: pascalCase(form.names_by_gender.P) },
        is_active: form.is_active,
        is_required: form.is_required,
        training_type_codes: form.training_type_codes,
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            showToast(editing.value ? 'Materi katalog diperbarui.' : 'Materi katalog ditambahkan.');
        },
        onError: (errors) => {
            error.value = errors.code ?? errors.name ?? errors.training_type_codes ?? errors.names_by_gender?.L ?? errors.names_by_gender?.P ?? 'Materi gagal disimpan.';
        },
    };

    if (editing.value) router.patch(`/sh3d0w/kaderisasi/pengaturan/materi/${editing.value.id}`, payload, options);
    else router.post('/sh3d0w/kaderisasi/pengaturan/materi', payload, options);
}

function confirmDelete() {
    if (!deleting.value) return;
    router.delete(`/sh3d0w/kaderisasi/pengaturan/materi/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null; showToast('Materi katalog dihapus.'); },
        onError: () => { deleting.value = null; showToast('Materi tidak dapat dihapus.', 'error'); },
    });
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Katalog Materi</h2>
                <p class="mt-1 text-xs text-muted">Materi dipakai lintas event. Skema penilaian diatur pada tab Penilaian.</p>
            </div>
            <button v-if="canManage" type="button" class="btn-add min-h-11" @click="openForm()">
                <i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Materi
            </button>
        </div>
        <p v-if="!canManage" class="rounded-xl bg-info-soft p-3 text-xs text-info">Akun ini hanya dapat melihat katalog.</p>

        <div v-if="materials.length" class="overflow-x-auto">
            <table class="tbl min-w-[760px]">
                <caption class="sr-only">Katalog materi pengkaderan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Kode</th>
                        <th scope="col" class="th">Nama</th>
                        <th scope="col" class="th">Sifat</th>
                        <th scope="col" class="th">Jenis</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in materials" :key="row.id">
                        <td class="td font-mono text-xs">{{ row.code }}</td>
                        <td class="td">
                            <p class="text-sm font-semibold">{{ row.name }}</p>
                            <p class="text-[11px] text-muted">L: {{ row.names_by_gender?.L || row.name }} · P: {{ row.names_by_gender?.P || row.name }}</p>
                        </td>
                        <td class="td">
                            <span :class="['badge', row.is_required ? 'bg-brand-soft text-brand' : 'border border-line bg-elevated text-muted']">{{ row.is_required ? 'Wajib' : 'Tambahan' }}</span>
                        </td>
                        <td class="td max-w-56 text-[11px]">{{ row.training_type_codes.join(', ') || '—' }}</td>
                        <td class="td">
                            <span :class="['badge', row.is_active ? 'bg-success-soft text-success' : 'border border-line bg-elevated text-muted']">{{ row.is_active ? 'Aktif' : 'Non-aktif' }}</span>
                        </td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button v-if="canManage" type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Ubah ${row.name}`" title="Ubah materi" @click="openForm(row)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button v-if="canManage" type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Hapus ${row.name}`" title="Hapus materi" @click="deleting = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-book-open" title="Katalog kosong" description="Tambahkan materi pertama untuk dipakai pada event." />

        <BaseModal :open="modalOpen" :title="editing ? 'Ubah Materi' : 'Tambah Materi'" subtitle="Nama dapat berbeda per gender. Pilih jenis pengkaderan yang memakai materi ini." size="lg" @close="modalOpen = false">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="katalog-kode" class="label">Kode <span class="text-danger">*</span></label>
                        <input id="katalog-kode" v-model="form.code" class="input min-h-11 font-mono" maxlength="64" required />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="katalog-nama" class="label">Nama materi <span class="text-danger">*</span></label>
                        <input id="katalog-nama" v-model="form.name" class="input min-h-11" maxlength="255" required @blur="form.name = pascalCase(form.name)" />
                    </div>
                    <div>
                        <label for="katalog-l" class="label">Nama (putra)</label>
                        <input id="katalog-l" v-model="form.names_by_gender.L" class="input min-h-11" maxlength="255" @blur="form.names_by_gender.L = pascalCase(form.names_by_gender.L)" />
                    </div>
                    <div>
                        <label for="katalog-p" class="label">Nama (putri)</label>
                        <input id="katalog-p" v-model="form.names_by_gender.P" class="input min-h-11" maxlength="255" @blur="form.names_by_gender.P = pascalCase(form.names_by_gender.P)" />
                    </div>
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-xs">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-line text-brand" />
                        Aktif
                    </label>
                </div>
                <fieldset>
                    <legend class="label">Sifat materi <span class="text-danger">*</span></legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label :class="['flex min-h-11 cursor-pointer items-start gap-2 rounded-xl border px-3 py-2 text-xs', form.is_required ? 'border-brand bg-brand-soft text-brand' : 'border-line']">
                            <input v-model="form.is_required" type="radio" :value="true" class="mt-0.5 h-4 w-4 text-brand" />
                            <span><span class="block font-semibold">Materi Wajib</span><span class="block text-[11px] text-muted">Otomatis masuk ke setiap event jenis pengkaderan yang dipilih.</span></span>
                        </label>
                        <label :class="['flex min-h-11 cursor-pointer items-start gap-2 rounded-xl border px-3 py-2 text-xs', !form.is_required ? 'border-brand bg-brand-soft text-brand' : 'border-line']">
                            <input v-model="form.is_required" type="radio" :value="false" class="mt-0.5 h-4 w-4 text-brand" />
                            <span><span class="block font-semibold">Materi Tambahan</span><span class="block text-[11px] text-muted">Dipilih manual pada tiap event sesuai kebutuhan.</span></span>
                        </label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="label">Jenis pengkaderan <span v-if="form.is_required" class="text-danger">*</span><span v-else class="font-normal text-muted">(opsional)</span></legend>
                    <div class="grid gap-1.5 sm:grid-cols-2">
                        <label v-for="type in formalTypes" :key="type.code" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-line px-2.5 text-xs">
                            <input :checked="form.training_type_codes.includes(type.code)" type="checkbox" class="h-4 w-4 rounded border-line text-brand" @change="toggleType(type.code)" />
                            {{ type.code }}
                        </label>
                    </div>
                </fieldset>
                <div class="flex justify-end gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" @click="modalOpen = false">Batal</button>
                    <button type="submit" :class="[editing ? 'btn-primary' : 'btn-add', 'min-h-11']">{{ editing ? 'Simpan Materi' : 'Tambah Materi' }}</button>
                </div>
            </form>
        </BaseModal>

        <ConfirmModal :open="!!deleting" title="Hapus materi katalog?" :message="`Materi “${deleting?.name ?? ''}” akan dihapus. Materi yang sudah ditugaskan pada event tidak dapat dihapus.`" confirm-label="Hapus materi" @close="deleting = null" @confirm="confirmDelete" />
    </div>
</template>
