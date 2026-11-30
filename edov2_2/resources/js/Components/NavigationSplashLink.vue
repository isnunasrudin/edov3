<script setup>
import { kunjungiDenganSplash } from '@/utils/navigationSplash';

const props = defineProps({ href: { type: String, required: true } });

function buka(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.currentTarget;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.origin !== window.location.origin) return;

    event.preventDefault();
    kunjungiDenganSplash(props.href);
}
</script>

<template>
    <a :href="href" @click="buka"><slot /></a>
</template>
