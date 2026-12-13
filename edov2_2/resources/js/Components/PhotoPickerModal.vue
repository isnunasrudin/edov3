<script setup>
import { ref } from 'vue';
import BaseModal from './BaseModal.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import { imageMime } from '@/utils/imageCrop';
import { showToast } from '@/composables/useToast';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Pilih Foto' },
    current: { type: String, default: null },
    aspectRatio: { type: Number, default: 1 },
    maxInputMb: { type: Number, default: 10 },
    maxOutputMb: { type: Number, default: 2 },
    maxDimension: { type: Number, default: 1024 },
    dataUrl: { type: Boolean, default: false },
});

const emit = defineEmits(['update:open', 'selected', 'cancel']);

const input = ref(null);
const cropDialog = ref(null);

function tutup() {
    emit('update:open', false);
    emit('cancel');
}

function pilih() {
    input.value?.click();
}

async function pilihBerkas(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) return;

    if (!imageMime(file)) {
        showToast('Pilih gambar JPG, PNG, atau WebP.', 'error');
        return;
    }

    const result = await cropDialog.value?.edit(file);

    if (!result) return;

    emit('selected', result);
    emit('update:open', false);
}
</script>

<template>
    <BaseModal :open="open" :title="title" size="md" @close="tutup">
        <div class="space-y-4 p-5">
            <div class="flex items-center gap-4 rounded-2xl border border-line/70 bg-elevated/40 p-4">
                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-soft text-brand">
                    <img v-if="current" :src="current" alt="" class="h-full w-full object-cover" />
                    <i v-else class="ph-light ph-user text-2xl" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ current ? 'Foto saat ini' : 'Belum ada foto' }}</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">Pilih gambar, atur rasio, lalu simpan. Hasil otomatis dikonversi ke WebP.</p>
                </div>
            </div>

            <div class="rounded-xl border border-dashed border-line/80 bg-surface p-4 text-center">
                <i class="ph-light ph-image-square text-2xl text-muted" aria-hidden="true"></i>
                <p class="mt-2 text-xs font-semibold">JPG, PNG, atau WebP · maksimal {{ maxInputMb }} MB</p>
                <p class="mt-0.5 text-[11px] text-muted">Rasio {{ aspectRatio === 1 ? '1:1' : `tetap (${aspectRatio})` }} · output WebP</p>
                <button type="button" class="btn-primary mt-3 min-h-10" @click="pilih">
                    <i class="ph-light ph-upload-simple" aria-hidden="true"></i> Pilih dari perangkat
                </button>
                <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilihBerkas" />
            </div>

            <div class="flex justify-end border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="tutup">Batal</button>
            </div>
        </div>
    </BaseModal>

    <ImageCropDialog
        ref="cropDialog"
        title="Atur Foto"
        :aspect-ratio="aspectRatio"
        :max-input-mb="maxInputMb"
        :max-output-mb="maxOutputMb"
        :max-dimension="maxDimension"
        :data-url="dataUrl"
        output-mime="image/webp"
    />
</template>
