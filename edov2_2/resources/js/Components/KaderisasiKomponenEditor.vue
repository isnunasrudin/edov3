<script setup>
import { computed, useId } from 'vue';
import { formatNumber } from '@/utils/format';

const rows = defineModel({ type: Array, required: true });
const prefix = useId();
const fields = [
    { key: 'key', label: 'Key', numeric: false },
    { key: 'label', label: 'Nama komponen', numeric: false },
    { key: 'weight', label: 'Bobot (%)', numeric: true },
    { key: 'maxScore', label: 'Nilai maksimum', numeric: true },
];
const total = computed(() => rows.value.reduce((sum, row) => sum + Math.round((Number(row.weight) || 0) * 100), 0) / 100);

function update(index, key, value) {
    rows.value = rows.value.map((row, i) => i === index ? { ...row, [key]: value } : row);
}

function add() {
    let number = rows.value.length + 1;
    const keys = new Set(rows.value.map((row) => row.key));
    while (keys.has(`komponen-${number}`)) number += 1;
    rows.value = [...rows.value, { key: `komponen-${number}`, label: '', weight: '', maxScore: 100 }];
}
</script>

<template>
    <div class="space-y-2">
        <div v-for="(row, index) in rows" :key="index" class="grid grid-cols-2 items-end gap-2 rounded-xl border border-line p-3 md:grid-cols-[1fr_1.6fr_0.8fr_1fr_auto]">
            <div v-for="field in fields" :key="field.key">
                <label :for="`${prefix}-${index}-${field.key}`" class="label">{{ field.label }}</label>
                <input
                    :id="`${prefix}-${index}-${field.key}`"
                    :value="row[field.key]"
                    :type="field.numeric ? 'number' : 'text'"
                    :min="field.numeric ? '0.01' : undefined"
                    :step="field.numeric ? '0.01' : undefined"
                    :inputmode="field.numeric ? 'decimal' : undefined"
                    :placeholder="field.key === 'key' ? 'contoh: praktik' : undefined"
                    class="input min-h-11"
                    @input="update(index, field.key, $event.target.value)"
                />
            </div>
            <button type="button" class="btn-ghost btn-sm min-h-11 shrink-0 text-danger" :disabled="rows.length < 2" :aria-label="`Hapus komponen ${index + 1}`" @click="rows = rows.filter((_, i) => i !== index)"><i class="ph-light ph-trash" aria-hidden="true"></i><span class="md:sr-only">Hapus</span></button>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" class="btn-secondary btn-sm min-h-11" @click="add"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah komponen</button>
            <p :class="['text-xs font-semibold', total === 100 ? 'text-success' : 'text-accent']">Total bobot {{ formatNumber(total) }}% / 100%</p>
        </div>
    </div>
</template>
