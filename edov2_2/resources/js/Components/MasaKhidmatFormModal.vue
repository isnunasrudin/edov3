<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import { romawiKepengurusan } from '@/utils/pimpinan';

const props = defineProps({
    open: { type: Boolean, default: false },
    item: { type: Object, default: null },
    pimpinanId: { type: String, required: true },
    label: { type: String, default: 'Masa Khidmat' },
});
const emit = defineEmits(['close', 'saved', 'delete']);

const form = reactive({
    start_date: '',
    end_date: '',
    term_number: '',
    approval_letter_number: '',
    approval_letter: null,
    remove_approval_letter: false,
});
const errors = ref({});
const fileInput = ref(null);
const saving = ref(false);

const urutanRomawi = computed(() => romawiKepengurusan(form.term_number));
const existingLetterUrl = computed(() => props.item?.approval_letter_url ?? null);
const canSubmit = computed(() => Boolean(form.start_date && form.end_date));

function reset() {
    const item = props.item;
    Object.assign(form, {
        start_date: item?.start ?? '',
        end_date: item?.end ?? '',
        term_number: item?.term_number != null ? String(item.term_number) : '',
        approval_letter_number: item?.approval_letter_number ?? '',
        approval_letter: null,
        remove_approval_letter: false,
    });
    errors.value = {};
    saving.value = false;
    if (fileInput.value) fileInput.value.value = '';
}

watch(() => props.open, (open) => {
    if (open) reset();
});

watch(() => form.start_date, (value) => {
    if (!props.item && value && !form.end_date) {
        const date = new Date(`${value}T00:00:00Z`);
        if (!Number.isNaN(date.getTime())) {
            date.setUTCFullYear(date.getUTCFullYear() + 2);
            form.end_date = date.toISOString().slice(0, 10);
        }
    }
});

function selectFile(event) {
    const file = event.target.files?.[0] ?? null;
    event.target.value = '';
    if (!file) return;

    if (!['application/pdf', 'image/jpeg', 'image/png'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        errors.value = { ...errors.value, approval_letter: 'Gunakan PDF, JPG, atau PNG dengan ukuran maksimal 5 MB.' };
        return;
    }

    form.approval_letter = file;
    form.remove_approval_letter = false;
    delete errors.value.approval_letter;
}

function clearLetter() {
    form.approval_letter = null;
    form.remove_approval_letter = Boolean(existingLetterUrl.value);
    if (fileInput.value) fileInput.value.value = '';
}

function submit() {
    const next = {};

    if (!form.start_date) next.start_date = 'Pilih tanggal mulai.';
    if (!form.end_date) next.end_date = 'Pilih tanggal selesai.';
    else if (form.start_date && form.end_date < form.start_date) next.end_date = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';

    const number = String(form.term_number ?? '').trim();
    if (number !== '' && (!/^\d{1,4}$/.test(number) || Number(number) < 1 || Number(number) > 3999)) {
        next.term_number = 'Isi urutan kepengurusan dengan bilangan bulat 1–3999.';
    }

    errors.value = next;
    if (Object.keys(next).length) return;

    const payload = {
        start_date: form.start_date,
        end_date: form.end_date,
        term_number: number === '' ? null : Number(number),
        approval_letter_number: String(form.approval_letter_number ?? '').trim() || null,
        remove_approval_letter: form.remove_approval_letter,
    };
    if (form.approval_letter) payload.approval_letter = form.approval_letter;

    saving.value = true;
    const options = {
        preserveScroll: true,
        forceFormData: Boolean(form.approval_letter),
        onSuccess: () => emit('saved', props.item ? 'Periode diperbarui.' : 'Periode ditambahkan.'),
        onError: (serverErrors) => {
            errors.value = {
                ...serverErrors,
                form: serverErrors.start_date
                    ?? serverErrors.end_date
                    ?? serverErrors.term_number
                    ?? serverErrors.periode
                    ?? serverErrors.approval_letter
                    ?? 'Periode gagal disimpan.',
            };
        },
        onFinish: () => { saving.value = false; },
    };

    if (props.item) {
        router.patch(`/sh3d0w/pimpinan/${props.pimpinanId}/periode/${props.item.id}`, payload, options);
    } else {
        router.post(`/sh3d0w/pimpinan/${props.pimpinanId}/periode`, payload, options);
    }
}
</script>

<template>
    <BaseModal :open="open" :title="`${item ? 'Ubah' : 'Tambah'} ${label}`" subtitle="Periode mulai berlaku di sistem setelah diaktifkan lewat aksi terpisah." @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="errors.form" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ errors.form }}</p>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="masa-mulai" class="label">Terhitung mulai <span class="text-danger">*</span></label>
                    <input id="masa-mulai" v-model="form.start_date" type="date" class="input min-h-11" :aria-invalid="!!errors.start_date" :aria-describedby="errors.start_date ? 'masa-mulai-error' : undefined" required />
                    <p v-if="errors.start_date" id="masa-mulai-error" class="mt-1 text-xs text-danger">{{ errors.start_date }}</p>
                </div>
                <div>
                    <label for="masa-selesai" class="label">Sampai <span class="text-danger">*</span></label>
                    <input id="masa-selesai" v-model="form.end_date" type="date" :min="form.start_date || undefined" class="input min-h-11" :aria-invalid="!!errors.end_date" :aria-describedby="errors.end_date ? 'masa-selesai-error' : undefined" required />
                    <p v-if="errors.end_date" id="masa-selesai-error" class="mt-1 text-xs text-danger">{{ errors.end_date }}</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="masa-urutan" class="label">Urutan kepengurusan</label>
                    <input id="masa-urutan" v-model.trim="form.term_number" type="text" inputmode="numeric" maxlength="4" class="input min-h-11" placeholder="Contoh: 20" :aria-invalid="!!errors.term_number" :aria-describedby="errors.term_number ? 'masa-urutan-hint masa-urutan-error' : 'masa-urutan-hint'" @input="delete errors.term_number" />
                    <p id="masa-urutan-hint" class="mt-1 text-xs text-muted">
                        {{ urutanRomawi ? `Ditulis ${urutanRomawi} pada nomor surat.` : 'Contoh: kepengurusan ke-20 ditulis XX. Wajib diisi bila format nomor surat memakai {periode}.' }}
                    </p>
                    <p v-if="errors.term_number" id="masa-urutan-error" class="mt-1 text-xs text-danger" role="alert">{{ errors.term_number }}</p>
                </div>
                <div>
                    <label for="masa-nomor-sk" class="label">Nomor SK</label>
                    <input id="masa-nomor-sk" v-model="form.approval_letter_number" type="text" maxlength="255" class="input min-h-11" placeholder="Contoh: SK/07/PC/IPNU/TGL/2025" />
                </div>
            </div>

            <div>
                <label for="masa-surat-pengesahan" class="label">Surat Pengesahan (opsional)</label>
                <input id="masa-surat-pengesahan" ref="fileInput" type="file" accept=".pdf,.jpg,.jpeg,.png" class="input min-h-11 py-2" aria-describedby="masa-berkas-hint" @change="selectFile" />
                <p id="masa-berkas-hint" class="mt-1 text-xs text-muted">PDF, JPG, atau PNG, maks. 5 MB.</p>
                <p v-if="existingLetterUrl && !form.remove_approval_letter && !form.approval_letter" class="mt-2">
                    <a :href="existingLetterUrl" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand hover:underline">
                        Lihat Surat Pengesahan saat ini
                    </a>
                </p>
                <div v-if="form.approval_letter || (existingLetterUrl && !form.remove_approval_letter)" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-elevated px-3 py-2">
                    <span class="min-w-0 break-all text-xs">{{ form.approval_letter?.name ?? 'Surat Pengesahan tersimpan' }}</span>
                    <button type="button" class="btn-ghost btn-sm min-h-11 shrink-0" @click="clearLetter">Lepas berkas</button>
                </div>
                <p v-if="errors.approval_letter" class="mt-1 text-xs text-danger" role="alert">{{ errors.approval_letter }}</p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-4">
                <button v-if="item" type="button" class="btn-ghost btn-sm min-h-11 mr-auto text-danger" :disabled="saving" @click="$emit('delete', item)">
                    Hapus Periode
                </button>
                <button type="button" class="btn-secondary min-h-11" :disabled="saving" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary min-h-11" :disabled="saving || !canSubmit">{{ saving ? 'Menyimpan…' : 'Simpan Periode' }}</button>
            </div>
        </form>
    </BaseModal>
</template>
