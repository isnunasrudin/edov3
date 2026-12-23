<script setup>
import { computed, reactive, ref, watch } from 'vue';
import JabatanAnggotaFields from './JabatanAnggotaFields.vue';
import { initialPositionSelection } from '@/utils/keanggotaan';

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
const isAnggota = ref(false);

const selectedTerm = computed(() => availableTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);

function init() {
    isAnggota.value = false;

    if (!props.row) {
        form.leadership_term_id = '';
        form.position_type_id = '';
        form.status = 'OK';
        return;
    }

    const term = availableTerms.value.find((row) => row.id === props.row.leadership_term_id)
        ?? availableTerms.value[0]
        ?? null;
    const selection = initialPositionSelection(props.row, term, props.positions);

    form.leadership_term_id = term?.id ?? '';
    form.position_type_id = selection.positionTypeId;
    form.status = props.row?.status ?? 'OK';
    isAnggota.value = selection.isAnggota;
}

init();

watch(availableTerms, (terms) => {
    if (!terms.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = terms[0]?.id ?? '';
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
            <select id="anggota-periode" v-model="form.leadership_term_id" class="select min-h-11" required>
                <option value="" disabled>Pilih periode</option>
                <option v-for="row in availableTerms" :key="row.id" :value="row.id">{{ row.label }}</option>
            </select>
        </div>

        <JabatanAnggotaFields
            v-model="form.position_type_id"
            v-model:anggota="isAnggota"
            :term="selectedTerm"
            :positions="positions"
        />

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
            <button type="submit" class="btn-primary min-h-11" :disabled="!form.leadership_term_id || !form.position_type_id">Simpan</button>
        </div>
    </form>
</template>
