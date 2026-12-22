<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { ADDRESS_LEVELS } from '@/data/reference';

const props = defineProps({
    modelValue: { type: String, default: '' },
    addresses: { type: Array, default: () => [] },
    autofocus: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const query = ref('');
const open = reactive(new Set());
const levelClasses = {
    provinsi: 'bg-brand-soft text-brand',
    kabupaten: 'bg-info-soft text-info',
    kecamatan: 'bg-accent-soft text-accent',
};

const tree = computed(() => {
    const byId = new Map(props.addresses.map((row) => [row.id, { ...row, children: [] }]));
    const roots = [];

    for (const node of byId.values()) {
        const parent = node.parent_id ? byId.get(node.parent_id) : null;
        if (parent) parent.children.push(node);
        else roots.push(node);
    }

    const sort = (rows) => {
        rows.sort((a, b) => (a.code ?? a.name ?? '').localeCompare(b.code ?? b.name ?? ''));
        rows.forEach((row) => sort(row.children));
    };
    sort(roots);

    return roots;
});

const byId = computed(() => {
    const map = new Map();

    const walk = (rows) => rows.forEach((row) => {
        map.set(row.id, row);
        walk(row.children);
    });
    walk(tree.value);

    return map;
});

const selected = computed(() => (props.modelValue ? byId.value.get(props.modelValue) ?? null : null));
const selectedPath = computed(() => {
    const path = [];
    let node = selected.value;

    while (node) {
        path.unshift(node.name);
        node = node.parent_id ? byId.value.get(node.parent_id) : null;
    }

    return path.join(' · ');
});

const visibleRows = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term) {
        return props.addresses
            .filter((row) => row.level === 'desa' && `${row.label ?? row.name} ${row.code ?? ''}`.toLowerCase().includes(term))
            .sort((a, b) => (a.label ?? a.name).localeCompare(b.label ?? b.name))
            .map((row) => ({ ...row, depth: 0, expandable: false, open: false, searchResult: true }));
    }

    const rows = [];
    const walk = (nodes, depth) => nodes.forEach((node) => {
        const expandable = node.children.length > 0;
        rows.push({ ...node, depth, expandable, open: open.has(node.id) });
        if (expandable && open.has(node.id)) walk(node.children, depth + 1);
    });
    walk(tree.value, 0);

    return rows;
});

function levelLabel(level) {
    return level === 'komisariat'
        ? 'Komisariat'
        : ADDRESS_LEVELS.find((item) => item.value === level)?.label ?? level;
}

function levelClass(level) {
    return levelClasses[level] ?? 'border border-line bg-elevated text-muted';
}

function toggle(node) {
    if (!node.children?.length) return;

    if (open.has(node.id)) open.delete(node.id);
    else open.add(node.id);
}

function select(node) {
    if (node.level !== 'desa') {
        toggle(node);
        return;
    }

    emit('update:modelValue', node.id);
}

function clear() {
    emit('update:modelValue', '');
}

watch(selected, (node) => {
    let parent = node?.parent_id ? byId.value.get(node.parent_id) : null;

    while (parent) {
        open.add(parent.id);
        parent = parent.parent_id ? byId.value.get(parent.parent_id) : null;
    }
}, { immediate: true });
</script>

<template>
    <div class="rounded-xl border border-line/70 bg-surface">
        <div class="flex flex-wrap items-center gap-2 border-b border-line px-3 py-2">
            <i class="ph-light ph-tree-structure text-base text-muted" aria-hidden="true"></i>
            <input v-model="query" type="search" class="h-9 min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted" placeholder="Cari desa/kelurahan…" autocomplete="off" aria-label="Cari desa atau kelurahan" :data-autofocus="autofocus ? '' : undefined" />
            <button v-if="modelValue" type="button" class="text-[11px] font-semibold text-brand hover:underline" @click="clear">Hapus pilihan</button>
        </div>

        <div class="border-b border-line/60 px-3 py-2">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Dipilih</p>
            <p class="mt-0.5 truncate text-xs font-semibold" :class="selected ? 'text-ink' : 'text-muted'">{{ selectedPath || 'Belum dipilih' }}</p>
            <p class="mt-1 text-[10px] text-muted">Hanya desa/kelurahan yang dapat dipilih.</p>
        </div>

        <div class="max-h-64 overflow-y-auto p-2">
            <div v-if="visibleRows.length" class="space-y-0.5">
                <div
                    v-for="row in visibleRows"
                    :key="row.id"
                    :class="['flex items-center gap-1 rounded-lg pr-2', row.id === modelValue ? 'bg-brand-soft/70' : 'hover:bg-elevated/60']"
                    :style="{ paddingLeft: `${row.depth * 14}px` }"
                >
                    <button
                        v-if="row.expandable"
                        type="button"
                        class="grid h-8 w-8 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink"
                        :aria-label="`${row.open ? 'Tutup' : 'Buka'} ${row.name}`"
                        :aria-expanded="row.open"
                        @click="toggle(row)"
                    >
                        <i :class="['ph-light text-sm', row.open ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
                    </button>
                    <span v-else class="h-8 w-8 shrink-0"></span>

                    <button type="button" class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 text-left" @click="select(row)">
                        <span :class="['badge shrink-0', levelClass(row.level)]">{{ levelLabel(row.level) }}</span>
                        <span class="min-w-0 flex-1 truncate text-xs font-medium" :class="row.level !== 'desa' ? 'text-muted' : ''">{{ row.searchResult ? row.label : row.name }}</span>
                        <i v-if="row.id === modelValue && row.level === 'desa'" class="ph-light ph-check-circle shrink-0 text-base text-brand" aria-label="Dipilih"></i>
                        <span v-else-if="row.level !== 'desa'" class="shrink-0 text-[10px] text-muted">grup</span>
                    </button>
                </div>
            </div>
            <p v-else class="px-3 py-6 text-center text-xs text-muted">Wilayah tidak ditemukan.</p>
        </div>
    </div>
</template>
