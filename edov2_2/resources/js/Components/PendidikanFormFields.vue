<script setup>
import { reactive } from 'vue';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    row: { type: Object, default: null },
    error: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const LEVELS = ['SD', 'SLTP', 'SLTA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3', 'Pesantren'];
const form = reactive({
    level: props.row?.level ?? 'S1',
    institution_name: props.row?.institution_name ?? '',
    field_of_study: props.row?.field_of_study ?? '',
    start_year: props.row?.start_year ?? '',
    end_year: props.row?.end_year ?? '',
    status: props.row?.status ?? 'Lulus',
});

function kirim() {
    for (const key of ['institution_name', 'field_of_study', 'status']) {
        if (form[key] !== null && form[key] !== undefined && String(form[key]).trim() !== '') {
            form[key] = pascalCase(form[key]);
        }
    }
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label for="edu-level" class="label">Jenjang</label><select id="edu-level" v-model="form.level" class="select min-h-11"><option v-for="level in LEVELS" :key="level" :value="level">{{ level }}</option></select></div>
            <div><label for="edu-nama" class="label">Institusi <span class="text-danger">*</span></label><input id="edu-nama" v-model="form.institution_name" class="input min-h-11" maxlength="150" required @blur="form.institution_name = pascalCase(form.institution_name)" /></div>
            <div><label for="edu-jurusan" class="label">Jurusan</label><input id="edu-jurusan" v-model="form.field_of_study" class="input min-h-11" @blur="form.field_of_study = pascalCase(form.field_of_study)" /></div>
            <div><label for="edu-status" class="label">Status</label><input id="edu-status" v-model="form.status" class="input min-h-11" @blur="form.status = pascalCase(form.status)" /></div>
            <div><label for="edu-mulai" class="label">Tahun mulai</label><input id="edu-mulai" v-model="form.start_year" type="number" class="input min-h-11" /></div>
            <div><label for="edu-selesai" class="label">Tahun selesai</label><input id="edu-selesai" v-model="form.end_year" type="number" class="input min-h-11" /></div>
        </div>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">Simpan</button>
        </div>
    </form>
</template>
