<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AppLayout });
const props = defineProps({ checklists: { type: Array, required: true }, saveUrl: { type: String, required: true } });
const selection = ref(0);
const current = computed(() => props.checklists[selection.value]);
const form = useForm({ kind: '', level: '', banom: '', items: [] });
const allowsLink = computed(() => form.kind === 'RATIFICATION' && form.level !== 'pac');
let nextId = 0;

watch(current, (entry) => {
    if (!entry) return;
    form.kind = entry.kind;
    form.level = entry.level;
    form.banom = entry.banom;
    form.items = entry.items.map((item) => ({ ...item, id: ++nextId }));
    form.clearErrors();
}, { immediate: true });

function save() {
    form.transform((data) => ({ ...data, items: data.items.map(({ name, required, source }) => ({ name, required, source })) }))
        .put(props.saveUrl, { preserveScroll: true, onSuccess: () => showToast('Checklist pengajuan disimpan.') });
}
</script>

<template>
    <Head title="Checklist Pengajuan" />
    <PageHeader title="Checklist Pengajuan" icon="ph-list-checks">
        <template #actions><Link href="/sh3d0w/persuratan/pengaturan" class="btn-secondary min-h-10">Kembali</Link></template>
    </PageHeader>
    <form class="card mt-6 max-w-4xl space-y-4 p-4 sm:p-6" @submit.prevent="save">
        <div>
            <label for="application-checklist-scope" class="label">Jenis, Tingkat, dan Banom</label>
            <select id="application-checklist-scope" v-model.number="selection" class="select sm:max-w-md" :disabled="form.processing">
                <option v-for="(row, index) in checklists" :key="index" :value="index">{{ row.kind === 'RECOMMENDATION' ? 'Rekomendasi' : 'Pengesahan' }} · {{ row.level.toUpperCase() }} {{ row.banom }}</option>
            </select>
        </div>
        <p class="text-sm text-muted">Perubahan berlaku untuk pengajuan yang belum pernah dikirim.</p>
        <p v-if="!form.items.length" class="text-sm text-muted">Belum ada syarat lampiran.</p>
        <div v-for="(item, index) in form.items" :key="item.id" class="grid items-end gap-2 border-b border-line py-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_auto_auto]">
            <div><label :for="`checklist-name-${item.id}`" class="label">Nama syarat</label><input :id="`checklist-name-${item.id}`" v-model="item.name" class="input" maxlength="100" required /></div>
            <div><label :for="`checklist-source-${item.id}`" class="label">Sumber</label><select :id="`checklist-source-${item.id}`" v-model="item.source" class="select"><option value="UPLOAD">Unggah berkas</option><option v-if="allowsLink" value="LINK">Rekomendasi PAC di EDO</option><option v-if="allowsLink" value="EITHER">Unggah atau tautkan</option></select></div>
            <label class="flex min-h-10 items-center gap-2 text-sm"><input v-model="item.required" type="checkbox" /> Wajib</label>
            <button type="button" class="icon-btn-sm size-10" :aria-label="`Hapus syarat ${index + 1}`" @click="form.items.splice(index, 1)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
        </div>
        <ul v-if="form.hasErrors" role="alert" class="space-y-1 text-sm text-danger"><li v-for="(error, field) in form.errors" :key="field">{{ error }}</li></ul>
        <div class="flex flex-wrap justify-between gap-2">
            <button type="button" class="btn-add" :disabled="form.items.length >= 30" @click="form.items.push({ id: ++nextId, name: '', source: 'UPLOAD', required: true })">Tambah Syarat</button>
            <button class="btn-primary" type="submit" :disabled="form.processing">Simpan Checklist</button>
        </div>
    </form>
</template>
