<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import JabatanAnggotaFields from './JabatanAnggotaFields.vue';
import SearchSelect from './SearchSelect.vue';
import { formatDate } from '@/utils/format';

const props = defineProps({
    open: { type: Boolean, default: false },
    unit: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['close', 'submit']);

const form = reactive({
    leadership_term_id: '',
    member_id: null,
    position_type_id: '',
    status: 'OK',
});
const isAnggota = ref(false);

const terms = computed(() => props.unit.terms ?? []);
const members = computed(() => props.unit.options?.members ?? []);
const positions = computed(() => props.unit.options?.positions ?? []);
const selectedTerm = computed(() => terms.value.find((term) => term.id === form.leadership_term_id) ?? null);
const memberOptions = computed(() => members.value.map((member) => ({
    value: member.id,
    label: member.name,
    description: member.description ?? '',
})));
const canSubmit = computed(() => Boolean(
    form.leadership_term_id && form.member_id && form.position_type_id,
));

watch(() => props.open, (open) => {
    if (!open) return;

    Object.assign(form, {
        leadership_term_id: '',
        member_id: null,
        position_type_id: '',
        status: 'OK',
    });
    isAnggota.value = false;
});

function submit() {
    if (!canSubmit.value) return;

    emit('submit', { ...form });
}
</script>

<template>
    <BaseModal :open="open" title="Attach Anggota" subtitle="Tautkan anggota ke jabatan pada periode pimpinan ini." size="lg" @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="errors.form || errors.membership || errors.periode" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">
                {{ errors.form ?? errors.membership ?? errors.periode }}
            </p>

            <div>
                <label for="pimpinan-keanggotaan-periode" class="label">Periode <span class="text-danger">*</span></label>
                <select
                    id="pimpinan-keanggotaan-periode"
                    v-model="form.leadership_term_id"
                    class="select min-h-11"
                    :aria-invalid="!!errors.leadership_term_id"
                    :aria-describedby="errors.leadership_term_id ? 'pimpinan-keanggotaan-periode-error' : undefined"
                    required
                >
                    <option value="" disabled>Pilih periode</option>
                    <option v-for="term in terms" :key="term.id" :value="term.id">
                        {{ formatDate(term.start) }} – {{ formatDate(term.end) }}{{ term.active ? ' (Aktif)' : '' }}
                    </option>
                </select>
                <p v-if="errors.leadership_term_id" id="pimpinan-keanggotaan-periode-error" class="mt-1 text-xs text-danger" role="alert">{{ errors.leadership_term_id }}</p>
                <p v-if="!terms.length" class="mt-1 text-xs text-muted">Belum ada periode. Tambahkan periode terlebih dahulu.</p>
            </div>

            <SearchSelect
                id="pimpinan-keanggotaan-anggota"
                v-model="form.member_id"
                label="Anggota"
                :options="memberOptions"
                :error="errors.member_id ?? ''"
                :placeholder="members.length ? 'Pilih anggota' : 'Belum ada anggota'"
                search-placeholder="Cari nama atau NIA…"
                required
            />

            <JabatanAnggotaFields
                v-model="form.position_type_id"
                v-model:anggota="isAnggota"
                :term="selectedTerm"
                :positions="positions"
                :error="errors.position_type_id ?? ''"
                empty-text="Pilih periode terlebih dahulu untuk memilih jabatan."
            />

            <div>
                <label for="pimpinan-keanggotaan-status" class="label">Status</label>
                <select id="pimpinan-keanggotaan-status" v-model="form.status" class="select min-h-11">
                    <option value="OK">Aktif</option>
                    <option value="SUBMITTED">Menunggu</option>
                    <option value="ALUMNI">Alumni</option>
                </select>
                <p v-if="errors.status" class="mt-1 text-xs text-danger" role="alert">{{ errors.status }}</p>
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-add min-h-11" :disabled="!canSubmit">Attach Anggota</button>
            </div>
        </form>
    </BaseModal>
</template>
