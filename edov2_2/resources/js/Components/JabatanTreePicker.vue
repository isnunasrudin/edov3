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

const tree = computed(() => {
    const groups = new Map();

    for (const position of props.positions) {
        const category = position.category || 'Jabatan';

        if (!groups.has(category)) {
            groups.set(category, []);
        }

        groups.get(category).push({ ...position, category });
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
            children: children.sort((a, b) => (a.sort_order ?? 999) - (b.sort_order ?? 999) || a.name.localeCompare(b.name)),
        }));
});

const allPositions = computed(() => tree.value.flatMap((group) => group.children.map((position) => ({
    ...position,
    categoryId: group.id,
    categoryName: group.name,
}))));
const positionById = computed(() => new Map(allPositions.value.map((position) => [position.id, position])));
const selected = computed(() => (props.modelValue ? positionById.value.get(props.modelValue) ?? null : null));
const selectedPath = computed(() => (selected.value ? `${selected.value.categoryName} · ${selected.value.name}` : ''));

const visibleRows = computed(() => {
    const rows = [];

    for (const group of tree.value) {
        const expanded = open.has(group.id);

        rows.push({
            id: group.id,
            name: group.name,
            rowType: 'group',
            depth: 0,
            expandable: group.children.length > 0,
            open: expanded,
            childrenCount: group.children.length,
        });

        if (expanded) {
            for (const position of group.children) {
                rows.push({
                    ...position,
                    rowType: 'leaf',
                    depth: 1,
                    categoryId: group.id,
                    categoryName: group.name,
                });
            }
        }
    }

    return rows;
});

function toggle(group) {
    if (props.disabled) return;

    if (open.has(group.id)) open.delete(group.id);
    else open.add(group.id);
}

function select(row) {
    if (props.disabled) return;

    if (row.rowType === 'group') {
        toggle(row);
        return;
    }

    emit('update:modelValue', row.id);
}

function clear() {
    if (props.disabled) return;

    emit('update:modelValue', '');
}

watch(selected, (position) => {
    if (position) {
        open.add(position.categoryId);
    }
}, { immediate: true });
</script>

<template>
    <div :class="disabled ? 'opacity-60' : ''">
        <p class="label">
            Jabatan <span class="text-danger">*</span>
        </p>
        <div class="rounded-xl border border-line/70 bg-surface">
            <div class="flex items-center justify-between gap-2 border-b border-line/60 px-3 py-2">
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

            <div class="max-h-64 overflow-y-auto p-2">
                <div v-if="visibleRows.length" class="space-y-0.5">
                    <div
                        v-for="row in visibleRows"
                        :key="row.id"
                        :class="[
                            'flex items-center gap-1 rounded-lg pr-2',
                            row.rowType === 'leaf' && row.id === modelValue ? 'bg-brand-soft/70' : 'hover:bg-elevated/60',
                        ]"
                        :style="{ paddingLeft: `${row.depth * 14}px` }"
                    >
                        <template v-if="row.rowType === 'group'">
                            <button
                                type="button"
                                class="grid h-8 w-8 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink disabled:cursor-not-allowed"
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
                            <span class="h-8 w-8 shrink-0"></span>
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
                <p v-else class="px-3 py-6 text-center text-xs text-muted">Jabatan tidak ditemukan.</p>
            </div>
        </div>
        <p v-if="error" class="mt-1 text-[11px] font-medium text-danger" role="alert">{{ error }}</p>
    </div>
</template>
