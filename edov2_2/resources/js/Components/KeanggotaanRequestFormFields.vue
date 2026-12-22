<script setup>
import { computed, reactive, watch } from 'vue';
import SearchSelect from './SearchSelect.vue';

const props = defineProps({
    row: { type: Object, default: null },
    terms: { type: Array, required: true },
    positions: { type: Array, required: true },
    error: { type: String, default: '' },
    banom: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const activeTerms = computed(() => props.terms.filter((term) => term.is_active
    && (!props.banom || term.organization_code === props.banom)));
const pimpinanOptions = computed(() => {
    const units = new Map();

    for (const term of activeTerms.value) {
        const value = term.organizational_unit_id;

        if (!value || units.has(value)) continue;

        units.set(value, {
            value,
            label: term.unit_name ?? term.label?.split(' · ')[0] ?? 'Pimpinan',
            description: term.organization_code ?? '',
        });
    }

    return [...units.values()].sort((a, b) => a.label.localeCompare(b.label));
});

const form = reactive({ pimpinanId: '', leadership_term_id: '', position_type_id: '' });

function positionsFor(term) {
    if (!term) return [];

    return props.positions.filter((position) => (
        !term.organization_code || position.organization_code === term.organization_code
    ));
}

const selectedTerm = computed(() => activeTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const periodOptions = computed(() => activeTerms.value
    .filter((term) => term.organizational_unit_id === form.pimpinanId)
    .map((term) => ({ value: term.id, label: term.label, description: term.is_active ? 'Aktif' : '' })));
const positionOptions = computed(() => positionsFor(selectedTerm.value)
    .map((position) => ({ value: position.id, label: position.name, description: position.organization_code ?? '' })));

function init() {
    const currentTerm = props.row
        ? activeTerms.value.find((term) => term.id === props.row.leadership_term_id) ?? null
        : null;
    const term = currentTerm ?? activeTerms.value[0] ?? null;
    const positions = positionsFor(term);

    form.pimpinanId = term?.organizational_unit_id ?? '';
    form.leadership_term_id = term?.id ?? '';
    form.position_type_id = positions.find((position) => position.id === props.row?.position_type_id)?.id
        ?? positions[0]?.id
        ?? '';
}

init();

watch(() => form.pimpinanId, (unitId) => {
    const available = activeTerms.value.filter((term) => term.organizational_unit_id === unitId);

    if (!available.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = available[0]?.id ?? '';
    }
});

watch(selectedTerm, (term) => {
    if (!positionsFor(term).some((position) => position.id === form.position_type_id)) {
        form.position_type_id = positionsFor(term)[0]?.id ?? '';
    }
});

function kirim() {
    emit('submit', {
        leadership_term_id: form.leadership_term_id,
        position_type_id: form.position_type_id,
    });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <SearchSelect
            id="request-pimpinan"
            v-model="form.pimpinanId"
            label="Pimpinan"
            :options="pimpinanOptions"
            required
            placeholder="Pilih pimpinan"
            search-placeholder="Cari pimpinan…"
        />
        <SearchSelect
            id="request-periode"
            v-model="form.leadership_term_id"
            label="Periode"
            :options="periodOptions"
            :disabled="!form.pimpinanId"
            required
            placeholder="Pilih periode"
            search-placeholder="Cari periode…"
        />
        <SearchSelect
            id="request-jabatan"
            v-model="form.position_type_id"
            label="Jabatan"
            :options="positionOptions"
            :disabled="!form.leadership_term_id"
            required
            placeholder="Pilih jabatan"
            search-placeholder="Cari jabatan…"
        />
        <p v-if="!activeTerms.length" class="text-xs text-muted">Belum ada periode aktif yang bisa diajukan.</p>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11" :disabled="!activeTerms.length || !form.leadership_term_id || !form.position_type_id">{{ row ? 'Simpan Perubahan' : 'Kirim Pengajuan' }}</button>
        </div>
    </form>
</template>
