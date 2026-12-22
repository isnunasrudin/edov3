<script setup>
import { computed, reactive, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    open: { type: Boolean, default: false },
    indexCodes: { type: Array, default: () => [] },
    canManageAdmin: { type: Boolean, default: false },
    initialScope: { type: String, default: 'PRIVATE' },
    error: { type: String, default: '' },
});

const emit = defineEmits(['close', 'submit']);

const form = reactive({ name: '', scope: 'PRIVATE', index_code_id: '' });

watch(() => props.open, (open) => {
    if (!open) return;
    form.name = '';
    form.scope = props.canManageAdmin && props.initialScope === 'ADMIN' ? 'ADMIN' : 'PRIVATE';
    form.index_code_id = props.indexCodes[0]?.id ?? '';
});

const groups = computed(() => props.indexCodes.reduce((acc, code) => {
    (acc[code.scope] ??= []).push(code);

    return acc;
}, {}));

function submit() {
    emit('submit', {
        name: pascalCase(form.name),
        scope: form.scope,
        index_code_id: form.index_code_id,
    });
}
</script>

<template>
    <BaseModal :open="open" title="Buat Template Surat" subtitle="Template admin atau template pribadi" @close="$emit('close')">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <div>
                <label for="template-nama" class="label">Nama template <span class="text-danger">*</span></label>
                <input id="template-nama" v-model="form.name" class="input" maxlength="100" required data-autofocus @blur="form.name = pascalCase(form.name)" />
            </div>
            <div v-if="canManageAdmin">
                <label for="template-scope" class="label">Lingkup</label>
                <select id="template-scope" v-model="form.scope" class="select">
                    <option value="ADMIN">Admin (tersedia untuk semua pengguna)</option>
                    <option value="PRIVATE">Pribadi (hanya akun ini)</option>
                </select>
            </div>
            <div>
                <label for="template-kode" class="label">Kode indeks <span class="text-danger">*</span></label>
                <select id="template-kode" v-model="form.index_code_id" class="select" required>
                    <optgroup v-for="(codes, scope) in groups" :key="scope" :label="scope">
                        <option v-for="code in codes" :key="code.id" :value="code.id">{{ code.code }} — {{ code.name }}</option>
                    </optgroup>
                </select>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary">Simpan Template</button>
            </div>
        </form>
    </BaseModal>
</template>
