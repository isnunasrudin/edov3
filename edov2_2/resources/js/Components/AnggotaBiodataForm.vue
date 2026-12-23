<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import ImageCropDialog from './ImageCropDialog.vue';
import OrgBadge from './OrgBadge.vue';
import SearchSelect from './SearchSelect.vue';
import { ADDRESS_LEVELS } from '@/data/reference';
import { alamatChildren, alamatRantai, alasanGenderTerkunci, simpanBiodataAnggota } from '@/stores/dashboard';
import { banomFromGender, biodataAnggota, GENDER_OPTIONS, PERNIKAHAN_OPTIONS } from '@/utils/anggota';
import { initials, todayISO } from '@/utils/format';
import { normalizeRtRw, pascalCase } from '@/utils/normalize';
import { IMAGE_TYPES, imageMime } from '@/utils/imageCrop';
import { showToast } from '@/composables/useToast';

const props = defineProps({
    item: { type: Object, default: null },
});

const emit = defineEmits(['saved', 'cancel']);
const form = reactive(biodataAnggota());
const errors = ref({});
const snapshot = ref('');
const nikVisible = ref(false);
const fileInput = ref(null);
const photoEditor = ref(null);
const errorSummary = ref(null);

const editing = computed(() => !!props.item);
const dirty = computed(() => JSON.stringify(form) !== snapshot.value);
const hasErrors = computed(() => Object.keys(errors.value).length > 0);
const genderLock = computed(() => alasanGenderTerkunci(props.item?.id));
const banom = computed(() => banomFromGender(form.gender));
const fieldId = (name) => `${editing.value ? 'biodata' : 'anggota'}-${name}`;
const currentYear = Number(todayISO().slice(0, 4));

const addressPath = computed(() => alamatRantai(form.addressId));
const addressSteps = computed(() => ADDRESS_LEVELS.map((level, index) => {
    const parent = index ? addressPath.value[index - 1] : null;
    const disabled = index > 0 && !parent;
    return {
        id: fieldId(`alamat-${level.value}`),
        label: level.label,
        disabled,
        value: addressPath.value[index]?.id ?? null,
        options: disabled ? [] : alamatChildren(parent?.id ?? null)
            .filter((node) => node.tingkat === level.value)
            .map((node) => ({ value: node.id, label: node.nama })),
    };
}));
const addressErrorId = computed(() => addressSteps.value[Math.min(addressPath.value.length, ADDRESS_LEVELS.length - 1)].id);
const legacyAddress = computed(() =>
    props.item?.addressId === form.addressId && addressPath.value.at(-1)?.tingkat === 'kecamatan',
);

function populate(item) {
    Object.assign(form, biodataAnggota(item ?? {}));
    snapshot.value = JSON.stringify(form);
    errors.value = {};
    nikVisible.value = false;
    if (fileInput.value) fileInput.value.value = '';
}

watch(() => props.item?.id, () => populate(props.item), { immediate: true });

function selectAddress(id) {
    form.addressId = id;
    delete errors.value.addressId;
}

function rapikan(key) {
    if (['nama', 'tempatLahir', 'pekerjaan', 'hobi', 'dusun'].includes(key)) {
        form[key] = pascalCase(form[key]);
    } else if (['rt', 'rw'].includes(key)) {
        form[key] = normalizeRtRw(form[key]);
    }
}

async function submit() {
    const result = simpanBiodataAnggota(form, props.item?.id ?? null);
    errors.value = result.errors ?? {};

    if (!result.anggota) {
        await nextTick();
        const first = Object.keys(errors.value)[0];
        const targetId = first === 'addressId' ? addressErrorId.value : fieldId(first === 'gender' ? 'gender-L' : first);
        const target = document.getElementById(targetId);
        if (target && !target.matches(':disabled')) target.focus();
        else errorSummary.value?.focus();
        return;
    }

    if (editing.value) populate(result.anggota);
    showToast(editing.value
        ? `Biodata “${result.anggota.nama}” berhasil disimpan.`
        : `Anggota “${result.anggota.nama}” berhasil ditambahkan.`);
    emit('saved', result.anggota);
}

function cancel() {
    if (!editing.value) {
        emit('cancel');
        return;
    }
    populate(props.item);
    showToast('Perubahan biodata dibatalkan.', 'info');
}

async function editPhoto(source) {
    const result = await photoEditor.value?.edit(source);
    if (result) form.picture = result;
}

function onPhoto(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) editPhoto(file);
}

function removePhoto() {
    form.picture = '';
    if (fileInput.value) fileInput.value.value = '';
}
</script>

<template>
    <form class="space-y-6" novalidate @submit.prevent="submit">
        <div
            v-if="hasErrors"
            ref="errorSummary"
            role="alert"
            tabindex="-1"
            class="flex items-start gap-2 rounded-xl border border-danger/30 bg-danger-soft px-4 py-3 text-xs font-medium text-danger"
        >
            <i class="ph-light ph-warning-circle mt-0.5 text-base" aria-hidden="true"></i>
            {{ errors.form || 'Periksa field yang ditandai. Biodata belum disimpan.' }}
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="space-y-4">
                <div class="flex items-center gap-2.5 border-b border-line pb-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-soft text-brand">
                        <i class="ph-light ph-user text-lg" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold">Identitas</h3>
                        <p class="text-[11px] text-muted">Data pribadi anggota, terpisah dari keanggotaan pimpinan.</p>
                    </div>
                </div>

                <div>
                    <label :for="fieldId('nama')" class="label">Nama lengkap <span class="text-danger">*</span></label>
                    <input
                        :id="fieldId('nama')"
                        v-model="form.nama"
                        class="input min-h-11"
                        autocomplete="off"
                        maxlength="60"
                        :data-autofocus="editing ? undefined : ''"
                        :aria-invalid="!!errors.nama"
                        :aria-describedby="errors.nama ? fieldId('nama-error') : undefined"
                        required
                        @blur="rapikan('nama')"
                    />
                    <p v-if="errors.nama" :id="fieldId('nama-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.nama }}</p>
                </div>

                <fieldset :disabled="!!genderLock" :aria-describedby="fieldId('gender-hint')">
                    <legend class="label">Jenis kelamin <span v-if="!genderLock" class="text-danger">*</span></legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label v-for="option in GENDER_OPTIONS" :key="option.value" class="relative">
                            <input
                                :id="fieldId(`gender-${option.value}`)"
                                v-model="form.gender"
                                :name="fieldId('gender')"
                                :value="option.value"
                                type="radio"
                                class="peer sr-only"
                                :aria-invalid="!!errors.gender"
                                :aria-describedby="errors.gender ? fieldId('gender-error') : undefined"
                                required
                            />
                            <span
                                class="flex min-h-11 items-center justify-center rounded-xl border px-3 text-center text-sm font-semibold transition peer-focus-visible:ring-2 peer-focus-visible:ring-brand"
                                :class="[
                                    form.gender === option.value ? 'border-brand bg-brand-soft text-brand' : 'border-line bg-surface text-muted',
                                    genderLock ? 'cursor-not-allowed' : 'cursor-pointer hover:border-brand/50',
                                ]"
                            >{{ option.label }}</span>
                        </label>
                    </div>
                    <p v-if="errors.gender" :id="fieldId('gender-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.gender }}</p>
                    <p :id="fieldId('gender-hint')" class="mt-2 text-[11px] text-muted">
                        {{ genderLock ? `Tidak dapat diubah dari biodata karena sudah ada ${genderLock}.` : 'Banom mengikuti jenis kelamin; keanggotaan diatur terpisah.' }}
                    </p>
                </fieldset>

                <div class="flex min-h-6 items-center gap-2 text-xs text-muted" aria-live="polite">
                    <span>Banom:</span>
                    <OrgBadge v-if="banom" :org="banom" />
                    <span v-else>Belum ditentukan</span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :for="fieldId('nik')" class="label">NIK</label>
                        <div class="relative">
                            <input
                                :id="fieldId('nik')"
                                v-model="form.nik"
                                :type="nikVisible ? 'text' : 'password'"
                                inputmode="numeric"
                                autocomplete="off"
                                maxlength="16"
                                class="input min-h-11 pr-12 font-mono"
                                :aria-invalid="!!errors.nik"
                                :aria-describedby="errors.nik ? fieldId('nik-error') : undefined"
                            />
                            <button
                                type="button"
                                class="absolute right-0 top-1/2 grid h-11 w-11 -translate-y-1/2 cursor-pointer place-items-center rounded-xl text-muted hover:bg-elevated hover:text-ink"
                                :aria-label="nikVisible ? 'Sembunyikan NIK' : 'Tampilkan NIK'"
                                :aria-pressed="nikVisible"
                                @click="nikVisible = !nikVisible"
                            >
                                <i :class="['ph-light text-base', nikVisible ? 'ph-eye-slash' : 'ph-eye']" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p v-if="errors.nik" :id="fieldId('nik-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.nik }}</p>
                    </div>
                    <div>
                        <label :for="fieldId('joined')" class="label">Tahun masuk IPNU/IPPNU</label>
                        <input
                            :id="fieldId('joined')"
                            v-model="form.joined"
                            type="number"
                            min="1954"
                            :max="currentYear"
                            class="input min-h-11 font-mono"
                            :aria-invalid="!!errors.joined"
                            :aria-describedby="errors.joined ? fieldId('joined-error') : undefined"
                        />
                        <p v-if="errors.joined" :id="fieldId('joined-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.joined }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :for="fieldId('tempat-lahir')" class="label">Tempat lahir</label>
                        <input :id="fieldId('tempat-lahir')" v-model="form.tempatLahir" class="input min-h-11" maxlength="20" @blur="rapikan('tempatLahir')" />
                    </div>
                    <div>
                        <label :for="fieldId('tanggal-lahir')" class="label">Tanggal lahir</label>
                        <input :id="fieldId('tanggal-lahir')" v-model="form.tanggalLahir" type="date" class="input min-h-11" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :for="fieldId('pernikahan')" class="label">Status pernikahan</label>
                        <select :id="fieldId('pernikahan')" v-model="form.pernikahan" class="select min-h-11" :aria-invalid="!!errors.pernikahan" :aria-describedby="errors.pernikahan ? fieldId('pernikahan-error') : undefined">
                            <option value="">Belum diisi</option>
                            <option v-for="option in PERNIKAHAN_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                        <p v-if="errors.pernikahan" :id="fieldId('pernikahan-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.pernikahan }}</p>
                    </div>
                    <div>
                        <label :for="fieldId('pekerjaan')" class="label">Pekerjaan</label>
                        <input :id="fieldId('pekerjaan')" v-model="form.pekerjaan" class="input min-h-11" @blur="rapikan('pekerjaan')" />
                    </div>
                </div>

                <div>
                    <label :for="fieldId('hobi')" class="label">Hobi / keterampilan</label>
                    <input :id="fieldId('hobi')" v-model="form.hobi" class="input min-h-11" @blur="rapikan('hobi')" />
                </div>
            </section>

            <section class="space-y-4 lg:border-l lg:border-line lg:pl-6">
                <div class="flex items-center gap-2.5 border-b border-line pb-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-info-soft text-info">
                        <i class="ph-light ph-map-pin text-lg" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold">Domisili &amp; foto</h3>
                        <p class="text-[11px] text-muted">Mengisi domisili tidak mengubah keanggotaan pimpinan.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <SearchSelect
                        v-for="step in addressSteps"
                        :id="step.id"
                        :key="step.id"
                        :label="step.label"
                        :options="step.options"
                        :model-value="step.value"
                        :disabled="step.disabled"
                        :error="step.id === addressErrorId ? errors.addressId : ''"
                        :placeholder="step.disabled ? 'Pilih wilayah di atas dahulu' : `Pilih ${step.label.toLowerCase()}`"
                        :clearable="false"
                        :required="!legacyAddress"
                        @update:model-value="selectAddress"
                    />
                </div>
                <p v-if="legacyAddress" class="rounded-xl bg-elevated px-3 py-2 text-[11px] leading-relaxed text-muted">
                    Domisili contoh ini baru tercatat sampai kecamatan. Pilih desa/kelurahan jika sudah diketahui.
                </p>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div v-for="key in ['rt', 'rw']" :key="key">
                        <label :for="fieldId(key)" class="label">{{ key.toUpperCase() }}</label>
                        <input
                            :id="fieldId(key)"
                            v-model="form[key]"
                            class="input min-h-11 font-mono"
                            inputmode="numeric"
                            maxlength="2"
                            :aria-invalid="!!errors[key]"
                            :aria-describedby="errors[key] ? fieldId(`${key}-error`) : undefined"
                            @blur="rapikan(key)"
                        />
                        <p v-if="errors[key]" :id="fieldId(`${key}-error`)" class="mt-1 text-[11px] font-medium text-danger">{{ errors[key] }}</p>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label :for="fieldId('dusun')" class="label">Dusun</label>
                        <input :id="fieldId('dusun')" v-model="form.dusun" class="input min-h-11" maxlength="20" @blur="rapikan('dusun')" />
                    </div>
                </div>

                <div class="rounded-xl border border-line bg-elevated/40 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Foto profil</p>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-soft font-mono text-lg font-bold text-brand ring-1 ring-line/60">
                            <img v-if="form.picture" :src="form.picture" :alt="`Foto profil ${form.nama}`" class="h-full w-full object-cover" />
                            <span v-else>{{ initials(form.nama) }}</span>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" class="btn-secondary min-h-11" @click="fileInput?.click()">
                                    <i class="ph-light ph-upload-simple" aria-hidden="true"></i>
                                    {{ form.picture ? 'Ganti foto' : 'Pilih foto' }}
                                </button>
                                <button v-if="imageMime(form.picture)" type="button" class="btn-ghost btn-sm min-h-11" @click="editPhoto(form.picture)">Edit foto</button>
                                <button v-if="form.picture" type="button" class="btn-ghost btn-sm min-h-11" @click="removePhoto">Hapus</button>
                            </div>
                            <p class="mt-1 text-[11px] text-muted">JPG/PNG/WebP · berkas awal maks. 10 MB. Potongan persegi dipakai saat biodata disimpan.</p>
                            <input ref="fileInput" type="file" :accept="IMAGE_TYPES.join(',')" hidden @change="onPhoto" />
                            <ImageCropDialog ref="photoEditor" title="Atur Foto Profil" :aspect-ratio="1" :max-dimension="512" data-url />
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:justify-between">
            <p v-if="editing" class="flex items-center gap-2 text-[11px] text-muted">
                <span :class="['h-1.5 w-1.5 rounded-full', dirty ? 'bg-accent' : 'bg-success']" aria-hidden="true"></span>
                {{ dirty ? 'Ada perubahan yang belum disimpan.' : 'Tidak ada perubahan.' }}
            </p>
            <p v-else class="text-[11px] text-muted">Nomor anggota dan keanggotaan tidak dibuat dari form ini.</p>
            <div class="flex items-center justify-end gap-2">
                <button type="button" class="btn-secondary min-h-11" :disabled="editing && !dirty" @click="cancel">{{ editing ? 'Batalkan' : 'Batal' }}</button>
                <button type="submit" :class="[editing ? 'btn-primary' : 'btn-add', 'min-h-11']" :disabled="editing && !dirty">
                    <i class="ph-light ph-floppy-disk" aria-hidden="true"></i>
                    {{ editing ? 'Simpan Biodata' : 'Simpan Anggota' }}
                </button>
            </div>
        </div>
    </form>
</template>
