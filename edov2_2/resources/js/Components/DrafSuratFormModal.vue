<script setup>
import { computed, reactive, watch } from 'vue';
import BaseModal from './BaseModal.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    units: { type: Array, default: () => [] },
    indexCodes: { type: Array, default: () => [] },
    templates: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});

const emit = defineEmits(['close', 'submit']);

const form = reactive({
    organizational_unit_id: '',
    template_id: '',
    subject: '',
    letter_date: new Date().toISOString().slice(0, 10),
    index_code_id: '',
});

watch(() => props.open, (open) => {
    if (!open) return;
    form.organizational_unit_id = props.units[0]?.id ?? '';
    form.template_id = '';
    form.subject = '';
    form.letter_date = new Date().toISOString().slice(0, 10);
    form.index_code_id = '';
});

function pilihTemplate() {
    const template = props.templates.find((row) => row.id === form.template_id);

    if (template?.index_code?.id) {
        form.index_code_id = template.index_code.id;
    }
}

const kodeUntukUnit = computed(() => {
    const unit = props.units.find((row) => row.id === form.organizational_unit_id);
    const scope = unit?.organization_code;

    return props.indexCodes.filter((code) => !scope || code.scope === scope || code.scope === 'JOINT');
});

function submit() {
    emit('submit', {
        organizational_unit_id: form.organizational_unit_id,
        template_id: form.template_id || null,
        subject: form.subject.trim() || null,
        letter_date: form.letter_date || null,
        index_code_id: form.index_code_id || null,
    });
}
</script>

<template>
    <BaseModal :open="open" title="Tulis Surat Baru" subtitle="Draf disimpan di server dan bisa diterbitkan" @close="$emit('close')">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <p v-if="!units.length" class="rounded-xl bg-accent-soft p-3 text-xs text-accent">
                Akun ini belum punya pimpinan dengan izin kelola surat.
            </p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="draf-unit" class="label">Pimpinan <span class="text-danger">*</span></label>
                    <select id="draf-unit" v-model="form.organizational_unit_id" class="select" required data-autofocus>
                        <option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="draf-tanggal" class="label">Tanggal surat</label>
                    <input id="draf-tanggal" v-model="form.letter_date" type="date" class="input" />
                </div>
            </div>
            <div>
                <label for="draf-template" class="label">Template</label>
                <select id="draf-template" v-model="form.template_id" class="select" @change="pilihTemplate">
                    <option value="">Mulai dari kosong</option>
                    <option v-for="template in templates" :key="template.id" :value="template.id">
                        {{ template.name }} ({{ template.scope === 'ADMIN' ? 'Admin' : 'Saya' }})
                    </option>
                </select>
            </div>
            <div>
                <label for="draf-perihal" class="label">Perihal</label>
                <input id="draf-perihal" v-model="form.subject" class="input" maxlength="255" placeholder="Opsional, bisa diisi di editor" />
            </div>
            <div>
                <label for="draf-kode" class="label">Kode indeks</label>
                <select id="draf-kode" v-model="form.index_code_id" class="select">
                    <option value="">Tanpa kode</option>
                    <option v-for="code in kodeUntukUnit" :key="code.id" :value="code.id">{{ code.scope }} · {{ code.code }} — {{ code.name }}</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary" :disabled="!units.length">Buat Draf &amp; Buka Editor</button>
            </div>
        </form>
    </BaseModal>
</template>
