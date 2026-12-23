<script setup>
import { computed, reactive, ref } from 'vue';
import AlamatPicker from './AlamatPicker.vue';
import BaseModal from './BaseModal.vue';
import { GENDER_OPTIONS } from '@/utils/anggota';
import { normalizeRtRw, pascalCase } from '@/utils/normalize';

const props = defineProps({
    type: { type: String, required: true },
    profile: { type: Object, required: true },
    error: { type: String, default: '' },
    domisiliPopup: { type: Boolean, default: false },
    submitLabel: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel']);

const biodata = reactive({
    name: props.profile.name,
    gender: props.profile.gender,
    national_id: '',
    birth_place: props.profile.birth_place ?? '',
    birth_date: props.profile.birth_date ?? '',
    joined_year: props.profile.joined_year ?? '',
    address_id: props.profile.address_id ?? '',
    neighborhood_unit_code: props.profile.neighborhood_unit_code ?? '',
    community_unit_code: props.profile.community_unit_code ?? '',
    hamlet: props.profile.hamlet ?? '',
    occupation: props.profile.occupation ?? '',
    hobbies: props.profile.hobbies ?? '',
    marital_status: props.profile.marital_status ?? '',
});

const addresses = computed(() => props.profile.options?.addresses ?? []);
const selectedAddress = computed(() => addresses.value.find((address) => address.id === biodata.address_id) ?? null);
const addressNotVillage = computed(() => Boolean(biodata.address_id) && selectedAddress.value?.level !== 'desa');
const addressLabel = computed(() => selectedAddress.value?.label ?? selectedAddress.value?.name
    ?? (biodata.address_id ? props.profile.address_path ?? props.profile.address : null));
const domisiliOpen = ref(false);
const domisiliDraft = ref('');

function bukaDomisili() {
    domisiliDraft.value = biodata.address_id;
    domisiliOpen.value = true;
}

function gunakanDomisili() {
    biodata.address_id = domisiliDraft.value;
    domisiliOpen.value = false;
}
const genderLocked = computed(() => Boolean(props.profile.nia || (props.profile.memberships?.length ?? 0) > 0));
const currentYear = new Date().getFullYear();
const nationalIdPlaceholder = computed(() => (
    props.profile.has_national_id
        ? `Tersimpan ••••••••••••${props.profile.national_id_last4 ?? ''} — isi 16 digit untuk mengubah`
        : '16 digit NIK'
));

const contact = reactive({
    email: props.profile.contacts?.email ?? '',
    whatsapp: props.profile.contacts?.whatsapp ?? '',
});

function kirim() {
    for (const key of ['name', 'birth_place', 'hamlet', 'occupation', 'hobbies']) {
        biodata[key] = pascalCase(biodata[key]);
    }
    for (const key of ['neighborhood_unit_code', 'community_unit_code']) {
        biodata[key] = normalizeRtRw(biodata[key]);
    }
    emit('submit', props.type === 'biodata' ? { ...biodata } : { ...contact });
}

function rapikan(key) {
    if (['name', 'birth_place', 'hamlet', 'occupation', 'hobbies'].includes(key)) {
        biodata[key] = pascalCase(biodata[key]);
    } else if (['neighborhood_unit_code', 'community_unit_code'].includes(key)) {
        biodata[key] = normalizeRtRw(biodata[key]);
    }
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>

        <template v-if="type === 'biodata'">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label for="biodata-nama" class="label">Nama <span class="text-danger">*</span></label><input id="biodata-nama" v-model="biodata.name" class="input min-h-11" maxlength="100" required @blur="rapikan('name')" /></div>
                <div><label for="biodata-gender" class="label">Jenis kelamin <span class="text-danger">*</span></label><select id="biodata-gender" v-model="biodata.gender" class="select min-h-11" :disabled="genderLocked" required><option value="" disabled>Pilih jenis kelamin</option><option v-for="option in GENDER_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option></select><p v-if="genderLocked" class="mt-1 text-[10px] text-muted">Tidak dapat diubah setelah memiliki NIA/keanggotaan.</p></div>
                <div class="sm:col-span-2"><label for="biodata-nik" class="label">NIK</label><input id="biodata-nik" v-model="biodata.national_id" inputmode="numeric" maxlength="16" autocomplete="off" class="input min-h-11 font-mono" :placeholder="nationalIdPlaceholder" /><p class="mt-1 text-[10px] text-muted">Kosongkan jika tidak ingin mengubah NIK. NIK disimpan terenkripsi.</p></div>
                <div><label for="biodata-lahir" class="label">Tempat lahir</label><input id="biodata-lahir" v-model="biodata.birth_place" class="input min-h-11" maxlength="100" @blur="rapikan('birth_place')" /></div>
                <div><label for="biodata-tanggal" class="label">Tanggal lahir</label><input id="biodata-tanggal" v-model="biodata.birth_date" type="date" class="input min-h-11" /></div>
                <div class="sm:col-span-2">
                    <label v-if="domisiliPopup" for="biodata-domisili" class="label">Domisili</label>
                    <span v-else class="label">Domisili</span>
                    <button v-if="domisiliPopup" id="biodata-domisili" type="button"
                        class="input flex min-h-11 items-center justify-between gap-3 text-left"
                        aria-haspopup="dialog" @click="bukaDomisili">
                        <span class="min-w-0 break-words" :class="{ 'text-muted': !addressLabel }">{{ addressLabel || 'Pilih domisili' }}</span>
                        <i class="ph-light ph-map-pin shrink-0 text-base text-muted" aria-hidden="true"></i>
                    </button>
                    <AlamatPicker v-else v-model="biodata.address_id" :addresses="addresses" />
                    <p v-if="addressNotVillage" class="mt-1 text-[10px] text-accent">Domisili saat ini belum berupa desa/kelurahan. Pilih desa untuk memperbarui.</p>
                    <BaseModal v-if="domisiliPopup" :open="domisiliOpen" title="Pilih Domisili" subtitle="Cari atau telusuri hingga desa/kelurahan." @close="domisiliOpen = false">
                        <div class="p-5">
                            <AlamatPicker v-model="domisiliDraft" :addresses="addresses" autofocus />
                        </div>
                        <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
                            <button type="button" class="btn-secondary min-h-11" @click="domisiliOpen = false">Batal</button>
                            <button type="button" class="btn-primary min-h-11" @click="gunakanDomisili">Gunakan Domisili</button>
                        </div>
                    </BaseModal>
                </div>
                <div><label for="biodata-rt" class="label">RT</label><input id="biodata-rt" v-model="biodata.neighborhood_unit_code" class="input min-h-11" inputmode="numeric" maxlength="2" @blur="rapikan('neighborhood_unit_code')" /></div>
                <div><label for="biodata-rw" class="label">RW</label><input id="biodata-rw" v-model="biodata.community_unit_code" class="input min-h-11" inputmode="numeric" maxlength="2" @blur="rapikan('community_unit_code')" /></div>
                <div class="sm:col-span-2"><label for="biodata-dusun" class="label">Dusun</label><input id="biodata-dusun" v-model="biodata.hamlet" class="input min-h-11" maxlength="100" @blur="rapikan('hamlet')" /></div>
                <div><label for="biodata-tahun" class="label">Tahun masuk</label><input id="biodata-tahun" v-model="biodata.joined_year" type="number" min="1954" :max="currentYear" class="input min-h-11" /></div>
                <div><label for="biodata-pekerjaan" class="label">Pekerjaan</label><input id="biodata-pekerjaan" v-model="biodata.occupation" class="input min-h-11" maxlength="100" @blur="rapikan('occupation')" /></div>
                <div><label for="biodata-hobi" class="label">Hobi</label><input id="biodata-hobi" v-model="biodata.hobbies" class="input min-h-11" maxlength="150" @blur="rapikan('hobbies')" /></div>
                <div><label for="biodata-nikah" class="label">Status pernikahan</label><select id="biodata-nikah" v-model="biodata.marital_status" class="select min-h-11"><option value="">—</option><option value="belum_menikah">Belum menikah</option><option value="menikah">Menikah</option></select></div>
            </div>
        </template>

        <template v-else>
            <div><label for="kontak-email" class="label">Email</label><input id="kontak-email" v-model="contact.email" type="email" class="input min-h-11" /></div>
            <div><label for="kontak-wa" class="label">WhatsApp</label><input id="kontak-wa" v-model="contact.whatsapp" type="tel" class="input min-h-11" /></div>
        </template>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">{{ submitLabel || (type === 'biodata' ? 'Simpan Biodata' : 'Simpan Kontak') }}</button>
        </div>
    </form>
</template>
