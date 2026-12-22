<script setup>
import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import { showToast } from '@/composables/useToast';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    open: { type: Boolean, default: false },
    eventId: { type: String, required: true },
    bands: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const rows = ref([]);
const draft = reactive({ minimum_score: '', maximum_score: '', name: '' });
const error = ref('');

function rebuild() {
    rows.value = props.bands.map((band) => ({ ...band }));
}

watch(() => props.open, (open) => {
    if (!open) return;
    rebuild();
    Object.assign(draft, { minimum_score: '', maximum_score: '', name: '' });
    error.value = '';
});

watch(() => props.bands, () => {
    if (props.open) rebuild();
});

function fail(errors) {
    error.value = errors.minimum_score ?? errors.maximum_score ?? errors.name
        ?? errors.band ?? 'Rentang predikat gagal disimpan.';
}

function simpan(row) {
    error.value = '';

    router.patch(`/sh3d0w/kaderisasi/${props.eventId}/predikat/${row.id}`, {
        minimum_score: Number(row.minimum_score),
        maximum_score: Number(row.maximum_score),
        name: pascalCase(row.name),
    }, {
        preserveScroll: true,
        onSuccess: () => showToast('Rentang predikat diperbarui.'),
        onError: fail,
    });
}

function hapus(row) {
    error.value = '';

    router.delete(`/sh3d0w/kaderisasi/${props.eventId}/predikat/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Rentang predikat dihapus.'),
        onError: () => {
            error.value = 'Rentang predikat gagal dihapus.';
        },
    });
}

function tambah() {
    error.value = '';

    router.post(`/sh3d0w/kaderisasi/${props.eventId}/predikat`, {
        minimum_score: Number(draft.minimum_score),
        maximum_score: Number(draft.maximum_score),
        name: pascalCase(draft.name),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            Object.assign(draft, { minimum_score: '', maximum_score: '', name: '' });
            showToast('Rentang predikat ditambahkan.');
        },
        onError: fail,
    });
}
</script>

<template>
    <BaseModal :open="open" title="Atur Rentang Predikat" subtitle="Berlaku untuk semua event dengan jenis pengkaderan ini. Simpan lalu pakai Hitung Ulang pada event." size="lg" @close="emit('close')">
        <div class="space-y-4 p-5">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>

            <div v-if="rows.length" class="overflow-x-auto">
                <table class="tbl min-w-[560px]">
                    <caption class="sr-only">Rentang predikat jenis pengkaderan</caption>
                    <thead class="bg-elevated/70">
                        <tr>
                            <th scope="col" class="th">Min</th>
                            <th scope="col" class="th">Maks</th>
                            <th scope="col" class="th">Predikat</th>
                            <th scope="col" class="th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="row in rows" :key="row.id">
                            <td class="td"><input v-model="row.minimum_score" type="number" min="0" max="100" step="0.001" class="input h-9 w-24 font-mono text-xs" :aria-label="`Nilai minimum ${row.name}`" /></td>
                            <td class="td"><input v-model="row.maximum_score" type="number" min="0" max="100" step="0.001" class="input h-9 w-24 font-mono text-xs" :aria-label="`Nilai maksimum ${row.name}`" /></td>
                            <td class="td"><input v-model="row.name" type="text" maxlength="120" class="input h-9 min-w-32 text-xs" :aria-label="`Nama predikat ${row.name}`" /></td>
                            <td class="td">
                                <div class="flex justify-end gap-1">
                                    <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Simpan ${row.name}`" title="Simpan" @click="simpan(row)">
                                        <i class="ph-light ph-floppy-disk" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Hapus ${row.name}`" title="Hapus" @click="hapus(row)">
                                        <i class="ph-light ph-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-xs text-muted">Belum ada rentang predikat untuk jenis ini.</p>

            <form class="grid gap-3 rounded-xl border border-line bg-elevated/40 p-3 sm:grid-cols-4" @submit.prevent="tambah">
                <div>
                    <label for="band-min" class="label">Min</label>
                    <input id="band-min" v-model="draft.minimum_score" type="number" min="0" max="100" step="0.001" class="input min-h-11 font-mono" required />
                </div>
                <div>
                    <label for="band-max" class="label">Maks</label>
                    <input id="band-max" v-model="draft.maximum_score" type="number" min="0" max="100" step="0.001" class="input min-h-11 font-mono" required />
                </div>
                <div class="sm:col-span-2">
                    <label for="band-name" class="label">Predikat</label>
                    <div class="flex gap-2">
                        <input id="band-name" v-model="draft.name" type="text" maxlength="120" class="input min-h-11" placeholder="Lulus" required />
                        <button type="submit" class="btn-secondary min-h-11 shrink-0"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah</button>
                    </div>
                </div>
            </form>

            <div class="flex justify-end border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="emit('close')">Tutup</button>
            </div>
        </div>
    </BaseModal>
</template>
