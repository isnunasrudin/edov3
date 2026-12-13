<script setup>
import { reactive } from 'vue';

const props = defineProps({
    row: { type: Object, default: null },
    terms: { type: Array, required: true },
    positions: { type: Array, required: true },
    error: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const form = reactive({
    leadership_term_id: props.row?.leadership_term_id ?? (props.terms[0]?.id ?? ''),
    position_type_id: props.row?.position_type_id ?? (props.positions[0]?.id ?? ''),
    status: props.row?.status ?? 'OK',
});

function kirim() {
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div><label for="anggota-periode" class="label">Periode</label><select id="anggota-periode" v-model="form.leadership_term_id" class="select min-h-11"><option v-for="row in terms" :key="row.id" :value="row.id">{{ row.label }}</option></select></div>
        <div><label for="anggota-jabatan" class="label">Jabatan</label><select id="anggota-jabatan" v-model="form.position_type_id" class="select min-h-11"><option v-for="row in positions" :key="row.id" :value="row.id">{{ row.name }} · {{ row.organization_code }}</option></select></div>
        <div><label for="anggota-status" class="label">Status</label><select id="anggota-status" v-model="form.status" class="select min-h-11"><option value="OK">Aktif</option><option value="SUBMITTED">Menunggu</option><option value="ALUMNI">Alumni</option></select></div>
        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">Simpan</button>
        </div>
    </form>
</template>
