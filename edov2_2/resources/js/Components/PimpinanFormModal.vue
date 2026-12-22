<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SearchSelect from './SearchSelect.vue';
import { alamatById, alamatPath, buatPimpinan, dashboard } from '@/stores/dashboard';
import { BANOM_PIMPINAN, identitasPimpinan } from '@/utils/pimpinan';
import { showToast } from '@/composables/useToast';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({ open: { type: Boolean, default: false } });
const emit = defineEmits(['close', 'saved']);

const defaults = () => ({ addressId: null, isKomisariat: false, komisariatName: '', banoms: [] });
const form = reactive(defaults());
const errors = ref({});
const wilayahOptions = computed(() => dashboard.alamat
    .filter((node) => node.tingkat !== 'komisariat' && identitasPimpinan(node, 'IPNU'))
    .map((node) => ({
        value: node.id,
        label: node.nama,
        description: [alamatPath(node.parentId).join(' › '), node.kode].filter(Boolean).join(' · '),
    })));
const preview = computed(() => {
    const wilayah = alamatById(form.addressId);
    if (!wilayah || (form.isKomisariat && !form.komisariatName.trim())) return [];
    const address = form.isKomisariat ? { nama: pascalCase(form.komisariatName), tingkat: 'komisariat' } : wilayah;
    return form.banoms.map((org) => identitasPimpinan(address, org)?.nama).filter(Boolean);
});

watch(() => props.open, (open) => {
    if (!open) return;
    Object.assign(form, defaults());
    errors.value = {};
});

function submit() {
    if (form.isKomisariat) form.komisariatName = pascalCase(form.komisariatName);
    const result = buatPimpinan(form);
    errors.value = result.errors ?? {};
    if (!result.pimpinans) return;

    showToast(result.pimpinans.length > 1 ? 'Pimpinan IPNU dan IPPNU berhasil dibuat.' : `${result.pimpinans[0].nama} berhasil dibuat.`);
    emit('saved', result.pimpinans);
    emit('close');
}
</script>

<template>
    <BaseModal :open="open" title="Tambah Pimpinan" subtitle="Tingkat dan nama pimpinan mengikuti wilayah atau instansi serta banom." @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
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
                <button type="submit" class="btn-primary min-h-11">Buat Pimpinan</button>
            </div>
        </form>
    </BaseModal>
</template>
