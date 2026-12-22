<script setup>
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    row: { type: Object, default: null },
    terms: { type: Array, required: true },
    positions: { type: Array, required: true },
    banom: { type: String, default: '' },
    error: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const availableTerms = computed(() => props.terms.filter((term) => !props.banom || term.organization_code === props.banom));
const form = reactive({
    leadership_term_id: '',
    position_type_id: '',
    status: props.row?.status ?? 'OK',
});

function positionsFor(term) {
    const organization = term?.organization_code ?? props.banom;

    return props.positions.filter((position) => !organization || position.organization_code === organization);
}

const selectedTerm = computed(() => availableTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const availablePositions = computed(() => positionsFor(selectedTerm.value));

function init() {
    const term = availableTerms.value.find((row) => row.id === props.row?.leadership_term_id)
        ?? availableTerms.value[0]
        ?? null;
    const positions = positionsFor(term);

    form.leadership_term_id = term?.id ?? '';
    form.position_type_id = positions.find((row) => row.id === props.row?.position_type_id)?.id
        ?? positions[0]?.id
        ?? '';
}

init();

watch(availableTerms, (terms) => {
    if (!terms.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = terms[0]?.id ?? '';
    }
});

watch(selectedTerm, (term) => {
    const positions = positionsFor(term);

    if (!positions.some((position) => position.id === form.position_type_id)) {
        form.position_type_id = positions[0]?.id ?? '';
    }
});

function kirim() {
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div>
            <label for="anggota-periode" class="label">Periode</label>
            <select id="anggota-periode" v-model="form.leadership_term_id" class="select min-h-11">
                <option v-for="row in availableTerms" :key="row.id" :value="row.id">{{ row.label }}</option>
            </select>
        </div>
        <div>
            <label for="anggota-jabatan" class="label">Jabatan</label>
            <select id="anggota-jabatan" v-model="form.position_type_id" class="select min-h-11">
                <option v-for="row in availablePositions" :key="row.id" :value="row.id">{{ row.name }} · {{ row.organization_code }}</option>
            </select>
        </div>
        <div>
            <label for="anggota-status" class="label">Status</label>
            <select id="anggota-status" v-model="form.status" class="select min-h-11">
                <option value="OK">Aktif</option>
                <option value="SUBMITTED">Menunggu</option>
                <option value="ALUMNI">Alumni</option>
            </select>
        </div>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">Simpan</button>
        </div>
    </form>
</template>
