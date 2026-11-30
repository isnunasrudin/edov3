<script setup>
import { ref, useId, watch } from 'vue';
import KaderisasiKomponenEditor from './KaderisasiKomponenEditor.vue';
import { FORMAL_PENGKADERAN } from '@/data/reference';
import { kaderisasi } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';

const { referensi } = kaderisasi;
const prefix = useId();
const type = ref('MAKESTA');
const components = ref([]);
const predicates = ref([]);
const componentError = ref('');
const predicateError = ref('');

watch(type, (value) => {
    components.value = referensi.skemaJenjang(value);
    predicates.value = referensi.predikatJenjang(value);
    componentError.value = predicateError.value = '';
}, { immediate: true });

function saveComponents() {
    const result = referensi.simpanSkemaJenjang(type.value, components.value);
    componentError.value = result.error ?? '';
    if (!result.rows) return;
    components.value = referensi.skemaJenjang(type.value);
    showToast('Skema bawaan disimpan.');
}

function savePredicates() {
    const result = referensi.simpanPredikat(type.value, predicates.value);
    predicateError.value = result.error ?? '';
    if (!result.rows) return;
    predicates.value = referensi.predikatJenjang(type.value);
    showToast('Rentang predikat disimpan.');
}
</script>

<template>
    <div class="space-y-5">
        <div>
            <h2 class="text-sm font-bold">Pengaturan Penilaian</h2>
            <p class="mt-1 text-xs text-muted">Skema bawaan dapat disalin saat mengelola katalog. Predikat disalin ke event; nilai yang sudah tersimpan tidak berubah saat pengaturan global diubah.</p>
        </div>
        <div class="max-w-sm">
            <label :for="`${prefix}-type`" class="label">Jenjang Formal</label>
            <select :id="`${prefix}-type`" v-model="type" class="select min-h-11"><option v-for="item in FORMAL_PENGKADERAN" :key="item.shortname" :value="item.shortname">{{ item.shortname }} — {{ item.fullname }}</option></select>
        </div>
        <form class="space-y-3 rounded-xl border border-line p-4" novalidate @submit.prevent="saveComponents">
            <h3 class="text-sm font-semibold">Skema Komponen Bawaan</h3>
            <p v-if="componentError" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ componentError }}</p>
            <KaderisasiKomponenEditor v-model="components" />
            <div class="flex justify-end"><button type="submit" class="btn-primary min-h-11">Simpan Skema</button></div>
        </form>
        <form class="space-y-3 rounded-xl border border-line p-4" novalidate @submit.prevent="savePredicates">
            <div>
                <h3 class="text-sm font-semibold">Rentang Predikat</h3>
                <p class="mt-1 text-xs text-muted">Cakup nilai 0–100 tanpa celah atau tumpang tindih, dengan ketelitian 0,01. Kosongkan semua baris jika tidak memakai predikat.</p>
            </div>
            <p v-if="predicateError" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ predicateError }}</p>
            <div v-for="(row, index) in predicates" :key="index" class="grid grid-cols-2 items-end gap-2 rounded-xl border border-line bg-elevated/40 p-3 sm:grid-cols-[1.6fr_1fr_1fr_auto]">
                <div class="col-span-2 sm:col-span-1"><label :for="`${prefix}-label-${index}`" class="label">Predikat</label><input :id="`${prefix}-label-${index}`" v-model="row.label" class="input min-h-11" maxlength="100" /></div>
                <div><label :for="`${prefix}-min-${index}`" class="label">Minimum</label><input :id="`${prefix}-min-${index}`" v-model.number="row.min" type="number" min="0" max="100" step="0.01" class="input min-h-11" /></div>
                <div><label :for="`${prefix}-max-${index}`" class="label">Maksimum</label><input :id="`${prefix}-max-${index}`" v-model.number="row.max" type="number" min="0" max="100" step="0.01" class="input min-h-11" /></div>
                <button type="button" class="icon-btn-sm h-11 w-11 text-danger" :aria-label="`Hapus rentang ${index + 1}`" @click="predicates.splice(index, 1)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
            </div>
            <p v-if="!predicates.length" class="rounded-lg bg-elevated p-3 text-xs text-muted">Belum ada rentang predikat.</p>
            <div class="flex flex-wrap justify-between gap-2">
                <button type="button" class="btn-secondary min-h-11" @click="predicates.push({ label: '', min: '', max: '' })"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Rentang</button>
                <button type="submit" class="btn-primary min-h-11">Simpan Predikat</button>
            </div>
        </form>
    </div>
</template>
