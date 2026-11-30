<script setup>
import { computed, ref, useId } from 'vue';
import SearchSelect from './SearchSelect.vue';
import { kaderisasi } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';

const props = defineProps({ programId: { type: String, required: true } });
const emit = defineEmits(['saved', 'cancel']);
const pickerId = useId();
const assignments = computed(() => kaderisasi.daftarMateri(props.programId));
const initial = assignments.value.map((row) => row.materialId);
const selected = ref([...initial]);
const error = ref('');

const catalog = computed(() => kaderisasi.pilihanMateri(props.programId));
const options = computed(() => catalog.value.filter((row) => !selected.value.includes(row.id))
    .map(({ id, kode, nama }) => ({ value: id, label: nama, description: kode })),
);
const chosen = computed(() => selected.value.map((id) => {
    const assignment = assignments.value.find((row) => row.materialId === id);
    const current = catalog.value.find((row) => row.id === id);
    return { id, info: assignment?.snapshot ?? current, locked: !!assignment && kaderisasi.materiPunyaNilai(assignment.id) };
}));
const dirty = computed(() => JSON.stringify(selected.value) !== JSON.stringify(initial));

function add(id) {
    if (id && !selected.value.includes(id)) selected.value.push(id);
}

function move(index, delta) {
    const target = index + delta;
    const list = [...selected.value];
    if (target < 0 || target >= list.length) return;
    [list[index], list[target]] = [list[target], list[index]];
    selected.value = list;
}

function remove(row) {
    if (row.locked) return;
    selected.value = selected.value.filter((id) => id !== row.id);
}

function save() {
    const result = kaderisasi.simpanMateri(props.programId, selected.value);
    error.value = result.error ?? '';
    if (error.value) return;
    showToast('Penugasan materi berhasil disimpan.', 'success');
    emit('saved', result.materi);
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="save">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
        <SearchSelect
            :id="pickerId"
            :model-value="null"
            label="Materi Katalog"
            :options="options"
            :disabled="!options.length"
            :clearable="false"
            :hint="options.length ? 'Pilih satu per satu. Nama, kode, dan skema nilai disalin saat ditugaskan.' : 'Tidak ada materi lain yang tersedia untuk event ini.'"
            placeholder="Tambahkan materi"
            search-placeholder="Cari kode atau nama materi…"
            @update:model-value="add"
        />

        <ol v-if="chosen.length" class="divide-y divide-line overflow-hidden rounded-xl border border-line" aria-label="Urutan materi kegiatan">
            <li v-for="(row, index) in chosen" :key="row.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 p-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-soft font-mono text-xs font-bold text-brand" aria-hidden="true">{{ index + 1 }}</span>
                <div class="min-w-[8rem] flex-1">
                    <p class="text-sm font-semibold">{{ row.info?.nama ?? 'Materi tidak ditemukan' }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">{{ row.info?.kode }} · {{ row.info?.components.length ?? 0 }} komponen{{ row.locked ? ' · sudah dinilai' : '' }}</p>
                </div>
                <div class="flex gap-1">
                    <button type="button" class="icon-btn-sm h-11 w-11" :disabled="index === 0" :aria-label="`Naikkan ${row.info?.nama}`" title="Naikkan urutan" @click="move(index, -1)">
                        <i class="ph-light ph-arrow-up" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="icon-btn-sm h-11 w-11" :disabled="index === chosen.length - 1" :aria-label="`Turunkan ${row.info?.nama}`" title="Turunkan urutan" @click="move(index, 1)">
                        <i class="ph-light ph-arrow-down" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :disabled="row.locked" :aria-label="`Lepas ${row.info?.nama}`" :title="row.locked ? 'Materi sudah memiliki nilai' : 'Lepas materi'" @click="remove(row)">
                        <i class="ph-light ph-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </li>
        </ol>
        <p v-else class="rounded-xl border border-dashed border-line p-5 text-center text-xs text-muted">Belum ada materi yang dipilih.</p>
        <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11" :disabled="!dirty">
                <i class="ph-light ph-floppy-disk" aria-hidden="true"></i>
                Simpan Materi
            </button>
        </div>
    </form>
</template>
