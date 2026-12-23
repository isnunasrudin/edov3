<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import ImageCropDialog from './ImageCropDialog.vue';
import { imageMime } from '@/utils/imageCrop';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({ unit: { type: Object, required: true } });
const emit = defineEmits(['saved', 'cancel']);

const channels = [
    { key: 'website', label: 'Website', inputmode: 'url' },
    { key: 'email', label: 'Email sekretariat', inputmode: 'email' },
    { key: 'telepon', label: 'Telepon sekretariat', inputmode: 'tel' },
    { key: 'instagram', label: 'Instagram' },
    { key: 'facebook', label: 'Facebook' },
    { key: 'x', label: 'X (Twitter)' },
    { key: 'youtube', label: 'YouTube' },
    { key: 'tiktok', label: 'TikTok' },
];
const channelKeys = channels.map(({ key }) => key);
const form = reactive({
    sekretariat: props.unit.secretariat ?? '',
    channels: Object.fromEntries(channelKeys.map((key) => [key, props.unit.channels?.[key] ?? ''])),
    logo: null,
    removeLogo: false,
});
const errors = ref({});
const snapshot = ref(serialize());
const fileInput = ref(null);
const logoEditor = ref(null);
const previewUrl = ref(props.unit.logo_url ?? null);
let objectUrl = null;

function serialize() {
    return JSON.stringify({
        sekretariat: form.sekretariat,
        channels: form.channels,
        removeLogo: form.removeLogo,
        logo: form.logo?.name ?? null,
    });
}

const dirty = computed(() => serialize() !== snapshot.value);

function clearObjectUrl() {
    if (objectUrl !== null) {
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    }
}

function setPreview(url) {
    clearObjectUrl();
    previewUrl.value = url;
}

function chooseLogo(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    if (!imageMime(file)) {
        errors.value = { ...errors.value, logo: 'Pilih gambar JPG, PNG, atau WebP.' };
        return;
    }

    editLogo(file);
}

async function editLogo(file) {
    const result = await logoEditor.value?.edit(file);
    if (!result) return;

    form.logo = result;
    form.removeLogo = false;
    delete errors.value.logo;
    clearObjectUrl();
    objectUrl = URL.createObjectURL(result);
    previewUrl.value = objectUrl;
}

function removePhoto() {
    form.logo = null;
    form.removeLogo = Boolean(props.unit.logo_url);
    setPreview(null);
    if (fileInput.value) fileInput.value.value = '';
}

function submit() {
    form.sekretariat = pascalCase(form.sekretariat);
    if (form.channels.facebook) form.channels.facebook = pascalCase(form.channels.facebook);

    const next = {};
    if (form.channels.website.trim() && !/^https?:\/\/\S+$/i.test(form.channels.website.trim())) next.website = 'Gunakan URL lengkap, misalnya https://…';
    if (form.channels.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.channels.email.trim())) next.email = 'Format email tidak valid.';
    errors.value = next;
    if (Object.keys(next).length) return;

    const officialChannels = Object.fromEntries(channelKeys
        .map((key) => [key, String(form.channels[key] ?? '').trim()])
        .filter(([, value]) => value !== ''));

    const payload = {
        secretariat_address: form.sekretariat.trim() || null,
        official_channels: officialChannels,
        remove_logo: form.removeLogo,
    };

    if (form.logo) payload.logo = form.logo;

    router.patch(`/sh3d0w/pimpinan/${props.unit.id}`, payload, {
        preserveScroll: true,
        forceFormData: Boolean(form.logo),
        onSuccess: () => emit('saved'),
        onError: (serverErrors) => {
            errors.value = {
                form: serverErrors.secretariat_address
                    ?? serverErrors.official_channels
                    ?? serverErrors.logo
                    ?? serverErrors.pimpinan
                    ?? 'Informasi pimpinan gagal disimpan.',
            };
        },
    });
}

onBeforeUnmount(clearObjectUrl);
</script>

<template>
    <form class="space-y-5" novalidate @submit.prevent="submit">
        <p v-if="errors.form" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ errors.form }}</p>

        <dl class="grid gap-3 rounded-xl border border-line bg-elevated/40 p-4 text-sm sm:grid-cols-3">
            <div><dt class="text-xs text-muted">Banom &amp; tingkat</dt><dd class="mt-1 font-semibold">{{ unit.org }} · {{ unit.level }}</dd></div>
            <div><dt class="text-xs text-muted">Wilayah / instansi</dt><dd class="mt-1 font-semibold">{{ unit.region ?? '—' }}</dd></div>
            <div><dt class="text-xs text-muted">Wilayah induk</dt><dd class="mt-1 font-semibold">{{ unit.parent ?? '—' }}</dd></div>
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="space-y-4">
                <div>
                    <label for="pimpinan-sekretariat" class="label">Alamat sekretariat</label>
                    <textarea id="pimpinan-sekretariat" v-model="form.sekretariat" class="input min-h-24 py-2.5" aria-describedby="pimpinan-sekretariat-hint" @blur="form.sekretariat = pascalCase(form.sekretariat)" />
                    <p id="pimpinan-sekretariat-hint" class="mt-1 text-xs text-muted">Alamat surat-menyurat, bukan wilayah pembentuk pimpinan.</p>
                </div>
                <div class="rounded-xl border border-line bg-elevated/40 p-4">
                    <p class="label">Logo pimpinan</p>
                    <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau logo pimpinan" class="mb-3 h-16 w-16 rounded-xl bg-white object-contain p-1" />
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="btn-secondary min-h-11" @click="fileInput?.click()">{{ previewUrl ? 'Ganti logo' : 'Pilih logo' }}</button>
                        <button v-if="previewUrl" type="button" class="btn-ghost btn-sm min-h-11" @click="removePhoto">Hapus</button>
                    </div>
                    <input ref="fileInput" type="file" hidden accept="image/jpeg,image/png,image/webp" @change="chooseLogo" />
                    <p class="mt-1 text-xs text-muted">JPG/PNG/WebP · maksimal 5 MB.</p>
                    <p v-if="errors.logo" class="mt-1 text-xs text-danger" role="alert">{{ errors.logo }}</p>
                    <ImageCropDialog ref="logoEditor" title="Atur Logo Pimpinan" :aspect-ratio="1" :max-input-mb="5" :max-output-mb="2" :max-dimension="512" output-mime="image/webp" />
                </div>
            </section>

            <section class="space-y-3 lg:border-l lg:border-line lg:pl-6">
                <h3 class="text-sm font-bold">Kontak &amp; kanal resmi</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="field in channels" :key="field.key">
                        <label :for="`pimpinan-info-${field.key}`" class="label">{{ field.label }}</label>
                        <input :id="`pimpinan-info-${field.key}`" v-model="form.channels[field.key]" :inputmode="field.inputmode" class="input min-h-11" :aria-invalid="!!errors[field.key]" :aria-describedby="errors[field.key] ? `pimpinan-info-${field.key}-error` : undefined" />
                        <p v-if="errors[field.key]" :id="`pimpinan-info-${field.key}-error`" class="mt-1 text-xs text-danger">{{ errors[field.key] }}</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11" :disabled="!dirty">Simpan Informasi</button>
        </div>
    </form>
</template>
