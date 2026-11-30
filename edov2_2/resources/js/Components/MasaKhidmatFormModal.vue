<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import { simpanPeriode } from '@/stores/dashboard';
import { pickImageAttachment } from '@/utils/imageCrop';
import { romawiKepengurusan } from '@/utils/pimpinan';

const props = defineProps({
    open: { type: Boolean, default: false },
    item: { type: Object, default: null },
    pimpinanId: { type: String, required: true },
    label: { type: String, default: 'Masa Khidmat' },
});
const emit = defineEmits(['close', 'saved']);
const form = reactive({ mulai: '', selesai: '', urutanKepengurusan: '', suratPengesahan: null });
const urutanRomawi = computed(() => romawiKepengurusan(form.urutanKepengurusan));
const errors = ref({});
const imageEditor = ref(null);

watch(() => props.open, (open) => {
    if (!open) return;
    Object.assign(form, {
        mulai: props.item?.mulai ?? '',
        selesai: props.item?.selesai ?? '',
        urutanKepengurusan: props.item?.urutanKepengurusan ?? '',
        suratPengesahan: props.item?.suratPengesahan ?? null,
    });
    errors.value = {};
});

async function selectFile(event) {
    const file = await pickImageAttachment(event.target, imageEditor.value, ['image/jpeg', 'image/png']);
    if (!file) return;
    form.suratPengesahan = file;
    delete errors.value.suratPengesahan;
}

function submit() {
    const result = simpanPeriode(props.pimpinanId, form, props.item?.id ?? null);
    errors.value = result.errors ?? {};
    if (!result.periode) return;

    emit('saved', result.periode);
    emit('close');
}
</script>

<template>
    <BaseModal :open="open" :title="`${item ? 'Ubah' : 'Tambah'} ${label}`" subtitle="Periode mulai berlaku di sistem setelah diaktifkan lewat aksi terpisah." @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="errors.form" class="rounded-xl bg-danger-soft p-3 text-xs text-danger" role="alert">{{ errors.form }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="masa-mulai" class="label">Terhitung mulai <span class="text-danger">*</span></label>
                    <input id="masa-mulai" v-model="form.mulai" type="date" class="input min-h-11" :aria-invalid="!!errors.mulai" :aria-describedby="errors.mulai ? 'masa-mulai-error' : undefined" required />
                    <p v-if="errors.mulai" id="masa-mulai-error" class="mt-1 text-xs text-danger">{{ errors.mulai }}</p>
                </div>
                <div>
                    <label for="masa-selesai" class="label">Sampai <span class="text-danger">*</span></label>
                    <input id="masa-selesai" v-model="form.selesai" type="date" :min="form.mulai || undefined" class="input min-h-11" :aria-invalid="!!errors.selesai" :aria-describedby="errors.selesai ? 'masa-selesai-error' : undefined" required />
                    <p v-if="errors.selesai" id="masa-selesai-error" class="mt-1 text-xs text-danger">{{ errors.selesai }}</p>
                </div>
            </div>

            <div>
                <label for="masa-urutan" class="label">Urutan kepengurusan</label>
                <input id="masa-urutan" v-model.trim="form.urutanKepengurusan" type="text" inputmode="numeric" maxlength="4" class="input min-h-11 sm:max-w-44" placeholder="Contoh: 20"
                    :aria-invalid="!!errors.urutanKepengurusan" :aria-describedby="errors.urutanKepengurusan ? 'masa-urutan-hint masa-urutan-error' : 'masa-urutan-hint'" @input="delete errors.urutanKepengurusan" />
                <p id="masa-urutan-hint" class="mt-1 text-xs text-muted">
                    {{ urutanRomawi ? `Ditulis ${urutanRomawi} pada nomor surat.` : 'Contoh: kepengurusan ke-20 ditulis XX. Wajib diisi bila format nomor surat memakai {periode}.' }}
                </p>
                <p v-if="errors.urutanKepengurusan" id="masa-urutan-error" class="mt-1 text-xs text-danger" role="alert">{{ errors.urutanKepengurusan }}</p>
            </div>

            <div>
                <label for="masa-surat-pengesahan" class="label">Surat Pengesahan (opsional)</label>
                <input id="masa-surat-pengesahan" type="file" accept=".pdf,.jpg,.jpeg,.png" class="input min-h-11 py-2" aria-describedby="masa-berkas-hint" @change="selectFile" />
                <p id="masa-berkas-hint" class="mt-1 text-xs text-muted">PDF, JPG, atau PNG, maks. 5 MB. Gambar bisa diedit atau dibiarkan asli. Berkas hanya disimpan di sesi ini.</p>
                <ImageCropDialog ref="imageEditor" title="Atur Gambar Surat Pengesahan" :max-input-mb="5" :max-output-mb="5" :max-dimension="2400" allow-original />
                <div v-if="form.suratPengesahan" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-elevated px-3 py-2">
                    <span class="min-w-0 break-all text-xs">{{ form.suratPengesahan.name }}</span>
                    <button type="button" class="btn-ghost btn-sm min-h-11 shrink-0" @click="form.suratPengesahan = null; delete errors.suratPengesahan">Lepas berkas</button>
                </div>
                <p v-if="errors.suratPengesahan" class="mt-1 text-xs text-danger" role="alert">{{ errors.suratPengesahan }}</p>
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary min-h-11">Simpan Periode</button>
            </div>
        </form>
    </BaseModal>
</template>
