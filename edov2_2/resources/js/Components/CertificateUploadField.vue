<script setup>
import { computed, ref, useId } from 'vue';

const props = defineProps({
    modelValue: { type: [File, Object], default: null },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const id = useId();
const input = ref(null);
const label = computed(() => `${id}-file`);
const fileName = computed(() => props.modelValue?.name ?? '');

function choose(event) {
    emit('update:modelValue', event.target.files?.[0] ?? null);
}

function clear() {
    emit('update:modelValue', null);

    if (input.value) {
        input.value.value = '';
    }
}
</script>

<template>
    <div>
        <label :for="label" class="label">
            Sertifikat Pengkaderan <span class="font-normal text-muted">(jika ada)</span>
        </label>
        <input
            :id="label"
            ref="input"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png,.webp"
            class="input min-h-11 py-2 text-xs"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-error` : `${id}-hint`"
            @change="choose"
        />
        <p :id="`${id}-hint`" class="mt-1 text-[11px] text-muted">Opsional. PDF atau gambar, maksimal 10 MB.</p>
        <p v-if="fileName" class="mt-1.5 flex items-center justify-between gap-2 text-[11px] font-medium text-ink">
            <span class="truncate">{{ fileName }}</span>
            <button type="button" class="shrink-0 text-danger hover:underline" @click="clear">Hapus</button>
        </p>
        <p v-if="error" :id="`${id}-error`" class="mt-1 text-[11px] font-medium text-danger">{{ error }}</p>
    </div>
</template>
