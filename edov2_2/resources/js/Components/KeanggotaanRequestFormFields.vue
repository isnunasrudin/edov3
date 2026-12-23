<script setup>
import { computed, reactive, ref, watch } from 'vue';
import JabatanTreePicker from './JabatanTreePicker.vue';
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
const isAnggota = ref(false);

function positionsFor(term) {
    if (!term) return [];

    return props.positions.filter((position) => (
        (!term.organization_code || position.organization_code === term.organization_code)
        && position.type !== 'Anggota'
    ));
}

function memberPositionFor(term) {
    if (!term) return null;

    return props.positions.find((position) => (
        position.organization_code === term.organization_code && position.type === 'Anggota'
    )) ?? null;
}

function unitAllowsAnggota(term) {
    return ['pk', 'pr'].includes(term?.unit_level);
}

const selectedTerm = computed(() => activeTerms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const canBeAnggota = computed(() => unitAllowsAnggota(selectedTerm.value) && memberPositionFor(selectedTerm.value) !== null);
const periodOptions = computed(() => activeTerms.value
    .filter((term) => term.organizational_unit_id === form.pimpinanId)
    .map((term) => ({ value: term.id, label: term.label, description: term.is_active ? 'Aktif' : '' })));
const treePositions = computed(() => positionsFor(selectedTerm.value));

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
    const currentPosition = props.positions.find((position) => (
        position.id === props.row.position_type_id
        && (!currentTerm?.organization_code || position.organization_code === currentTerm.organization_code)
    )) ?? null;
    const positionAllowed = currentPosition !== null
        && (currentPosition.type !== 'Anggota' || unitAllowsAnggota(currentTerm));

    form.pimpinanId = currentTerm?.organizational_unit_id ?? '';
    form.leadership_term_id = currentTerm?.id ?? '';
    isAnggota.value = positionAllowed && currentPosition?.type === 'Anggota';
    form.position_type_id = positionAllowed ? currentPosition.id : '';
}

init();

watch(() => form.pimpinanId, (unitId) => {
    const available = activeTerms.value.filter((term) => term.organizational_unit_id === unitId);

    if (!available.some((term) => term.id === form.leadership_term_id)) {
        form.leadership_term_id = available[0]?.id ?? '';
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

        <template v-if="selectedTerm">
            <div>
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
            </div>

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
        <p v-else class="text-xs text-muted">Pilih pimpinan dan periode terlebih dahulu untuk memilih jabatan.</p>

        <p v-if="!activeTerms.length" class="text-xs text-muted">Belum ada periode aktif yang bisa ditambahkan.</p>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" :class="[row ? 'btn-primary' : 'btn-add', 'min-h-11']" :disabled="!activeTerms.length || !form.leadership_term_id || !form.position_type_id">{{ row ? 'Simpan Perubahan' : 'Tambahkan' }}</button>
        </div>
    </form>
</template>
