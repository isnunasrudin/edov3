<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { showToast } from '@/composables/useToast';

const page = usePage();
const open = ref(false);
const read = ref(false);
const root = ref(null);

const items = computed(() => page.props.notifications ?? []);
const unread = computed(() => !read.value && items.value.length > 0);

const tones = {
    brand: 'bg-brand-soft text-brand',
    accent: 'bg-accent-soft text-accent',
    info: 'bg-info-soft text-info',
};

function markAllRead() {
    read.value = true;
    showToast('Semua notifikasi ditandai sudah dibaca.', 'info');
}

function buka(item) {
    open.value = false;
    router.get(item.href);
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        open.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') open.value = false;
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative shrink-0">
        <button
            class="icon-btn relative"
            :aria-label="unread ? `Notifikasi, ${items.length} terbaru` : 'Notifikasi'"
            :aria-expanded="open"
            aria-controls="notif-menu"
            @click="open = !open"
        >
            <i class="ph-light ph-bell text-lg" aria-hidden="true"></i>
            <span
                v-if="unread"
                class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-danger ring-2 ring-surface"
            ></span>
        </button>

        <div
            v-if="open"
            id="notif-menu"
            class="absolute right-0 top-12 z-50 w-80 overflow-hidden rounded-2xl border border-line/70 bg-surface shadow-[0_30px_70px_-34px_rgba(15,23,42,0.5)]"
        >
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <p class="text-sm font-bold">Notifikasi</p>
                <button
                    v-if="items.length"
                    class="cursor-pointer text-xs font-semibold text-brand hover:underline"
                    @click="markAllRead"
                >
                    Tandai dibaca
                </button>
            </div>
            <ul v-if="items.length" class="max-h-80 divide-y divide-line overflow-y-auto">
                <li v-for="item in items" :key="item.title">
                    <button type="button" class="flex w-full cursor-pointer gap-3 px-4 py-3 text-left hover:bg-elevated" @click="buka(item)">
                        <span
                            :class="[
                                'mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg',
                                tones[item.tone] ?? tones.brand,
                            ]"
                        >
                            <i :class="['ph-light', item.icon]" aria-hidden="true"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold leading-snug">{{ item.title }}</span>
                            <span class="mt-0.5 block text-[11px] text-muted">{{ item.meta }}</span>
                        </span>
                        <i class="ph-light ph-caret-right ml-auto mt-1 shrink-0 text-sm text-muted" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>
            <p v-else class="px-4 py-6 text-center text-xs text-muted">Belum ada notifikasi.</p>
        </div>
    </div>
</template>
