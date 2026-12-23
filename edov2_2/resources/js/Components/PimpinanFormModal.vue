<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SearchSelect from './SearchSelect.vue';
import { BANOM_PIMPINAN, identitasPimpinan } from '@/utils/pimpinan';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    open: { type: Boolean, default: false },
    addresses: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});
const emit = defineEmits(['close', 'submit']);

const defaults = () => ({ addressId: '', isKomisariat: false, komisariatName: '', banoms: [] });
const form = reactive(defaults());
const errors = ref({});

const wilayahOptions = computed(() => props.addresses
    .filter((node) => ['provinsi', 'kabupaten', 'kecamatan', 'desa'].includes(node.level))
    .map((node) => ({
        value: node.id,
        label: node.name,
        description: [node.label && node.label !== node.name ? node.label : null, node.code].filter(Boolean).join(' · '),
    })));

const preview = computed(() => {
    const wilayah = props.addresses.find((node) => node.id === form.addressId);

    if (!wilayah || (form.isKomisariat && !form.komisariatName.trim())) return [];

    const address = form.isKomisariat
        ? { nama: pascalCase(form.komisariatName), tingkat: 'komisariat' }
        : { nama: wilayah.name, tingkat: wilayah.level };

    return form.banoms.map((org) => identitasPimpinan(address, org)?.nama).filter(Boolean);
});

watch(() => props.open, (open) => {
    if (!open) return;
    Object.assign(form, defaults());
    errors.value = {};
});

function submit() {
    const next = {};

    if (!form.addressId) next.addressId = 'Pilih wilayah dari master alamat.';
    if (!form.banoms.length) next.banoms = 'Pilih IPNU, IPPNU, atau keduanya.';
    if (form.isKomisariat && !form.komisariatName.trim()) next.komisariatName = 'Isi nama instansi, maksimal 120 karakter.';

    errors.value = next;
    if (Object.keys(next).length) return;

    emit('submit', {
        address_id: form.addressId,
        is_komisariat: form.isKomisariat,
        komisariat_name: form.isKomisariat ? pascalCase(form.komisariatName) : null,
        organizations: [...form.banoms],
    });
}
</script>

<template>
    <BaseModal :open="open" title="Tambah Pimpinan" subtitle="Tingkat dan nama pimpinan mengikuti wilayah atau instansi serta banom." @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-elevated/40 p-3">
                <input v-model="form.isKomisariat" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line text-brand" />
                <span>
                    <span class="block text-sm font-semibold">Pimpinan Komisariat</span>
                    <span class="block text-[11px] text-muted">Gunakan untuk sekolah atau instansi di wilayah yang dipilih.</span>
                </span>
            </label>

            <SearchSelect
                id="pimpinan-wilayah"
                v-model="form.addressId"
                :label="form.isKomisariat ? 'Wilayah induk instansi' : 'Wilayah pimpinan'"
                :options="wilayahOptions"
                :error="errors.addressId"
                placeholder="Pilih wilayah dari master alamat"
                search-placeholder="Cari nama atau kode wilayah…"
                required
            />

            <div v-if="form.isKomisariat">
                <label for="pimpinan-instansi" class="label">Nama instansi <span class="text-danger">*</span></label>
                <input id="pimpinan-instansi" v-model="form.komisariatName" class="input min-h-11" maxlength="120" :aria-invalid="!!errors.komisariatName" :aria-describedby="errors.komisariatName ? 'pimpinan-instansi-error' : undefined" required @blur="form.komisariatName = pascalCase(form.komisariatName)" />
                <p v-if="errors.komisariatName" id="pimpinan-instansi-error" class="mt-1 text-xs text-danger">{{ errors.komisariatName }}</p>
            </div>

            <fieldset :aria-describedby="errors.banoms ? 'pimpinan-banom-error' : undefined">
                <legend class="label">Banom <span class="text-danger">*</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    <label v-for="org in BANOM_PIMPINAN" :key="org" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line px-3 text-sm font-semibold">
                        <input v-model="form.banoms" :value="org" type="checkbox" class="h-4 w-4 rounded border-line text-brand" />
                        {{ org }}
                    </label>
                </div>
                <p v-if="errors.banoms" id="pimpinan-banom-error" class="mt-1 text-xs text-danger" role="alert">{{ errors.banoms }}</p>
            </fieldset>

            <div v-if="preview.length" class="rounded-xl bg-brand-soft p-3 text-xs" aria-live="polite">
                <p class="mb-1 font-semibold text-brand">Pimpinan yang akan dibuat</p>
                <p v-for="name in preview" :key="name" class="font-medium">{{ name }}</p>
            </div>
            <p class="text-xs text-muted">Masa khidmat/bakti dan informasi sekretariat dikelola setelah pimpinan dibuat.</p>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-add min-h-11">Buat Pimpinan</button>
            </div>
        </form>
    </BaseModal>
</template>
