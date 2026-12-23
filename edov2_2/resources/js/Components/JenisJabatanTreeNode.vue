<script setup>
import { computed } from 'vue';
import StatusBadge from './StatusBadge.vue';
import { levelsLabel } from '@/utils/jabatan';

defineOptions({ name: 'JenisJabatanTreeNode' });

const props = defineProps({
    node: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    collapsed: { type: Object, required: true },
});

const emit = defineEmits(['toggle', 'add-child', 'edit', 'delete']);

const children = computed(() => props.node.children ?? []);
const hasChildren = computed(() => children.value.length > 0);
const isOpen = computed(() => !props.collapsed.has(props.node.id));
</script>

<template>
    <div>
        <div class="flex items-center gap-1.5 px-2 py-1">
            <button
                v-if="hasChildren"
                type="button"
                class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink"
                :aria-label="`${isOpen ? 'Tutup' : 'Buka'} sub-jabatan ${node.name}`"
                :aria-expanded="isOpen"
                @click="emit('toggle', node.id)"
            >
                <i :class="['ph-light text-sm', isOpen ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
            </button>
            <span v-else class="h-7 w-7 shrink-0"></span>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="truncate text-xs font-semibold">{{ node.name }}</span>
                    <span v-if="node.default" class="badge px-1.5 py-0 text-[10px] bg-brand-soft text-brand">Bawaan</span>
                    <StatusBadge :status="node.active ? 'Aktif' : 'Non-aktif'" />
                </div>
                <p class="truncate text-[10px] text-muted">
                    <span class="font-mono">{{ node.code }}</span> · {{ node.type }}{{ node.multiple ? ' · jamak' : '' }} · {{ levelsLabel(node.allowed_levels) }} · {{ node.used }} dipakai
                </p>
            </div>

            <div v-if="canManage" class="flex shrink-0 items-center justify-end gap-0.5">
                <button
                    type="button"
                    class="icon-btn-sm h-7 w-7 text-success hover:bg-success-soft"
                    :aria-label="`Tambah sub-jabatan ${node.name}`"
                    title="Tambah sub-jabatan"
                    @click="emit('add-child', node)"
                >
                    <i class="ph-light ph-plus text-sm" aria-hidden="true"></i>
                </button>
                <button type="button" class="icon-btn-sm h-7 w-7" :aria-label="`Ubah ${node.name}`" title="Ubah jabatan" @click="emit('edit', node)">
                    <i class="ph-light ph-pencil-simple text-sm" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    class="icon-btn-sm h-7 w-7 hover:text-danger disabled:opacity-40"
                    :disabled="node.default || node.used > 0 || hasChildren"
                    :aria-label="`Hapus ${node.name}`"
                    :title="hasChildren ? 'Masih memiliki sub-jabatan' : 'Hapus jabatan'"
                    @click="emit('delete', node)"
                >
                    <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div v-if="hasChildren" v-show="isOpen" class="ml-3 mt-1 space-y-0.5 border-l border-line/60 pl-2 sm:ml-4">
            <JenisJabatanTreeNode
                v-for="child in children"
                :key="child.id"
                :node="child"
                :can-manage="canManage"
                :collapsed="collapsed"
                @toggle="emit('toggle', $event)"
                @add-child="emit('add-child', $event)"
                @edit="emit('edit', $event)"
                @delete="emit('delete', $event)"
            />
        </div>
    </div>
</template>
