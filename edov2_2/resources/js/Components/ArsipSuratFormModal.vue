<script setup>
import { computed, reactive, watch } from 'vue';
import BaseModal from './BaseModal.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    jenis: { type: String, default: 'masuk' },
    units: { type: Array, default: () => [] },
    indexCodes: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});

const emit = defineEmits(['close', 'submit']);

const direction = computed(() => props.jenis === 'keluar' ? 'OUTGOING' : 'INCOMING');
const form = reactive({
    organizational_unit_id: '',
    counterpart_name: '',
    subject: '',
    letter_date: new Date().toISOString().slice(0, 10),
    number: '',
    letter_index_code_id: '',
    notes: '',
});

watch(() => props.open, (open) => {
    if (!open) return;
    form.organizational_unit_id = props.units[0]?.id ?? '';
    form.counterpart_name = '';
    form.subject = '';
    form.letter_date = new Date().toISOString().slice(0, 10);
    form.number = '';
    form.letter_index_code_id = '';
    form.notes = '';
});

function submit() {
    emit('submit', {
        direction: direction.value,
        organizational_unit_id: form.organizational_unit_id,
        counterpart_name: form.counterpart_name.trim(),
        subject: form.subject.trim(),
        letter_date: form.letter_date,
        number: form.number.trim() || null,
        letter_index_code_id: form.letter_index_code_id || null,
        notes: form.notes.trim() || null,
    });
}
</script>

<template>
    <BaseModal :open="open" :title="jenis === 'keluar' ? 'Catat Surat Keluar' : 'Catat Surat Masuk'"
        subtitle="Arsip manual dengan nomor dari dokumen" @close="$emit('close')">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <p v-if="!units.length" class="rounded-xl bg-accent-soft p-3 text-xs text-accent">
                Akun ini belum punya pimpinan dengan izin kelola surat.
            </p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="arsip-unit" class="label">Pimpinan <span class="text-danger">*</span></label>
                    <select id="arsip-unit" v-model="form.organizational_unit_id" class="select" required data-autofocus>
                        <option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="arsip-tanggal" class="label">Tanggal surat <span class="text-danger">*</span></label>
                    <input id="arsip-tanggal" v-model="form.letter_date" type="date" class="input" required />
                </div>
            </div>
            <div>
                <label for="arsip-pihak" class="label">{{ jenis === 'keluar' ? 'Penerima' : 'Pengirim' }} <span class="text-danger">*</span></label>
                <input id="arsip-pihak" v-model="form.counterpart_name" class="input" maxlength="255" required placeholder="Nama pimpinan atau instansi" />
            </div>
            <div>
                <label for="arsip-perihal" class="label">Perihal <span class="text-danger">*</span></label>
                <input id="arsip-perihal" v-model="form.subject" class="input" maxlength="255" required />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="arsip-nomor" class="label">Nomor surat</label>
                    <input id="arsip-nomor" v-model="form.number" class="input font-mono" maxlength="160" placeholder="Opsional" />
                </div>
                <div>
                    <label for="arsip-kode" class="label">Kode indeks</label>
                    <select id="arsip-kode" v-model="form.letter_index_code_id" class="select">
                        <option value="">Tanpa kode</option>
                        <option v-for="code in indexCodes" :key="code.id" :value="code.id">{{ code.scope }} · {{ code.code }} — {{ code.name }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="arsip-catatan" class="label">Keterangan</label>
                <textarea id="arsip-catatan" v-model="form.notes" class="input min-h-20" maxlength="1000"></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary" :disabled="!units.length">Simpan Arsip</button>
            </div>
        </form>
    </BaseModal>
</template>
