<script setup>
import { reactive } from 'vue';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    row: { type: Object, default: null },
    error: { type: String, default: '' },
    categories: { type: Array, required: true },
    types: { type: Array, required: true },
    preset: { type: Object, default: null },
});

const emit = defineEmits(['submit', 'cancel']);

const form = reactive({
    organization_code: props.row?.org ?? props.preset?.organization_code ?? 'IPNU',
    code: props.row?.code ?? '',
    name: props.row?.name ?? '',
    category: props.row?.category ?? props.preset?.category ?? 'Pengurus Harian',
    type: props.row?.type ?? 'Pengurus',
    allows_multiple_holders: props.row?.multiple ?? false,
    restricted_to_village_or_institution_units: props.row?.restricted ?? false,
    is_active: props.row?.active ?? true,
    sort_order: props.row?.order ?? 10,
    is_default: props.row?.default ?? false,
});

function kirim() {
    form.name = pascalCase(form.name);
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label for="jabatan-org" class="label">Banom</label><select id="jabatan-org" v-model="form.organization_code" class="select min-h-11"><option value="IPNU">IPNU</option><option value="IPPNU">IPPNU</option></select></div>
            <div><label for="jabatan-code" class="label">Kode <span class="text-danger">*</span></label><input id="jabatan-code" v-model="form.code" class="input min-h-11 font-mono" maxlength="100" required /></div>
            <div><label for="jabatan-name" class="label">Nama <span class="text-danger">*</span></label><input id="jabatan-name" v-model="form.name" class="input min-h-11" maxlength="100" required @blur="form.name = pascalCase(form.name)" /></div>
            <div><label for="jabatan-category" class="label">Kategori</label><select id="jabatan-category" v-model="form.category" class="select min-h-11"><option v-for="item in categories" :key="item" :value="item">{{ item }}</option></select></div>
            <div><label for="jabatan-type" class="label">Tipe</label><select id="jabatan-type" v-model="form.type" class="select min-h-11"><option v-for="item in types" :key="item" :value="item">{{ item }}</option></select></div>
            <div><label for="jabatan-order" class="label">Urutan</label><input id="jabatan-order" v-model="form.sort_order" type="number" min="1" max="999" class="input min-h-11 font-mono" /></div>
        </div>
        <div class="grid gap-2 sm:grid-cols-2">
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.allows_multiple_holders" type="checkbox" class="h-4 w-4 rounded border-line text-brand" /> Boleh beberapa pemegang</label>
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.restricted_to_village_or_institution_units" type="checkbox" class="h-4 w-4 rounded border-line text-brand" /> Hanya PR/PK</label>
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-line text-brand" /> Aktif</label>
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-line text-brand" :disabled="form.type !== 'Anggota'" /> Jabatan bawaan</label>
        </div>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">Simpan</button>
        </div>
    </form>
</template>
