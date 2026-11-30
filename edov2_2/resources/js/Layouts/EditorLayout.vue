<script setup>
import ToastStack from '@/Components/ToastStack.vue';
</script>

<template>
    <div class="min-h-dvh bg-canvas font-sans text-ink antialiased">
        <slot />
        <ToastStack />
    </div>
</template>
