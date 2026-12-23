<script setup>
import { computed, useId } from 'vue';
import { ADDRESS_LEVELS } from '@/data/reference';

defineOptions({ name: 'AlamatTreeNode' });

const props = defineProps({
    node: { type: Object, required: true },
});

const emit = defineEmits(['toggle', 'retry', 'edit', 'delete', 'add-child']);
const panelId = useId();
const hasChildren = computed(() => props.node.childCount > 0);
const canAddChild = computed(() => !['desa', 'komisariat'].includes(props.node.tingkat));

const levelLabel = computed(() => props.node.tingkat === 'komisariat'
    ? 'Komisariat'
    : ADDRESS_LEVELS.find((level) => level.value === props.node.tingkat)?.label ?? props.node.tingkat,
);

const levelClass = computed(() => {
    if (props.node.tingkat === 'provinsi') return 'bg-brand-soft text-brand';
    if (props.node.tingkat === 'kabupaten') return 'bg-info-soft text-info';
    if (props.node.tingkat === 'kecamatan') return 'bg-accent-soft text-accent';
    return 'border border-line bg-elevated text-muted';
});
</script>

<template>
    <div>
        <div class="flex items-center gap-1.5 rounded-lg border border-line/70 bg-surface px-2 py-1 transition-colors hover:bg-elevated/40">
            <button
                v-if="node.expandable"
                type="button"
                class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted transition hover:bg-elevated hover:text-ink"
                :aria-label="`${node.open ? 'Tutup' : 'Buka'} turunan ${node.nama}`"
                :aria-expanded="node.open"
                :aria-controls="panelId"
                @click="emit('toggle', node)"
            >
                <i :class="['ph-light text-sm', node.open ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
            </button>
            <span v-else class="h-7 w-7 shrink-0"></span>

            <span :class="['badge shrink-0 px-1.5 py-0 text-[10px]', levelClass]">{{ levelLabel }}</span>
            <span class="min-w-0 flex-1 truncate text-xs font-semibold sm:text-sm">{{ node.nama }}</span>
            <span class="hidden font-mono text-[10px] text-muted md:inline">{{ node.kode }}</span>
            <span v-if="hasChildren" class="badge hidden px-1.5 py-0 text-[10px] border border-line bg-elevated text-muted sm:inline-flex">{{ node.childCount }} turunan</span>

            <div class="ml-auto flex shrink-0 items-center gap-0.5">
                <button
                    v-if="canAddChild"
                    type="button"
                    class="icon-btn-sm h-7 w-7 text-success hover:bg-success-soft hover:text-success"
                    :aria-label="`Tambah turunan ${node.nama}`"
                    title="Tambah turunan"
                    @click="emit('add-child', node)"
                >
                    <i class="ph-light ph-plus text-sm" aria-hidden="true"></i>
                </button>
                <button type="button" class="icon-btn-sm h-7 w-7" :aria-label="`Ubah ${node.nama}`" title="Ubah" @click="emit('edit', node)">
                    <i class="ph-light ph-pencil-simple text-sm" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    class="icon-btn-sm h-7 w-7 hover:text-danger disabled:cursor-not-allowed disabled:opacity-40"
                    :aria-label="`Hapus ${node.nama}`"
                    :title="hasChildren ? 'Masih memiliki turunan' : 'Hapus'"
                    :disabled="hasChildren"
                    @click="emit('delete', node)"
                >
                    <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div v-if="node.expandable" v-show="node.open" :id="panelId" :aria-busy="node.status === 'loading'" class="ml-2 mt-1 space-y-1 border-l border-line/70 pl-2 sm:ml-3">
            <p v-if="node.status === 'loading'" role="status" class="flex items-center gap-1.5 px-2 py-1 text-[11px] text-muted">
                <i class="ph-light ph-circle-notch animate-spin text-sm" aria-hidden="true"></i>
                Memuat turunan…
            </p>
            <div v-else-if="node.status === 'error'" class="flex flex-wrap items-center gap-1.5 px-2 py-1">
                <p role="alert" class="text-[11px] text-danger">Turunan gagal dimuat.</p>
                <button type="button" class="btn-secondary btn-sm min-h-8" @click="emit('retry', node.id)">Coba Lagi</button>
            </div>
            <AlamatTreeNode
                v-for="child in node.children"
                :key="child.id"
                :node="child"
                @toggle="emit('toggle', $event)"
                @retry="emit('retry', $event)"
                @edit="emit('edit', $event)"
                @delete="emit('delete', $event)"
                @add-child="emit('add-child', $event)"
            />
        </div>
    </div>
</template>
