<script setup>
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    positions: { type: Array, default: () => [] },
    error: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const categoryOrder = ['Pengurus Harian', 'Departemen', 'Lembaga', 'Badan'];
const open = reactive(new Set());

const sortPosition = (a, b) => (a.sort_order ?? 999) - (b.sort_order ?? 999) || a.name.localeCompare(b.name);

const tree = computed(() => {
    const positions = props.positions ?? [];
    const byId = new Map(positions.map((position) => [String(position.id), position]));
    const childrenByParent = new Map();
    const roots = [];

    for (const position of positions) {
        const parentId = position.parent_id !== null && position.parent_id !== undefined
            ? String(position.parent_id)
            : null;

        if (parentId && byId.has(parentId) && parentId !== String(position.id)) {
            const children = childrenByParent.get(parentId) ?? [];
            children.push(position);
            childrenByParent.set(parentId, children);
        } else {
            roots.push(position);
        }
    }

    const build = (position, visited = new Set()) => {
        const id = String(position.id);
        if (visited.has(id)) return { ...position, id, children: [] };

        const next = new Set(visited);
        next.add(id);
        const children = (childrenByParent.get(id) ?? [])
            .filter((child) => !next.has(String(child.id)))
            .sort(sortPosition)
            .map((child) => build(child, next));

        return { ...position, id, children };
    };

    const groups = new Map();

    for (const root of roots) {
        const category = root.category || 'Jabatan';
        const children = groups.get(category) ?? [];
        children.push(build(root));
        groups.set(category, children);
    }

    return [...groups.entries()]
        .sort(([a], [b]) => {
            const orderA = categoryOrder.indexOf(a);
            const orderB = categoryOrder.indexOf(b);
            return (orderA === -1 ? 99 : orderA) - (orderB === -1 ? 99 : orderB) || a.localeCompare(b);
        })
        .map(([name, children]) => ({
            id: `category:${name}`,
            name,
            rowType: 'category',
            children: children.sort(sortPosition),
        }));
});

const positionIndex = computed(() => {
    const map = new Map();

    const walk = (nodes, categoryName, pathNames = [], ancestorIds = []) => {
        for (const node of nodes) {
            const id = String(node.id);
            const nextPath = [...pathNames, node.name];
            map.set(id, {
                position: node,
                categoryId: `category:${categoryName}`,
                categoryName,
                ancestorIds,
                pathNames: nextPath,
            });
            walk(node.children ?? [], categoryName, nextPath, [...ancestorIds, id]);
        }
    };

    for (const group of tree.value) {
        walk(group.children, group.name);
    }

    return map;
});

const selected = computed(() => (
    props.modelValue ? positionIndex.value.get(String(props.modelValue)) ?? null : null
));
const selectedPath = computed(() => (
    selected.value ? `${selected.value.categoryName} · ${selected.value.pathNames.join(' / ')}` : ''
));

const visibleRows = computed(() => {
    const rows = [];

    const flatten = (nodes, depth) => {
        for (const node of nodes) {
            const id = String(node.id);
            const hasChildren = node.children.length > 0;
            const isOpen = open.has(id);

            rows.push({
                ...node,
                rowType: 'position',
                id,
                depth,
                hasChildren,
                open: isOpen,
            });

            if (hasChildren && isOpen) {
                flatten(node.children, depth + 1);
            }
        }
    };

    for (const group of tree.value) {
        const isOpen = open.has(group.id);
        rows.push({
            id: group.id,
            rowType: 'category',
            name: group.name,
            depth: 0,
            open: isOpen,
            hasChildren: group.children.length > 0,
            childrenCount: group.children.length,
        });

        if (isOpen) flatten(group.children, 1);
    }

    return rows;
});

function toggle(row) {
    if (props.disabled) return;

    if (open.has(row.id)) open.delete(row.id);
    else open.add(row.id);
}

function select(row) {
    if (props.disabled) return;

    if (row.rowType === 'category') {
        toggle(row);
        return;
    }

    emit('update:modelValue', row.id);
}

function clear() {
    if (props.disabled) return;

    emit('update:modelValue', '');
}

watch(selected, (entry) => {
    if (!entry) return;

    open.add(entry.categoryId);
    for (const id of entry.ancestorIds) open.add(id);
}, { immediate: true });
</script>

<template>
    <div :class="disabled ? 'opacity-60' : ''">
        <p class="label">
            Jabatan <span class="text-danger">*</span>
        </p>
        <div class="rounded-xl border border-line/70 bg-surface">
            <div class="flex items-center justify-between gap-2 border-b border-line/60 px-3 py-1.5">
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Dipilih</p>
                    <p class="mt-0.5 truncate text-xs font-semibold" :class="selected ? 'text-ink' : 'text-muted'">
                        {{ selectedPath || 'Belum dipilih' }}
                    </p>
                </div>
                <button v-if="modelValue && !disabled" type="button" class="shrink-0 text-[11px] font-semibold text-brand hover:underline" @click="clear">
                    Hapus pilihan
                </button>
            </div>

            <div class="max-h-64 overflow-y-auto p-1.5">
                <div v-if="visibleRows.length" class="space-y-0.5">
                    <div
                        v-for="row in visibleRows"
                        :key="row.id"
                        :class="[
                            'flex items-center gap-1 rounded-lg pr-2',
                            row.rowType === 'position' && row.id === modelValue ? 'bg-brand-soft/70' : 'hover:bg-elevated/60',
                        ]"
                        :style="{ paddingLeft: `${row.depth * 12}px` }"
                    >
                        <template v-if="row.rowType === 'category'">
                            <button
                                type="button"
                                class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink disabled:cursor-not-allowed"
                                :aria-label="`${row.open ? 'Tutup' : 'Buka'} ${row.name}`"
                                :aria-expanded="row.open"
                                :disabled="disabled"
                                @click="toggle(row)"
                            >
                                <i :class="['ph-light text-sm', row.open ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
                            </button>
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 text-left disabled:cursor-not-allowed"
                                :disabled="disabled"
                                @click="toggle(row)"
                            >
                                <span class="min-w-0 flex-1 truncate text-xs font-semibold text-muted">{{ row.name }}</span>
                                <span class="shrink-0 text-[10px] text-muted">{{ row.childrenCount }} jabatan</span>
                            </button>
                        </template>

                        <template v-else>
                            <button
                                v-if="row.hasChildren"
                                type="button"
                                class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink disabled:cursor-not-allowed"
                                :aria-label="`${row.open ? 'Tutup' : 'Buka'} sub-jabatan ${row.name}`"
                                :aria-expanded="row.open"
                                :disabled="disabled"
                                @click.stop="toggle(row)"
                            >
                                <i :class="['ph-light text-sm', row.open ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
                            </button>
                            <span v-else class="h-7 w-7 shrink-0"></span>
                            <button
                                type="button"
                                class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 text-left disabled:cursor-not-allowed"
                                :disabled="disabled"
                                @click="select(row)"
                            >
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-md bg-elevated text-muted">
                                    <i class="ph-light ph-identification-card text-xs" aria-hidden="true"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-medium text-ink">{{ row.name }}</span>
                                    <span v-if="row.code" class="block truncate text-[10px] text-muted">{{ row.code }}</span>
                                </span>
                                <i v-if="row.id === modelValue" class="ph-light ph-check-circle shrink-0 text-base text-brand" aria-label="Dipilih"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <p v-else class="px-3 py-4 text-center text-xs text-muted">Jabatan tidak ditemukan.</p>
            </div>
        </div>
        <p v-if="error" class="mt-1 text-[11px] font-medium text-danger" role="alert">{{ error }}</p>
    </div>
</template>
