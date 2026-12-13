<script setup>
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    terms: { type: Array, required: true },
    positions: { type: Array, required: true },
    error: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const terms = computed(() => props.terms.filter((term) => term.is_active));
const form = reactive({ leadership_term_id: '', position_type_id: '' });
const selectedTerm = computed(() => terms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const positions = computed(() => props.positions.filter((position) => (
    !selectedTerm.value || position.organization_code === selectedTerm.value.organization_code
)));

function init() {
    const term = terms.value[0] ?? null;
    form.leadership_term_id = term?.id ?? '';
    form.position_type_id = positions.value[0]?.id ?? '';
}

init();

watch(selectedTerm, () => {
    if (!positions.value.some((position) => position.id === form.position_type_id)) {
        form.position_type_id = positions.value[0]?.id ?? '';
    }
});

function kirim() {
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div><label for="request-periode" class="label">Periode</label><select id="request-periode" v-model="form.leadership_term_id" class="select min-h-11" required><option v-for="row in terms" :key="row.id" :value="row.id">{{ row.label }}</option></select></div>
        <div><label for="request-jabatan" class="label">Jabatan yang diajukan</label><select id="request-jabatan" v-model="form.position_type_id" class="select min-h-11" required><option v-for="row in positions" :key="row.id" :value="row.id">{{ row.name }}</option></select></div>
        <p v-if="!terms.length" class="text-xs text-muted">Belum ada periode aktif yang bisa diajukan.</p>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11" :disabled="!terms.length || !form.position_type_id">Kirim Pengajuan</button>
        </div>
    </form>
</template>
