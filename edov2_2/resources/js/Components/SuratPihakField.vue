<script setup>
import { computed, nextTick } from 'vue';
import SearchSelect from './SearchSelect.vue';

const model = defineModel({ type: Object, required: true });
const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    options: { type: Array, required: true },
    error: { type: String, default: '' },
    terkunciId: { type: String, default: null },
    hanyaPimpinan: { type: Boolean, default: false },
});

const tersedia = computed(() => props.options.filter((row) => !model.value.pimpinanIds.includes(row.value)));
const terpilih = computed(() => model.value.pimpinanIds.map((id) => ({
    id, nama: props.options.find((row) => row.value === id)?.label ?? 'Pimpinan tidak tersedia',
})));

function tambah(id) {
    if (!tersedia.value.some((row) => row.value === id)) return;
    model.value = { ...model.value, jenis: 'pimpinan', pimpinanIds: [...model.value.pimpinanIds, id] };
}

function lepas(id) {
    if (id === props.terkunciId) return;
    model.value = { ...model.value, pimpinanIds: model.value.pimpinanIds.filter((key) => key !== id) };
    nextTick(() => document.getElementById(props.id)?.focus());
}
</script>

<template>
    <fieldset class="min-w-0 space-y-3 rounded-xl border border-line bg-elevated/40 p-3">
        <legend class="px-1 text-xs font-semibold">{{ label }} <span class="text-danger">*</span></legend>
        <div v-if="!hanyaPimpinan">
            <label :for="`${id}-jenis`" class="label">Jenis {{ label.toLowerCase() }}</label>
            <select :id="`${id}-jenis`" :value="model.jenis" class="select" @change="model = { ...model, jenis: $event.target.value }">
                <option value="pimpinan">Pimpinan terdaftar</option>
                <option value="manual">Nama manual</option>
            </select>
        </div>
        <div v-if="!hanyaPimpinan && model.jenis === 'manual'">
            <label :for="id" class="label">Nama {{ label.toLowerCase() }}</label>
            <input
                :id="id"
                :value="model.nama"
                class="input"
                required maxlength="255"
                placeholder="Ketik nama orang atau instansi"
                :aria-invalid="!!error"
                :aria-describedby="error ? `${id}-error` : undefined"
                @input="model = { ...model, nama: $event.target.value }"
            />
            <p v-if="error" :id="`${id}-error`" class="mt-1 text-xs text-danger">{{ error }}</p>
            <p v-else class="mt-1 text-[11px] text-muted">Disimpan sebagai teks, tanpa membuat data baru di master.</p>
        </div>
        <template v-else>
            <SearchSelect
                :id="id"
                :model-value="null"
                :label="`Pimpinan ${label.toLowerCase()}`"
                :options="tersedia"
                :error="error"
                :clearable="false"
                placeholder="Tambah pimpinan"
                search-placeholder="Cari pimpinan…"
                hint="Pilih satu atau lebih pimpinan."
                @update:model-value="tambah"
            />
            <ul v-if="terpilih.length" class="space-y-1.5" :aria-label="`Pimpinan ${label.toLowerCase()} terpilih`">
                <li v-for="row in terpilih" :key="row.id" class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface pl-3 text-xs font-semibold">
                    <span class="min-w-0 break-words">{{ row.nama }}</span>
                    <span v-if="row.id === terkunciId" class="shrink-0 px-2 py-2 text-muted">Pimpinan aktif</span>
                    <button v-else type="button" class="icon-btn-sm shrink-0 hover:text-danger" :aria-label="`Lepas ${row.nama} dari ${label.toLowerCase()}`" @click="lepas(row.id)">
                        <i class="ph-light ph-x text-base" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>
        </template>
    </fieldset>
</template>
