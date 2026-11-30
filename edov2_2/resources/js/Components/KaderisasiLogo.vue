<script setup>
import { ref, watch } from 'vue';

const props = defineProps({ logo: { type: Object, default: null } });
const src = ref('');

watch(() => props.logo, (file, _, onCleanup) => {
    if (typeof File === 'undefined' || !(file instanceof File)) {
        src.value = '';
        return;
    }
    const url = URL.createObjectURL(file);
    src.value = url;
    onCleanup(() => URL.revokeObjectURL(url));
}, { immediate: true });
</script>

<template>
    <img v-if="src" :src="src" alt="" class="h-full w-full object-contain" />
    <slot v-else />
</template>
