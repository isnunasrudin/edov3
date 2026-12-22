<script setup>
import { computed, reactive, ref, watch } from 'vue';
import ImageCropDialog from './ImageCropDialog.vue';
import { simpanInformasiPimpinan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { IMAGE_TYPES, imageMime } from '@/utils/imageCrop';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({ item: { type: Object, required: true } });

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
const fields = ['sekretariat', 'picture', ...channels.map(({ key }) => key)];
const form = reactive({});
const errors = ref({});
const snapshot = ref('');
const fileInput = ref(null);
const logoEditor = ref(null);
const dirty = computed(() => JSON.stringify(form) !== snapshot.value);

function populate(item) {
    for (const key of fields) form[key] = item[key] === '—' ? '' : item[key] ?? '';
    snapshot.value = JSON.stringify(form);
    errors.value = {};
    if (fileInput.value) fileInput.value.value = '';
}

watch(() => props.item.id, () => populate(props.item), { immediate: true });

async function editLogo(source) {
    const result = await logoEditor.value?.edit(source);
    if (result) form.picture = result;
}

function onPhoto(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) editLogo(file);
}

function removePhoto() {
    form.picture = '';
    if (fileInput.value) fileInput.value.value = '';
}

function submit() {
    form.sekretariat = pascalCase(form.sekretariat);
    form.facebook = pascalCase(form.facebook);
    const next = {};
    if (form.website.trim() && !/^https?:\/\/\S+$/i.test(form.website.trim())) next.website = 'Gunakan URL lengkap, misalnya https://…';
    if (form.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) next.email = 'Format email tidak valid.';
    errors.value = next;
    if (Object.keys(next).length) return;

    const saved = simpanInformasiPimpinan(props.item.id, form);
    if (!saved) {
        showToast('Pimpinan tidak ditemukan.', 'error');
        return;
    }
    populate(saved);
    showToast(`Informasi ${saved.nama} berhasil disimpan.`);
}
</script>

<template>
    <form class="space-y-5" novalidate @submit.prevent="submit">
        <dl class="grid gap-3 rounded-xl border border-line bg-elevated/40 p-4 text-sm sm:grid-cols-3">
            <div><dt class="text-xs text-muted">Banom &amp; tingkat</dt><dd class="mt-1 font-semibold">{{ item.org }} · {{ item.level }}</dd></div>
            <div><dt class="text-xs text-muted">Wilayah / instansi</dt><dd class="mt-1 font-semibold">{{ item.region }}</dd></div>
            <div><dt class="text-xs text-muted">Wilayah induk</dt><dd class="mt-1 font-semibold">{{ item.parent }}</dd></div>
        </dl>
        <p v-if="!item.addressId" class="text-xs text-muted">Identitas contoh ini belum tertaut ke master wilayah lokal.</p>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="space-y-4">
                <div>
                    <label for="pimpinan-sekretariat" class="label">Alamat sekretariat</label>
                    <textarea id="pimpinan-sekretariat" v-model="form.sekretariat" class="input min-h-24 py-2.5" aria-describedby="pimpinan-sekretariat-hint" @blur="form.sekretariat = pascalCase(form.sekretariat)" />
                    <p id="pimpinan-sekretariat-hint" class="mt-1 text-xs text-muted">Alamat surat-menyurat, bukan wilayah pembentuk pimpinan.</p>
                </div>
                <div class="rounded-xl border border-line bg-elevated/40 p-4">
                    <p class="label">Logo pimpinan</p>
                    <img v-if="form.picture" :src="form.picture" alt="Pratinjau logo pimpinan" class="mb-3 h-16 w-16 rounded-xl bg-white object-contain p-1" />
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="btn-secondary min-h-11" @click="fileInput?.click()">{{ form.picture ? 'Ganti logo' : 'Pilih logo' }}</button>
                        <button v-if="imageMime(form.picture)" type="button" class="btn-ghost btn-sm min-h-11" @click="editLogo(form.picture)">Edit logo</button>
                        <button v-if="form.picture" type="button" class="btn-ghost btn-sm min-h-11" @click="removePhoto">Hapus</button>
                    </div>
                    <input ref="fileInput" type="file" hidden :accept="IMAGE_TYPES.join(',')" @change="onPhoto" />
                    <p class="mt-1 text-xs text-muted">JPG/PNG/WebP · berkas awal maks. 10 MB, hasil maks. 2 MB.</p>
                    <ImageCropDialog ref="logoEditor" title="Atur Logo Pimpinan" data-url />
                </div>
            </section>

            <section class="space-y-3 lg:border-l lg:border-line lg:pl-6">
                <h3 class="text-sm font-bold">Kontak &amp; kanal resmi</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-for="field in channels" :key="field.key">
                        <label :for="`pimpinan-info-${field.key}`" class="label">{{ field.label }}</label>
                        <input :id="`pimpinan-info-${field.key}`" v-model="form[field.key]" :inputmode="field.inputmode" class="input min-h-11" :aria-invalid="!!errors[field.key]" :aria-describedby="errors[field.key] ? `pimpinan-info-${field.key}-error` : undefined" @blur="field.key === 'facebook' && (form.facebook = pascalCase(form.facebook))" />
                        <p v-if="errors[field.key]" :id="`pimpinan-info-${field.key}-error`" class="mt-1 text-xs text-danger">{{ errors[field.key] }}</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" :disabled="!dirty" @click="populate(item)">Batalkan</button>
            <button type="submit" class="btn-primary min-h-11" :disabled="!dirty">Simpan Informasi</button>
        </div>
    </form>
</template>
