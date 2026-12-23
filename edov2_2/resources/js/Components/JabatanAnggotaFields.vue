<script setup>
import { computed, watch } from 'vue';
import JabatanTreePicker from './JabatanTreePicker.vue';
import {
    canUseMemberPosition,
    memberPositionForTerm,
    positionsForTerm,
} from '@/utils/keanggotaan';

const props = defineProps({
    term: { type: Object, default: null },
    positions: { type: Array, required: true },
    modelValue: { type: String, default: '' },
    anggota: { type: Boolean, default: false },
    error: { type: String, default: '' },
    emptyText: { type: String, default: 'Pilih periode terlebih dahulu untuk memilih jabatan.' },
});

const emit = defineEmits(['update:modelValue', 'update:anggota']);

const treePositions = computed(() => positionsForTerm(props.positions, props.term));
const memberPosition = computed(() => memberPositionForTerm(props.positions, props.term));
const canBeAnggota = computed(() => canUseMemberPosition(props.positions, props.term));

function setAnggota(value) {
    if (value && !canBeAnggota.value) return;

    emit('update:anggota', value);
    emit('update:modelValue', value ? (memberPosition.value?.id ?? '') : '');
}

watch(() => props.term, (term) => {
    if (!term) {
        if (props.anggota) emit('update:anggota', false);
        if (props.modelValue) emit('update:modelValue', '');
        return;
    }

    if (props.anggota) {
        if (canBeAnggota.value) {
            const memberId = memberPosition.value?.id ?? '';

            if (props.modelValue !== memberId) {
                emit('update:modelValue', memberId);
            }

            return;
        }

        emit('update:anggota', false);
    }

    if (props.modelValue !== '' && !treePositions.value.some((position) => position.id === props.modelValue)) {
        emit('update:modelValue', '');
    }
});
</script>

<template>
    <template v-if="term">
        <label
            :class="[
                'flex items-start gap-3 rounded-xl border border-line bg-elevated/40 p-3',
                canBeAnggota ? 'cursor-pointer' : 'cursor-not-allowed opacity-70',
            ]"
        >
            <input
                type="checkbox"
                :checked="anggota"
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
            v-if="!anggota"
            :model-value="modelValue"
            :positions="treePositions"
            :error="error"
            :disabled="!term"
            @update:model-value="emit('update:modelValue', $event)"
        />
        <div v-else class="rounded-xl border border-line bg-elevated/40 p-3">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jabatan</p>
            <p class="mt-1 text-sm font-semibold">Anggota <span class="font-normal text-muted">· {{ term.organization_code }}</span></p>
            <p v-if="error" class="mt-1 text-[11px] font-medium text-danger" role="alert">{{ error }}</p>
        </div>
    </template>
    <p v-else class="text-xs text-muted">{{ emptyText }}</p>
</template>
