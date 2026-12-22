<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { showToast } from '@/composables/useToast';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    trainingTypes: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const TYPES = [
    { value: 'tor', label: 'TOR' },
    { value: 'lpj', label: 'LPJ' },
    { value: 'photo', label: 'Dokumentasi' },
    { value: 'other', label: 'Berkas lain' },
];

const selectedCode = ref(props.trainingTypes[0]?.code ?? '');
const selected = computed(() => props.trainingTypes.find((row) => row.code === selectedCode.value) ?? null);
const rows = ref([]);
const error = ref('');

function sync() {
    rows.value = (selected.value?.checklist ?? []).map((row) => ({
        attachment_type: row.attachment_type,
        item_name: row.item_name,
        is_required: row.is_required,
    }));
    error.value = '';
}

watch(selected, sync, { immediate: true });
watch(() => props.trainingTypes, sync);

function addRow() {
    rows.value.push({ attachment_type: 'photo', item_name: '', is_required: true });
}

function removeRow(index) {
    rows.value.splice(index, 1);
}

function simpan() {
    error.value = '';

    router.put(`/sh3d0w/kaderisasi/pengaturan/administrasi/${selectedCode.value}`, {
        items: rows.value.map((row) => ({
            attachment_type: row.attachment_type,
            item_name: pascalCase(row.item_name),
            is_required: row.is_required,
        })),
    }, {
        preserveScroll: true,
        onSuccess: () => showToast('Template administrasi disimpan.'),
        onError: (errors) => { error.value = errors.items ?? 'Template gagal disimpan.'; },
    });
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="w-full sm:max-w-sm">
                <label for="administrasi-jenis" class="label">Jenis pengkaderan</label>
                <select id="administrasi-jenis" v-model="selectedCode" class="select min-h-11">
                    <option v-for="type in trainingTypes" :key="type.code" :value="type.code">{{ type.code }} — {{ type.name }}</option>
                </select>
            </div>
            <button v-if="canManage" type="button" class="btn-ghost btn-sm min-h-10" @click="addRow"><i class="ph-light ph-plus" aria-hidden="true"></i> Item</button>
        </div>

        <p class="text-xs text-muted">Checklist ini menyalin item ke event baru; event lama tetap memakai item saat dibuat. Kunci sesi diturunkan dari nama item.</p>
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>

        <div v-if="rows.length" class="space-y-2">
            <div v-for="(row, index) in rows" :key="index" class="grid gap-2 sm:grid-cols-[10rem_1fr_auto_auto]">
                <select v-model="row.attachment_type" :disabled="!canManage" class="select min-h-10 text-xs" aria-label="Jenis berkas">
                    <option v-for="type in TYPES" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
                <input v-model="row.item_name" :disabled="!canManage" class="input min-h-10 text-xs" maxlength="150" placeholder="Nama item" aria-label="Nama item checklist" />
                <label class="flex min-h-10 items-center gap-2 rounded-lg border border-line px-2 text-xs">
                    <input v-model="row.is_required" :disabled="!canManage" type="checkbox" class="h-4 w-4 rounded border-line text-brand" />
                    Wajib
                </label>
                <button v-if="canManage" type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" aria-label="Hapus item" @click="removeRow(index)"><i class="ph-light ph-x" aria-hidden="true"></i></button>
            </div>
        </div>
        <p v-else class="text-xs text-muted">Belum ada item checklist untuk jenis ini.</p>

        <div class="flex justify-end border-t border-line pt-4">
            <button v-if="canManage" type="button" class="btn-primary min-h-10" @click="simpan">Simpan Template</button>
        </div>
    </div>
</template>
