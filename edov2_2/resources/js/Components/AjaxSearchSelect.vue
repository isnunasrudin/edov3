<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const model = defineModel({ type: [String, Number], default: null });

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    endpoint: { type: String, required: true },
    queryParam: { type: String, default: 'q' },
    placeholder: { type: String, default: 'Pilih…' },
    searchPlaceholder: { type: String, default: 'Cari…' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    clearable: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    autofocus: { type: Boolean, default: false },
    debounceMs: { type: Number, default: 250 },
    minChars: { type: Number, default: 1 },
});

const open = ref(false);
const query = ref('');
const options = ref([]);
const selectedLabel = ref('');
const loading = ref(false);
const searched = ref(false);
const loadError = ref('');
const activeIndex = ref(0);
const triggerRef = ref(null);
const dropdownRef = ref(null);
const searchRef = ref(null);
const position = ref({ top: 0, left: 0, width: 0 });

let timer = null;
let requestSeq = 0;
let controller = null;

const labelId = `${props.id}-label`;
const listboxId = `${props.id}-listbox`;

watch(model, (value) => {
    if (value === null || value === undefined || value === '') {
        selectedLabel.value = '';
        return;
    }

    const matched = options.value.find((option) => option.value === value);
    if (matched) selectedLabel.value = matched.label;
});

const selectedText = computed(() => selectedLabel.value || (model.value ? String(model.value) : ''));
const hasSelection = computed(() => model.value !== null && model.value !== undefined && model.value !== '');
const activeOptionId = computed(() => (
    open.value && options.value[activeIndex.value]
        ? `${props.id}-option-${activeIndex.value}`
        : undefined
));
const describedBy = computed(() => {
    const ids = [];
    if (props.hint) ids.push(`${props.id}-hint`);
    if (props.error) ids.push(`${props.id}-error`);
    return ids.length ? ids.join(' ') : undefined;
});

function measure() {
    if (!triggerRef.value || typeof window === 'undefined') return;

    const rect = triggerRef.value.getBoundingClientRect();
    const width = Math.min(rect.width, window.innerWidth - rect.left - 12);
    const height = 300;
    const openUp = window.innerHeight - rect.bottom < height && rect.top > height;

    position.value = {
        top: openUp ? Math.max(12, rect.top - height - 6) : Math.min(window.innerHeight - 12 - 280, rect.bottom + 6),
        left: Math.max(12, Math.min(rect.left, window.innerWidth - width - 12)),
        width,
    };
}

function abortRequest() {
    if (controller !== null) {
        controller.abort();
        controller = null;
    }
}

function clearRequestState() {
    clearTimeout(timer);
    timer = null;
    abortRequest();
    loading.value = false;
    searched.value = false;
    loadError.value = '';
    options.value = [];
    activeIndex.value = 0;
}

async function openPanel() {
    if (props.disabled) return;

    clearRequestState();
    query.value = '';
    measure();
    open.value = true;

    await nextTick();
    searchRef.value?.focus();
}

function closePanel() {
    clearTimeout(timer);
    timer = null;
    abortRequest();
    loading.value = false;
    open.value = false;
    query.value = '';
    searched.value = false;
    loadError.value = '';
    activeIndex.value = 0;
}

function togglePanel() {
    if (open.value) closePanel();
    else openPanel();
}

function normalizeItems(payload) {
    const rows = Array.isArray(payload?.items) ? payload.items : (Array.isArray(payload) ? payload : []);

    return rows.map((item) => {
        if (typeof item === 'string') {
            return { value: item, label: item, description: '' };
        }

        return {
            value: item.id ?? item.value,
            label: item.name ?? item.label ?? String(item.id ?? ''),
            description: item.description ?? '',
        };
    }).filter((item) => item.value !== null && item.value !== undefined && item.value !== '');
}

async function fetchOptions(term) {
    const seq = ++requestSeq;
    abortRequest();
    controller = new AbortController();
    loading.value = true;
    loadError.value = '';

    try {
        const url = new URL(props.endpoint, window.location.origin);
        url.searchParams.set(props.queryParam, term);

        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const payload = await response.json();
        if (seq !== requestSeq) return;

        options.value = normalizeItems(payload);
        if (model.value && options.value.some((option) => option.value === model.value)) {
            selectedLabel.value = options.value.find((option) => option.value === model.value).label;
        }
        searched.value = true;
        activeIndex.value = 0;
    } catch (error) {
        if (error?.name === 'AbortError' || seq !== requestSeq) return;
        options.value = [];
        searched.value = true;
        loadError.value = 'Gagal memuat data.';
    } finally {
        if (seq === requestSeq) loading.value = false;
    }
}

watch(query, (value) => {
    clearTimeout(timer);
    timer = null;

    if (!open.value) return;

    const term = String(value ?? '').trim();
    activeIndex.value = 0;

    if (term.length < props.minChars) {
        abortRequest();
        options.value = [];
        loading.value = false;
        searched.value = false;
        loadError.value = '';
        return;
    }

    loading.value = true;
    searched.value = false;
    loadError.value = '';
    timer = setTimeout(() => fetchOptions(term), props.debounceMs);
});

function selectOption(option) {
    model.value = option.value;
    selectedLabel.value = option.label;
    closePanel();
    triggerRef.value?.focus();
}

function clearValue() {
    model.value = null;
    selectedLabel.value = '';
    closePanel();
}

function onSearchKey(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!options.value.length) return;
        activeIndex.value = (activeIndex.value + 1) % options.value.length;
        nextTick(() => {
            document.getElementById(activeOptionId.value)?.scrollIntoView({ block: 'nearest' });
        });
        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!options.value.length) return;
        activeIndex.value = (activeIndex.value - 1 + options.value.length) % options.value.length;
        nextTick(() => {
            document.getElementById(activeOptionId.value)?.scrollIntoView({ block: 'nearest' });
        });
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        const option = options.value[activeIndex.value];
        if (option) selectOption(option);
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closePanel();
        triggerRef.value?.focus();
        return;
    }

    if (event.key === 'Tab') closePanel();
}

function onDocumentClick(event) {
    if (!open.value) return;
    if (triggerRef.value?.contains(event.target) || dropdownRef.value?.contains(event.target)) return;
    closePanel();
}

function onWindowChange() {
    if (open.value) measure();
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    window.addEventListener('resize', onWindowChange);
    window.addEventListener('scroll', onWindowChange, true);
});

onBeforeUnmount(() => {
    clearTimeout(timer);
    abortRequest();
    document.removeEventListener('click', onDocumentClick);
    window.removeEventListener('resize', onWindowChange);
    window.removeEventListener('scroll', onWindowChange, true);
});
</script>

<template>
    <div>
        <p v-if="!hideLabel" :id="labelId" class="label">
            {{ label }} <span v-if="required" class="text-danger">*</span>
        </p>
        <span v-else :id="labelId" class="sr-only">{{ label }}</span>

        <div class="relative">
            <button
                :id="id"
                ref="triggerRef"
                type="button"
                class="input relative flex h-11 w-full items-center justify-between gap-2 text-left"
                :class="[
                    hasSelection && clearable && !disabled ? 'pr-[4.5rem]' : 'pr-10',
                    error ? 'border-danger focus:border-danger focus:ring-danger/20' : '',
                ]"
                :disabled="disabled"
                :aria-labelledby="labelId"
                :aria-expanded="open"
                aria-haspopup="listbox"
                :aria-controls="open ? listboxId : undefined"
                :aria-describedby="describedBy"
                :aria-invalid="!!error"
                :data-autofocus="autofocus ? '' : undefined"
                @click="togglePanel"
            >
                <span :class="['min-w-0 flex-1 truncate', !hasSelection ? 'text-muted' : '']">
                    {{ hasSelection ? selectedText : placeholder }}
                </span>
                <i class="ph-light ph-caret-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-muted" aria-hidden="true"></i>
            </button>

            <button
                v-if="hasSelection && clearable && !disabled"
                type="button"
                class="absolute right-8 top-1/2 grid h-7 w-7 -translate-y-1/2 cursor-pointer place-items-center rounded-full text-muted transition hover:bg-elevated hover:text-ink"
                aria-label="Hapus pilihan"
                @click.stop="clearValue"
            >
                <i class="ph-light ph-x text-xs" aria-hidden="true"></i>
            </button>
        </div>

        <p v-if="hint" :id="`${id}-hint`" class="mt-1 text-[11px] text-muted">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="mt-1 text-[11px] font-medium text-danger">{{ error }}</p>

        <Teleport to="body">
            <div
                v-if="open"
                ref="dropdownRef"
                class="fixed z-[60] overflow-hidden rounded-xl border border-line/70 bg-surface shadow-[0_30px_70px_-30px_rgba(15,23,42,0.5)]"
                :style="{ top: `${position.top}px`, left: `${position.left}px`, width: `${position.width}px` }"
            >
                <div class="border-b border-line p-2">
                    <input
                        ref="searchRef"
                        v-model="query"
                        type="text"
                        class="input h-9"
                        :placeholder="searchPlaceholder"
                        role="combobox"
                        aria-autocomplete="list"
                        :aria-expanded="true"
                        :aria-controls="listboxId"
                        :aria-activedescendant="activeOptionId"
                        @keydown="onSearchKey"
                    />
                </div>

                <div
                    :id="listboxId"
                    role="listbox"
                    :aria-labelledby="labelId"
                    class="max-h-60 overflow-y-auto p-1.5"
                >
                    <div v-if="loading" class="flex items-center justify-center gap-2 px-3 py-4 text-xs text-muted" role="status">
                        <i class="ph-light ph-circle-notch animate-spin text-sm" aria-hidden="true"></i>
                        Mencari…
                    </div>
                    <template v-else>
                        <button
                            v-for="(option, index) in options"
                            :id="`${id}-option-${index}`"
                            :key="option.value"
                            type="button"
                            role="option"
                            :aria-selected="option.value === model"
                            :class="[
                                'flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left transition-colors',
                                index === activeIndex ? 'bg-elevated' : 'hover:bg-elevated',
                            ]"
                            @mouseenter="activeIndex = index"
                            @click="selectOption(option)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-ink">{{ option.label }}</span>
                                <span v-if="option.description" class="block truncate text-[11px] text-muted">
                                    {{ option.description }}
                                </span>
                            </span>
                            <i v-if="option.value === model" class="ph-light ph-check mt-1 text-sm text-brand" aria-hidden="true"></i>
                        </button>

                        <p v-if="loadError" class="px-3 py-4 text-center text-xs text-danger">{{ loadError }}</p>
                        <p v-else-if="searched" class="px-3 py-4 text-center text-xs text-muted">Tidak ada hasil.</p>
                        <p v-else class="px-3 py-4 text-center text-xs text-muted">Ketik untuk mencari.</p>
                    </template>
                </div>
            </div>
        </Teleport>
    </div>
</template>
