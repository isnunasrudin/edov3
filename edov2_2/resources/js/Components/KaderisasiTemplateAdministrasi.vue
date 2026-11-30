<script setup>
import { computed, ref, useId, watch } from 'vue';
import { FORMAL_PENGKADERAN } from '@/data/reference';
import { kaderisasi } from '@/stores/dashboard';
import { ADMIN_TYPES, singleAdminFile } from '@/stores/kaderisasiReferensi';
import { showToast } from '@/composables/useToast';

const { referensi } = kaderisasi;
const prefix = useId();
const type = ref('MAKESTA');
const rows = ref([]);
const error = ref('');
const nonformal = computed(() => kaderisasi.namaNonformal().sort((a, b) => a.localeCompare(b, 'id')));

watch(type, (value) => {
    rows.value = referensi.templateJenjang(value);
    error.value = '';
}, { immediate: true });

function add() {
    let index = rows.value.length + 1;
    const keys = new Set(rows.value.map((row) => row.key));
    while (keys.has(`item-${index}`)) index += 1;
    rows.value.push({ key: `item-${index}`, label: '', type: 'other', sessionName: '', perMaterial: false });
}

function move(index, offset) {
    const target = index + offset;
    if (target < 0 || target >= rows.value.length) return;
    const next = [...rows.value];
    [next[index], next[target]] = [next[target], next[index]];
    rows.value = next;
}

function changeType(row) {
    if (singleAdminFile(row.type)) {
        row.perMaterial = false;
        row.sessionName = '';
    }
}

function save() {
    const result = referensi.simpanTemplate(type.value, rows.value);
    error.value = result.error ?? '';
    if (!result.rows) return;
    rows.value = referensi.templateJenjang(type.value);
    showToast('Template administrasi disimpan. Berkas event tidak diubah.');
}
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="save">
        <div>
            <h2 class="text-sm font-bold">Template Administrasi</h2>
            <p class="mt-1 text-xs text-muted">Checklist dipakai bersama oleh event dengan jenjang atau nama kegiatan yang sama. Mengubah checklist tidak menghapus berkas yang sudah disimpan di event.</p>
        </div>
        <div class="max-w-sm">
            <label :for="`${prefix}-type`" class="label">Jenis / Nama Kegiatan</label>
            <select :id="`${prefix}-type`" v-model="type" class="select min-h-11">
                <optgroup label="Formal"><option v-for="item in FORMAL_PENGKADERAN" :key="item.shortname" :value="item.shortname">{{ item.shortname }}</option></optgroup>
                <optgroup v-if="nonformal.length" label="Non-formal"><option v-for="name in nonformal" :key="name" :value="name">{{ name }}</option></optgroup>
            </select>
        </div>
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div v-for="(row, index) in rows" :key="index" class="rounded-xl border border-line bg-elevated/40 p-3">
            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                <div><label :for="`${prefix}-key-${index}`" class="label">Key item</label><input :id="`${prefix}-key-${index}`" v-model="row.key" class="input min-h-11" maxlength="100" /></div>
                <div><label :for="`${prefix}-label-${index}`" class="label">Nama item</label><input :id="`${prefix}-label-${index}`" v-model="row.label" class="input min-h-11" maxlength="150" /></div>
                <div><label :for="`${prefix}-kind-${index}`" class="label">Jenis berkas</label><select :id="`${prefix}-kind-${index}`" v-model="row.type" class="select min-h-11" @change="changeType(row)"><option v-for="entry in ADMIN_TYPES" :key="entry.value" :value="entry.value">{{ entry.label }}</option></select></div>
                <div v-if="!singleAdminFile(row.type) && !row.perMaterial"><label :for="`${prefix}-session-${index}`" class="label">Nama sesi / berkas</label><input :id="`${prefix}-session-${index}`" v-model="row.sessionName" class="input min-h-11" maxlength="100" /></div>
            </div>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                <label v-if="!singleAdminFile(row.type)" class="flex min-h-11 items-center gap-2 text-xs"><input v-model="row.perMaterial" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /> Buat satu item per materi yang ditugaskan</label>
                <div class="ml-auto flex gap-1">
                    <button type="button" class="icon-btn-sm h-11 w-11" :disabled="index === 0" :aria-label="`Naikkan item ${index + 1}`" title="Naikkan urutan" @click="move(index, -1)"><i class="ph-light ph-arrow-up" aria-hidden="true"></i></button>
                    <button type="button" class="icon-btn-sm h-11 w-11" :disabled="index === rows.length - 1" :aria-label="`Turunkan item ${index + 1}`" title="Turunkan urutan" @click="move(index, 1)"><i class="ph-light ph-arrow-down" aria-hidden="true"></i></button>
                    <button type="button" class="btn-ghost btn-sm min-h-11 text-danger" :aria-label="`Hapus ${row.label || 'item ' + (index + 1)}`" @click="rows.splice(index, 1)"><i class="ph-light ph-trash" aria-hidden="true"></i> Hapus</button>
                </div>
            </div>
        </div>
        <p v-if="!rows.length" class="rounded-lg bg-elevated p-3 text-xs text-muted">Checklist kosong. Berkas tambahan tetap dapat diunggah dari detail event.</p>
        <div class="flex flex-wrap justify-between gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="add"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Item</button>
            <button type="submit" class="btn-primary min-h-11">Simpan Template</button>
        </div>
    </form>
</template>
