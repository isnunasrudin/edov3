<script setup>
import { computed, reactive, ref, watch } from 'vue';
import JabatanTreePicker from './JabatanTreePicker.vue';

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

function positionsFor(term) {
    const organization = term?.organization_code ?? props.banom;

    return props.positions.filter((position) => (
        (!organization || position.organization_code === organization)
        && position.type !== 'Anggota'
    ));
}

function memberPositionFor(term) {
    const organization = term?.organization_code ?? props.banom;

    return props.positions.find((position) => (
        position.organization_code === organization && position.type === 'Anggota'
    )) ?? null;
}

function unitAllowsAnggota(term) {
    return ['pk', 'pr'].includes(term?.unit_level);
}

const selectedTerm = computed(() => availableTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const canBeAnggota = computed(() => unitAllowsAnggota(selectedTerm.value) && memberPositionFor(selectedTerm.value) !== null);
const treePositions = computed(() => positionsFor(selectedTerm.value));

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
    const currentPosition = props.positions.find((position) => (
        position.id === props.row.position_type_id
        && (!term?.organization_code || position.organization_code === term.organization_code)
    )) ?? null;
    const positionAllowed = currentPosition !== null
        && (currentPosition.type !== 'Anggota' || unitAllowsAnggota(term));

    form.leadership_term_id = term?.id ?? '';
    form.position_type_id = positionAllowed ? currentPosition.id : '';
    form.status = props.row?.status ?? 'OK';
    isAnggota.value = positionAllowed && currentPosition?.type === 'Anggota';
}

init();

watch(availableTerms, (terms) => {
    if (!terms.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = terms[0]?.id ?? '';
    }
});

watch(selectedTerm, (term) => {
    if (!term) {
        isAnggota.value = false;
        form.position_type_id = '';
        return;
    }

    if (isAnggota.value) {
        if (canBeAnggota.value) {
            form.position_type_id = memberPositionFor(term)?.id ?? '';
            return;
        }

        isAnggota.value = false;
    }

    if (!positionsFor(term).some((position) => position.id === form.position_type_id)) {
        form.position_type_id = '';
    }
});

function setAnggota(value) {
    if (value && !canBeAnggota.value) return;

    isAnggota.value = value;
    form.position_type_id = value ? (memberPositionFor(selectedTerm.value)?.id ?? '') : '';
}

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

        <template v-if="selectedTerm">
            <label
                :class="[
                    'flex items-start gap-3 rounded-xl border border-line bg-elevated/40 p-3',
                    canBeAnggota ? 'cursor-pointer' : 'cursor-not-allowed opacity-70',
                ]"
            >
                <input
                    type="checkbox"
                    :checked="isAnggota"
                    :disabled="!canBeAnggota"
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-line text-brand focus:ring-brand/30 disabled:cursor-not-allowed"
                    @change="setAnggota($event.target.checked)"
                />
                <span>
                    <span class="block text-sm font-semibold">Saya adalah Anggota (Khusus PK &amp; PR)</span>
                    <span class="block text-xs text-muted">Tanpa jabatan pengurus. Checklist ini hanya tersedia untuk pimpinan PK atau PR.</span>
                </span>
            </label>

            <JabatanTreePicker
                v-if="!isAnggota"
                v-model="form.position_type_id"
                :positions="treePositions"
                :disabled="!selectedTerm"
            />
            <div v-else class="rounded-xl border border-line bg-elevated/40 p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jabatan</p>
                <p class="mt-1 text-sm font-semibold">Anggota <span class="font-normal text-muted">· {{ selectedTerm.organization_code }}</span></p>
            </div>
        </template>
        <p v-else class="text-xs text-muted">Pilih periode terlebih dahulu untuk memilih jabatan.</p>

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
