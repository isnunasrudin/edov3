<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

const props = defineProps({
    label: { type: String, default: 'Pilih warna' },
    variant: { type: String, default: 'swatch' },
    allowTransparent: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
    presets: {
        type: Array,
        default: () => [
            '#000000', '#1e293b', '#475569', '#94a3b8', '#cbd5e1', '#f1f5f9', '#ffffff', '#fef3c7',
            '#fde68a', '#fbbf24', '#f59e0b', '#ea580c', '#dc2626', '#e11d48', '#db2777', '#c026d3',
            '#7c3aed', '#4f46e5', '#2563eb', '#0284c7', '#0891b2', '#0d9488', '#059669', '#16a34a',
        ],
    },
});

const triggerRef = ref(null);
const panelRef = ref(null);
const open = ref(false);
const panelStyle = ref({ top: '0px', left: '0px' });
const hexDraft = ref('');
const hexError = ref(false);
const lastColor = ref('#2563eb');
const hexId = useId();

const normalized = computed(() => {
    const value = String(model.value ?? '').trim();
    return value.toLowerCase() === 'transparent' ? 'transparent' : value;
});

const isTransparent = computed(() => !normalized.value || normalized.value === 'transparent');

const displayValue = computed(() => (isTransparent.value ? 'Transparan' : normalized.value));

const pickerColor = computed(() => toHex(normalized.value) || lastColor.value);

const nativeColor = computed(() => pickerColor.value);

function toHex(value) {
    if (!value) return null;

    const color = String(value).trim();

    if (/^#[0-9a-f]{6}$/i.test(color)) return color.toLowerCase();

    if (/^#[0-9a-f]{3}$/i.test(color)) {
        return `#${color[1]}${color[1]}${color[2]}${color[2]}${color[3]}${color[3]}`.toLowerCase();
    }

    const rgb = color.match(
        /^rgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})(?:\s*[,/]\s*[\d.]+%?)?\s*\)$/i,
    );

    if (!rgb) return null;

    return `#${[rgb[1], rgb[2], rgb[3]]
        .map((part) => Math.min(255, Number(part)).toString(16).padStart(2, '0'))
        .join('')}`;
}

function isValidHex(value) {
    return /^#[0-9a-f]{6}$/i.test(value);
}

function isPresetSelected(preset) {
    if (isTransparent.value) return false;

    const current = toHex(normalized.value);
    return !!current && current === preset.toLowerCase();
}

function normalizeHex(value) {
    let next = String(value ?? '').trim();

    if (!next.startsWith('#')) next = `#${next}`;
    if (/^#[0-9a-f]{3}$/i.test(next)) {
        next = `#${next[1]}${next[1]}${next[2]}${next[2]}${next[3]}${next[3]}`;
    }

    return next.toLowerCase();
}

function syncDraft() {
    if (isTransparent.value) {
        hexDraft.value = '';
        return;
    }

    hexDraft.value = toHex(normalized.value) || normalized.value;
}

function choose(value, close = true) {
    const next = value === 'transparent' ? 'transparent' : normalizeHex(value);

    model.value = next;

    if (next !== 'transparent') lastColor.value = toHex(next) || lastColor.value;

    syncDraft();
    hexError.value = false;

    if (close) closePanel();
}

function onNativeChange(event) {
    const value = event.target?.value;
    if (!value) return;

    lastColor.value = value;
    model.value = value;
    syncDraft();
    hexError.value = false;
    closePanel();
}

function commitHex(closeAfter = true) {
    const raw = String(hexDraft.value ?? '').trim();

    if (!raw) {
        hexError.value = false;
        return;
    }

    if (raw.toLowerCase() === 'transparent') {
        choose('transparent', closeAfter);
        return;
    }

    const value = normalizeHex(raw);

    if (!isValidHex(value)) {
        hexError.value = true;
        return;
    }

    choose(value, closeAfter);
}

function measure() {
    const trigger = triggerRef.value;
    if (!trigger) return;

    if (!trigger.isConnected) {
        closePanel(false);
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const width = panelRef.value?.offsetWidth || 272;
    const height = panelRef.value?.offsetHeight || 336;
    const gutter = 12;
    const gap = 8;

    let left = rect.left;
    left = Math.max(gutter, Math.min(left, window.innerWidth - width - gutter));

    let top = rect.bottom + gap;
    if (top + height > window.innerHeight - gutter) {
        top = Math.max(gutter, rect.top - height - gap);
    }

    panelStyle.value = { left: `${Math.round(left)}px`, top: `${Math.round(top)}px` };
}

function openPanel() {
    if (props.disabled) return;

    syncDraft();
    measure();
    open.value = true;
    nextTick(() => {
        measure();
        panelRef.value?.focus({ preventScroll: true });
    });
}

function closePanel(returnFocus = true) {
    if (!open.value) return;

    open.value = false;

    if (returnFocus) {
        nextTick(() => triggerRef.value?.focus({ preventScroll: true }));
    }
}

function togglePanel() {
    if (open.value) closePanel();
    else openPanel();
}

function onDocumentClick(event) {
    if (!open.value) return;
    if (triggerRef.value?.contains(event.target) || panelRef.value?.contains(event.target)) return;

    closePanel(false);
}

function onWindowChange() {
    if (open.value) measure();
}

function onKeydown(event) {
    if (!open.value || event.key !== 'Escape') return;

    event.preventDefault();
    closePanel();
}

watch(
    normalized,
    (value) => {
        if (value && value !== 'transparent') {
            const hex = toHex(value);
            if (hex) lastColor.value = hex;
        }

        if (!open.value) syncDraft();
    },
    { immediate: true },
);

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', onWindowChange);
    window.addEventListener('scroll', onWindowChange, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', onWindowChange);
    window.removeEventListener('scroll', onWindowChange, true);
});
</script>

<template>
    <div class="relative inline-flex">
        <button
            v-bind="$attrs"
            ref="triggerRef"
            type="button"
            class="color-picker-trigger"
            :class="variant === 'tool' ? 'color-picker-tool' : 'color-picker-swatch-button'"
            :disabled="disabled"
            :title="label"
            :aria-label="label"
            aria-haspopup="dialog"
            :aria-expanded="open"
            @mousedown.prevent
            @click="togglePanel"
        >
            <template v-if="variant === 'tool'">
                <slot name="icon" />
                <span
                    class="absolute bottom-1 h-1 w-4 overflow-hidden rounded-full ring-1 ring-black/10"
                    :class="{ 'cp-checker cp-transparent-mark': isTransparent }"
                    :style="isTransparent ? undefined : { backgroundColor: normalized }"
                    aria-hidden="true"
                ></span>
            </template>
            <span
                v-else
                class="block h-full w-full overflow-hidden rounded-[5px] ring-1 ring-black/10"
                :class="{ 'cp-checker cp-transparent-mark': isTransparent }"
                :style="isTransparent ? undefined : { backgroundColor: normalized }"
                aria-hidden="true"
            ></span>
        </button>

        <Teleport to="body">
            <Transition name="color-picker-pop">
                <div
                    v-if="open"
                    ref="panelRef"
                    class="color-picker-panel fixed z-[120] max-h-[calc(100vh-24px)] w-[17rem] overflow-y-auto rounded-2xl border border-line bg-surface p-3 text-ink shadow-2xl outline-none"
                    :style="panelStyle"
                    role="dialog"
                    :aria-label="`${label} — pilih warna`"
                    tabindex="-1"
                    @click.stop
                >
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink">{{ label }}</p>
                            <p class="mt-0.5 truncate text-[10px] text-muted">{{ displayValue }}</p>
                        </div>
                        <button
                            type="button"
                            class="icon-btn h-7 w-7 shrink-0 text-muted"
                            aria-label="Tutup pemilih warna"
                            title="Tutup"
                            @click="closePanel()"
                        >
                            <i class="ph-light ph-x text-sm" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-8 gap-1" role="group" aria-label="Warna cepat">
                        <button
                            v-for="preset in presets"
                            :key="preset"
                            type="button"
                            class="group relative h-6 w-full overflow-hidden rounded-md ring-1 ring-black/10 transition-transform hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                            :style="{ backgroundColor: preset }"
                            :title="preset"
                            :aria-label="`Pilih warna ${preset}`"
                            :aria-pressed="isPresetSelected(preset)"
                            @click="choose(preset)"
                        >
                            <i
                                v-if="isPresetSelected(preset)"
                                class="ph-bold ph-check absolute inset-0 grid place-items-center text-[11px] text-white drop-shadow-[0_1px_2px_rgba(0,0,0,0.75)]"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>

                    <div class="mt-3 grid grid-cols-[auto_minmax(0,1fr)] items-end gap-2">
                        <label class="flex flex-col items-center gap-1 text-[10px] text-muted">
                            <span>Kustom</span>
                            <input
                                :value="nativeColor"
                                type="color"
                                class="h-8 w-10 cursor-pointer rounded-lg border border-line bg-surface p-0.5"
                                aria-label="Pilih warna kustom"
                                @change="onNativeChange"
                            />
                        </label>

                        <form class="min-w-0" @submit.prevent="commitHex()">
                            <label class="label !mb-1 !text-[10px]" :for="hexId">Kode hex</label>
                            <input
                                :id="hexId"
                                v-model="hexDraft"
                                type="text"
                                class="input h-8 px-2 font-mono text-[11px] uppercase"
                                :class="hexError ? 'border-danger' : ''"
                                placeholder="#RRGGBB"
                                maxlength="11"
                                autocomplete="off"
                                spellcheck="false"
                                aria-label="Kode warna hex"
                                @blur="commitHex(false)"
                                @input="hexError = false"
                            />
                        </form>
                    </div>

                    <button
                        v-if="allowTransparent"
                        type="button"
                        class="mt-2 flex w-full items-center gap-2 rounded-lg border border-line px-2 py-1.5 text-left text-[11px] font-medium text-ink transition-colors hover:bg-elevated"
                        :class="isTransparent ? 'border-brand bg-brand-soft text-brand' : ''"
                        :aria-pressed="isTransparent"
                        @click="choose('transparent')"
                    >
                        <span class="cp-checker cp-transparent-mark h-5 w-5 shrink-0 rounded ring-1 ring-black/10" aria-hidden="true"></span>
                        <span class="flex-1">Transparan</span>
                        <i v-if="isTransparent" class="ph-bold ph-check text-xs" aria-hidden="true"></i>
                    </button>

                    <div class="mt-2 flex items-center justify-between gap-2">
                        <p class="text-[10px] text-muted">Pilih warna atau masukkan kode hex.</p>
                        <button type="button" class="chip !py-1 !text-[10px]" @click="closePanel()">Selesai</button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.color-picker-trigger {
    display: inline-grid;
    place-items: center;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}

.color-picker-swatch-button {
    height: 1.75rem;
    width: 1.75rem;
    padding: 0.125rem;
    border: 1px solid rgb(var(--line));
    border-radius: 0.5rem;
    background: rgb(var(--surface));
    transition: border-color 150ms ease, transform 150ms ease;
}

.color-picker-swatch-button:hover {
    border-color: rgb(var(--brand));
}

.color-picker-swatch-button:active {
    transform: scale(0.94);
}

.color-picker-tool {
    position: relative;
    height: 2rem;
    width: 2rem;
    border-radius: 0.55rem;
    color: rgb(var(--muted));
    transition: background-color 180ms ease, color 180ms ease, transform 180ms ease;
}

.color-picker-tool:hover {
    background: rgb(var(--elevated));
    color: rgb(var(--ink));
}

.color-picker-tool:active {
    transform: scale(0.94);
}

.color-picker-trigger:focus-visible {
    outline: 2px solid rgb(var(--brand));
    outline-offset: 2px;
}

.color-picker-trigger:disabled {
    cursor: not-allowed;
    opacity: 0.45;
}

.cp-checker {
    background-color: #fff;
    background-image:
        linear-gradient(45deg, #cbd5e1 25%, transparent 25%),
        linear-gradient(-45deg, #cbd5e1 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #cbd5e1 75%),
        linear-gradient(-45deg, transparent 75%, #cbd5e1 75%);
    background-size: 8px 8px;
    background-position: 0 0, 0 4px, 4px -4px, -4px 0;
}

.cp-transparent-mark {
    position: relative;
}

.cp-transparent-mark::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(
        135deg,
        transparent 43%,
        rgb(var(--danger)) 43%,
        rgb(var(--danger)) 57%,
        transparent 57%
    );
}

.color-picker-pop-enter-active,
.color-picker-pop-leave-active {
    transition: opacity 140ms ease, transform 140ms ease;
    transform-origin: top left;
}

.color-picker-pop-enter-from,
.color-picker-pop-leave-to {
    opacity: 0;
    transform: translateY(-4px) scale(0.98);
}
</style>
