<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import { showToast } from '@/composables/useToast';

const props = defineProps({
    open: { type: Boolean, default: false },
    eventId: { type: String, required: true },
    options: { type: Array, default: () => [] },
    assigned: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const selected = ref([]);
const error = ref('');

watch(() => props.open, (open) => {
    if (!open) return;
    selected.value = [...props.assigned];
    error.value = '';
});

const unselected = computed(() => props.options.filter((row) => !selected.value.includes(row.id)));

function add(id) {
    if (!selected.value.includes(id)) selected.value = [...selected.value, id];
}

function remove(id) {
    selected.value = selected.value.filter((row) => row !== id);
}

function submit() {
    error.value = '';

    router.put(`/sh3d0w/kaderisasi/${props.eventId}/materi`, { additional_material_ids: selected.value }, {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
            showToast('Materi tambahan event diperbarui.', 'success');
        },
        onError: (errors) => {
            error.value = errors.additional_material_ids ?? errors.material_ids ?? 'Materi tambahan gagal disimpan.';
        },
    });
}
</script>

<template>
    <BaseModal :open="open" title="Materi Tambahan" subtitle="Materi tambahan dipilih manual untuk event ini, di luar materi wajib jenis pengkaderan." size="lg" @close="emit('close')">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <section>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted">Materi tambahan tersedia</h3>
                    <ul v-if="unselected.length" class="mt-2 space-y-1.5">
                        <li v-for="row in unselected" :key="row.id" class="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-line bg-surface px-3 text-xs">
                            <span class="min-w-0"><span class="block font-mono text-[10px] text-muted">{{ row.code }}</span>{{ row.name }}</span>
                            <button type="button" class="btn-add btn-sm min-h-11 shrink-0" :aria-label="`Tambahkan ${row.name}`" @click="add(row.id)">
                                <i class="ph-light ph-plus" aria-hidden="true"></i>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="mt-2 text-xs text-muted">Semua materi tambahan yang tersedia sudah dipilih.</p>
                </section>

                <section>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-muted">Ditambahkan ke event ({{ selected.length }})</h3>
                    <ul v-if="selected.length" class="mt-2 space-y-1.5">
                        <li v-for="(id, index) in selected" :key="id" class="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-brand/40 bg-brand-soft px-3 text-xs text-brand">
                            <span class="min-w-0"><span class="block font-mono text-[10px]">{{ index + 1 }} · {{ options.find((row) => row.id === id)?.code ?? '' }}</span>{{ options.find((row) => row.id === id)?.name ?? id }}</span>
                            <button type="button" class="btn-ghost btn-sm min-h-11 shrink-0 hover:text-danger" :aria-label="`Lepas ${options.find((row) => row.id === id)?.name ?? id}`" @click="remove(id)">
                                <i class="ph-light ph-x" aria-hidden="true"></i>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="mt-2 text-xs text-muted">Belum ada materi tambahan pada event ini.</p>
                </section>
            </div>

            <p class="text-[11px] text-muted">Materi wajib dikelola dari jenis pengkaderan dan tidak dapat dilepas di sini. Materi tambahan yang sudah memiliki nilai tidak dapat dilepas.</p>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="emit('close')">Batal</button>
                <button type="submit" class="btn-primary min-h-11">Simpan Materi Tambahan</button>
            </div>
        </form>
    </BaseModal>
</template>
