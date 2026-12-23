<script setup>
import { computed, reactive, ref, watch } from 'vue';
import JabatanAnggotaFields from './JabatanAnggotaFields.vue';
import SearchSelect from './SearchSelect.vue';
import { initialPositionSelection } from '@/utils/keanggotaan';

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
const isAnggota = ref(false);

const selectedTerm = computed(() => activeTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const periodOptions = computed(() => activeTerms.value
    .filter((term) => term.organizational_unit_id === form.pimpinanId)
    .map((term) => ({ value: term.id, label: term.label, description: term.is_active ? 'Aktif' : '' })));

function init() {
    isAnggota.value = false;

    if (!props.row) {
        form.pimpinanId = '';
        form.leadership_term_id = '';
        form.position_type_id = '';
        return;
    }

    const currentTerm = activeTerms.value.find((term) => term.id === props.row.leadership_term_id)
        ?? activeTerms.value[0]
        ?? null;
    const selection = initialPositionSelection(props.row, currentTerm, props.positions);

    form.pimpinanId = currentTerm?.organizational_unit_id ?? '';
    form.leadership_term_id = currentTerm?.id ?? '';
    isAnggota.value = selection.isAnggota;
    form.position_type_id = selection.positionTypeId;
}

init();

watch(() => form.pimpinanId, (unitId) => {
    const available = activeTerms.value.filter((term) => term.organizational_unit_id === unitId);

    if (!available.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = available[0]?.id ?? '';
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

        <JabatanAnggotaFields
            v-model="form.position_type_id"
            v-model:anggota="isAnggota"
            :term="selectedTerm"
            :positions="positions"
            empty-text="Pilih pimpinan dan periode terlebih dahulu untuk memilih jabatan."
        />

        <p v-if="!activeTerms.length" class="text-xs text-muted">Belum ada periode aktif yang bisa ditambahkan.</p>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" :class="[row ? 'btn-primary' : 'btn-add', 'min-h-11']" :disabled="!activeTerms.length || !form.leadership_term_id || !form.position_type_id">{{ row ? 'Simpan Perubahan' : 'Tambahkan' }}</button>
        </div>
    </form>
</template>
