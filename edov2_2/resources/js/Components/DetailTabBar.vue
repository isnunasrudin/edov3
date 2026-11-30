<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';

const props = defineProps({
    tabs: { type: Array, required: true },
    active: { type: String, required: true },
    label: { type: String, required: true },
});
const emit = defineEmits(['change']);
const scrollbox = ref(null);
const track = ref(null);
const indicator = shallowRef(null);
let resizeObserver;

function updateIndicator(reveal = false) {
    const active = track.value?.querySelector('[aria-selected="true"]');
    if (!active) {
        indicator.value = null;
        return;
    }
    const start = active.offsetLeft;
    const width = active.offsetWidth;
    if (indicator.value?.start !== start || indicator.value?.width !== width) {
        indicator.value = { start, width };
    }
    if (reveal && scrollbox.value) {
        const el = scrollbox.value;
        if (start < el.scrollLeft) el.scrollLeft = start;
        else if (start + width > el.scrollLeft + el.clientWidth) el.scrollLeft = start + width - el.clientWidth;
    }
}

function observeTabs() {
    updateIndicator(true);
    if (!resizeObserver || !track.value) return;
    resizeObserver.disconnect();
    resizeObserver.observe(track.value);
    track.value.querySelectorAll('[role="tab"]').forEach((button) => resizeObserver.observe(button));
}

onMounted(() => {
    if (typeof ResizeObserver !== 'undefined') resizeObserver = new ResizeObserver(() => updateIndicator());
    observeTabs();
});
watch(() => props.active, () => updateIndicator(true), { flush: 'post' });
watch(() => props.tabs, observeTabs, { flush: 'post' });
onBeforeUnmount(() => resizeObserver?.disconnect());

function step(event, index, offset) {
    const buttons = event.currentTarget.parentElement?.querySelectorAll('[role="tab"]');
    const target = (index + props.tabs.length + offset) % props.tabs.length;
    emit('change', props.tabs[target].key);
    buttons?.[target]?.focus({ preventScroll: true });
}
</script>

<template>
    <div ref="scrollbox" class="overflow-x-auto border-b border-line">
        <div ref="track" class="relative flex w-max min-w-full px-3 pt-3" role="tablist" :aria-label="label">
            <button
                v-for="(item, index) in tabs"
                :id="`tab-${item.key}`"
                :key="item.key"
                type="button"
                role="tab"
                :aria-selected="active === item.key"
                :aria-controls="`panel-${item.key}`"
                :tabindex="active === item.key ? 0 : -1"
                :class="['inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-xl px-3 text-xs font-bold sm:px-4', active === item.key ? 'text-brand' : 'text-muted hover:text-ink']"
                @click="emit('change', item.key)"
                @keydown.right.prevent="step($event, index, 1)"
                @keydown.left.prevent="step($event, index, -1)"
                @keydown.home.prevent="step($event, index, -index)"
                @keydown.end.prevent="step($event, index, tabs.length - 1 - index)"
            >
                <i v-if="item.icon" :class="['ph-light text-base', item.icon]" aria-hidden="true"></i>
                {{ item.label }}
                <slot :item="item" />
            </button>
            <span
                v-if="indicator"
                aria-hidden="true"
                class="tab-indicator pointer-events-none absolute bottom-0 left-0 h-0.5 bg-brand"
                :style="{ width: `${indicator.width}px`, transform: `translateX(${indicator.start}px)` }"
            ></span>
        </div>
    </div>
</template>

<style scoped>
.tab-indicator {
    transition: transform 200ms var(--ease-out-quint), width 200ms var(--ease-out-quint);
}
</style>
