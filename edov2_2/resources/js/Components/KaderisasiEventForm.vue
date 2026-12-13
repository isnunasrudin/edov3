<script setup>
import { computed, nextTick, reactive, ref, shallowRef, useId, watch } from 'vue';
import SearchSelect from './SearchSelect.vue';
import DateRangePicker from './DateRangePicker.vue';
import KaderisasiLogo from './KaderisasiLogo.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import { FORMAL_PENGKADERAN } from '@/data/reference';
import { dashboard, kaderisasi, pimpinanById } from '@/stores/dashboard';
import { IMAGE_ACCEPT } from '@/stores/kaderisasi';
import { showToast } from '@/composables/useToast';
import { todayISO } from '@/utils/format';
import { tipeEvent } from '@/utils/kaderisasi';

const props = defineProps({
    item: { type: Object, default: null },
    // Daftar unit dari server; null berarti form memakai store prototipe.
    serverUnits: { type: Array, default: null },
    submitError: { type: String, default: '' },
});
const emit = defineEmits(['saved', 'submit']);
const serverMode = computed(() => Array.isArray(props.serverUnits));
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const errors = ref({});
const errorSummary = ref(null);
const logoInput = ref(null);
const logoEditor = ref(null);

const form = reactive({});
const snapshot = ref('');
const initialLogo = shallowRef(null);
const serialize = () => JSON.stringify({ ...form, logo: undefined });
const dirty = computed(() => serialize() !== snapshot.value || form.logo !== initialLogo.value);

const pimpinanOptions = computed(() => {
    if (serverMode.value) {
        return props.serverUnits
            .filter((row) => !form.organizerIds.includes(row.id))
            .map((row) => ({ value: row.id, label: row.name, description: 'Pimpinan' }));
    }

    return dashboard.pimpinan
        .filter((row) => !form.organizerIds.includes(row.id))
        .map((row) => ({ value: row.id, label: row.nama, description: `${row.level} · ${row.org} · ${row.region}` }));
});

function namaPimpinan(id) {
    return serverMode.value
        ? (props.serverUnits.find((row) => row.id === id)?.name ?? id)
        : (pimpinanById(id)?.nama ?? id);
}

const eventDate = computed({
    get: () => ({ start: form.tanggal, end: form.tanggal, startTime: form.startTime, endTime: '' }),
    set: (value) => {
        form.tanggal = value.start;
        form.startTime = value.startTime;
    },
});
const registrationRange = computed({
    get: () => ({ start: form.registrationFrom, end: form.registrationUntil, startTime: '', endTime: '' }),
    set: (value) => {
        form.registrationFrom = value.start;
        form.registrationUntil = value.end;
    },
});

function populate(item) {
    const type = item ? tipeEvent(item) : 'formal';
    const organizerIds = item
        ? (serverMode.value
            ? (item.organizerIds ?? [])
            : kaderisasi.daftarPenyelenggara(item.id).map((row) => row.id))
        : [];
    Object.assign(form, {
        type,
        jenjang: item && type === 'formal' ? item.nama : 'MAKESTA',
        nama: type === 'nonformal' ? item?.nama ?? '' : '',
        isExternal: Boolean(item?.externalPelaksana),
        externalPelaksana: item?.externalPelaksana ?? '',
        organizerIds,
        tanggal: item?.tanggal ?? todayISO(),
        startTime: item?.startTime ?? '',
        durasi: item?.durasi ?? 2,
        lokasi: item?.lokasi ?? '',
        logo: item?.logo ?? null,
        registrationFrom: item?.registrationFrom ?? '',
        registrationUntil: item?.registrationUntil ?? '',
        kuotaInternal: item?.kuotaInternal ?? '',
        kuotaExternal: item?.kuotaExternal ?? '',
        registrationForced: item?.registrationForced ?? false,
    });
    snapshot.value = serialize();
    initialLogo.value = form.logo;
    errors.value = {};
    if (logoInput.value) logoInput.value.value = '';
}

watch(() => [props.item?.id, props.item?.updated_at], () => populate(props.item), { immediate: true });

function addOrganizer(id) {
    if (id && !form.organizerIds.includes(id)) form.organizerIds.push(id);
}

function removeOrganizer(id) {
    form.organizerIds = form.organizerIds.filter((key) => key !== id);
    nextTick(() => document.getElementById(field('organizerIds'))?.focus());
}

async function editLogo(source) {
    const result = await logoEditor.value?.edit(source);
    if (!result) return;
    delete errors.value.logo;
    form.logo = result;
}

function onLogo(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) editLogo(file);
}

async function submit() {
    const invalidNumber = ['durasi', 'kuotaInternal', 'kuotaExternal']
        .find((key) => document.getElementById(field(key))?.validity.badInput);

    if (serverMode.value) {
        if (invalidNumber) {
            errors.value = { [invalidNumber]: 'Isi bilangan bulat yang valid.' };
            await nextTick();
            document.getElementById(field(invalidNumber))?.focus();
            return;
        }

        errors.value = {};
        emit('submit', {
            type: form.type,
            training_type_code: form.type === 'formal' ? form.jenjang : null,
            name: form.type === 'nonformal' ? form.nama.trim() : null,
            start_date: form.tanggal,
            start_time: form.startTime || null,
            duration_days: Number(form.durasi),
            location: form.lokasi,
            is_external: form.isExternal,
            external_organizer_name: form.isExternal ? form.externalPelaksana.trim() : null,
            organizer_ids: form.isExternal ? [] : [...form.organizerIds],
            registration_start_date: form.registrationFrom || null,
            registration_end_date: form.registrationUntil || null,
            force_registration_open: form.registrationForced,
            internal_capacity: form.kuotaInternal === '' ? null : Number(form.kuotaInternal),
            external_capacity: form.kuotaExternal === '' ? null : Number(form.kuotaExternal),
        });

        return;
    }

    const result = invalidNumber
        ? { errors: { [invalidNumber]: 'Isi bilangan bulat yang valid.' } }
        : kaderisasi.simpanEvent(form, props.item?.id ?? null);
    errors.value = result.errors ?? {};
    if (!result.program) {
        const first = Object.keys(errors.value)[0];
        const key = first === 'nama' && form.type === 'formal' ? 'jenjang' : first;
        await nextTick();
        (document.getElementById(field(key)) ?? errorSummary.value)?.focus();
        return;
    }
    populate(result.program);
    showToast(`Event “${result.program.nama}” berhasil ${props.item ? 'diperbarui' : 'dibuat'}.`, 'success');
    emit('saved', result.program);
}
</script>

<template>
    <form class="space-y-6" novalidate @submit.prevent="submit">
        <div v-if="Object.keys(errors).length" ref="errorSummary" tabindex="-1" role="alert" class="rounded-xl border border-danger/30 bg-danger-soft px-4 py-3 text-xs font-medium text-danger">
            {{ errors.form ?? submitError ?? 'Periksa field yang ditandai. Data event belum tersimpan.' }}
        </div>
        <p v-else-if="submitError" role="alert" class="rounded-xl border border-danger/30 bg-danger-soft px-4 py-3 text-xs font-medium text-danger">{{ submitError }}</p>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="space-y-4">
                <div class="flex items-center gap-2.5 border-b border-line pb-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-soft text-brand">
                        <i class="ph-light ph-calendar-blank text-lg" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Informasi event</h3>
                </div>

                <fieldset>
                    <legend class="label">Tipe <span class="text-danger">*</span></legend>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            v-for="option in [{ value: 'formal', label: 'Formal' }, { value: 'nonformal', label: 'Non-Formal' }]"
                            :key="option.value"
                            type="button"
                            :aria-pressed="form.type === option.value"
                            :class="['min-h-11 cursor-pointer rounded-xl border px-3 text-sm font-semibold transition', form.type === option.value ? 'border-brand bg-brand-soft text-brand' : 'border-line bg-surface text-muted hover:bg-elevated']"
                            @click="form.type = option.value"
                        >{{ option.label }}</button>
                    </div>
                </fieldset>

                <div>
                    <template v-if="form.type === 'formal'">
                        <label :for="field('jenjang')" class="label">Jenjang <span class="text-danger">*</span></label>
                        <select :id="field('jenjang')" v-model="form.jenjang" class="select min-h-11" required :aria-invalid="!!errors.nama" :aria-describedby="errors.nama ? field('nama-error') : undefined">
                            <option v-for="row in FORMAL_PENGKADERAN" :key="row.shortname" :value="row.shortname">{{ row.shortname }} — {{ row.fullname }}</option>
                        </select>
                    </template>
                    <template v-else>
                        <label :for="field('nama')" class="label">Nama kegiatan <span class="text-danger">*</span></label>
                        <input :id="field('nama')" v-model="form.nama" class="input min-h-11" placeholder="Sekolah Kader Digital" required :aria-invalid="!!errors.nama" :aria-describedby="errors.nama ? field('nama-error') : undefined" />
                    </template>
                    <p v-if="errors.nama" :id="field('nama-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.nama }}</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <DateRangePicker
                        :id="field('tanggal')"
                        v-model="eventDate"
                        class="sm:col-span-2"
                        label="Tanggal & waktu mulai"
                        mode="single"
                        with-time
                        required
                        :error="errors.tanggal"
                        placeholder="Pilih tanggal"
                    />
                    <div>
                        <label :for="field('durasi')" class="label">Durasi (hari) <span class="text-danger">*</span></label>
                        <input :id="field('durasi')" v-model.number="form.durasi" type="number" min="1" step="1" class="input min-h-11 font-mono" required :aria-invalid="!!errors.durasi" :aria-describedby="errors.durasi ? field('durasi-error') : undefined" />
                        <p v-if="errors.durasi" :id="field('durasi-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.durasi }}</p>
                    </div>
                </div>

                <div>
                    <label :for="field('lokasi')" class="label">Tempat pelaksanaan</label>
                    <input :id="field('lokasi')" v-model="form.lokasi" class="input min-h-11" placeholder="SMKN 1 Trenggalek" />
                </div>
            </section>

            <section class="space-y-4 lg:border-l lg:border-line lg:pl-6">
                <div class="flex items-center gap-2.5 border-b border-line pb-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-info-soft text-info">
                        <i class="ph-light ph-users-three text-lg" aria-hidden="true"></i>
                    </span>
                    <h3 class="text-sm font-bold">Penyelenggara &amp; identitas</h3>
                </div>

                <div class="rounded-xl border border-line bg-elevated/40 p-3">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input v-model="form.isExternal" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line text-brand focus:ring-brand/30" />
                        <span>
                            <span class="block text-sm font-semibold">Diselenggarakan pihak eksternal</span>
                            <span class="block text-[11px] text-muted">Pilihan ini tidak menentukan klasifikasi peserta.</span>
                        </span>
                    </label>

                    <div v-if="form.isExternal" class="mt-3">
                        <label :for="field('externalPelaksana')" class="label">Nama penyelenggara <span class="text-danger">*</span></label>
                        <input :id="field('externalPelaksana')" v-model="form.externalPelaksana" class="input min-h-11" placeholder="PW IPNU Jawa Timur" required :aria-invalid="!!errors.externalPelaksana" :aria-describedby="errors.externalPelaksana ? field('pelaksana-error') : undefined" />
                        <p v-if="errors.externalPelaksana" :id="field('pelaksana-error')" class="mt-1 text-[11px] font-medium text-danger">{{ errors.externalPelaksana }}</p>
                    </div>
                    <div v-else class="mt-3">
                        <SearchSelect
                            :id="field('organizerIds')"
                            :model-value="null"
                            label="Pimpinan penyelenggara"
                            :options="pimpinanOptions"
                            :error="errors.organizerIds"
                            :clearable="false"
                            hint="Pilih minimal satu pimpinan. Tambahkan lagi untuk kegiatan bersama."
                            placeholder="Tambah pimpinan"
                            search-placeholder="Cari pimpinan…"
                            required
                            @update:model-value="addOrganizer"
                        />
                        <ul v-if="form.organizerIds.length" class="mt-2 space-y-1.5" aria-label="Pimpinan penyelenggara terpilih">
                            <li v-for="id in form.organizerIds" :key="id" class="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-line bg-surface pl-3 text-xs font-semibold">
                                {{ namaPimpinan(id) }}
                                <button type="button" class="icon-btn-sm h-11 w-11 shrink-0 hover:text-danger" :aria-label="`Lepas ${namaPimpinan(id)}`" @click="removeOrganizer(id)">
                                    <i class="ph-light ph-x text-base" aria-hidden="true"></i>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <div v-if="!serverMode" class="rounded-xl border border-line bg-elevated/40 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Logo kegiatan</p>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft text-brand ring-1 ring-line/60">
                            <KaderisasiLogo :logo="form.logo"><i class="ph-light ph-image text-xl" aria-hidden="true"></i></KaderisasiLogo>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <button :id="field('logo')" type="button" class="btn-secondary min-h-11" :aria-describedby="field('logo-hint')" @click="logoInput?.click()">
                                    <i class="ph-light ph-upload-simple" aria-hidden="true"></i>
                                    {{ form.logo ? 'Ganti logo' : 'Pilih logo' }}
                                </button>
                                <button v-if="form.logo" type="button" class="btn-ghost btn-sm min-h-11" @click="editLogo(form.logo)">Edit logo</button>
                                <button v-if="form.logo" type="button" class="btn-ghost btn-sm min-h-11" @click="form.logo = null; delete errors.logo">Hapus logo</button>
                            </div>
                            <p :id="field('logo-hint')" class="mt-1 break-all text-[11px] text-muted">{{ form.logo?.name ?? 'JPG/PNG/WebP · berkas awal maks. 10 MB, hasil maks. 2 MB' }}</p>
                            <p v-if="errors.logo" role="alert" class="mt-1 text-[11px] font-medium text-danger">{{ errors.logo }}</p>
                            <input ref="logoInput" hidden type="file" :accept="IMAGE_ACCEPT.join(',')" @change="onLogo" />
                            <ImageCropDialog ref="logoEditor" title="Atur Logo Kegiatan" />
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <section class="rounded-xl border border-line bg-elevated/30 p-4 sm:p-5">
            <h3 class="text-sm font-bold">Pendaftaran peserta</h3>
            <p class="mt-1 text-[11px] text-muted">Kuota berlaku terpisah menurut klasifikasi. Kosongkan kuota jika tidak dibatasi.</p>

            <div class="mt-4">
                <DateRangePicker
                    :id="field('registration')"
                    v-model="registrationRange"
                    label="Rentang pendaftaran"
                    :error="errors.registration"
                    hint="Pendaftaran tidak dibuka tanpa rentang, kecuali dibuka paksa."
                    placeholder="Pilih rentang pendaftaran"
                />
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div v-for="slot in [{ key: 'kuotaInternal', label: 'Kuota internal', min: 1 }, { key: 'kuotaExternal', label: 'Kuota eksternal', min: 0 }]" :key="slot.key">
                    <label :for="field(slot.key)" class="label">{{ slot.label }}</label>
                    <input :id="field(slot.key)" v-model.number="form[slot.key]" type="number" :min="slot.min" step="1" class="input min-h-11 font-mono" placeholder="Tanpa batas" :aria-invalid="!!errors[slot.key]" :aria-describedby="errors[slot.key] ? field(`${slot.key}-error`) : undefined" />
                    <p v-if="errors[slot.key]" :id="field(`${slot.key}-error`)" class="mt-1 text-[11px] font-medium text-danger">{{ errors[slot.key] }}</p>
                </div>
            </div>

            <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-3">
                <input v-model="form.registrationForced" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line text-brand focus:ring-brand/30" />
                <span>
                    <span class="block text-sm font-semibold">Paksa pendaftaran tetap dibuka</span>
                    <span class="block text-[11px] text-muted">Mengabaikan tanggal pendaftaran, bukan kuota klasifikasi.</span>
                </span>
            </label>
        </section>

        <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p v-if="item" class="flex items-center gap-2 text-[11px] text-muted" role="status">
                <span :class="['h-1.5 w-1.5 rounded-full', dirty ? 'bg-accent' : 'bg-success']"></span>
                {{ dirty ? 'Ada perubahan yang belum disimpan.' : 'Semua perubahan tersimpan.' }}
            </p>
            <div class="ml-auto flex items-center justify-end gap-2">
                <button v-if="item" type="button" class="btn-secondary min-h-11" :disabled="!dirty" @click="populate(item)">Batalkan</button>
                <button type="submit" class="btn-primary min-h-11" :disabled="!!item && !dirty">
                    <i :class="['ph-light', item ? 'ph-floppy-disk' : 'ph-plus']" aria-hidden="true"></i>
                    {{ item ? 'Simpan Kegiatan' : 'Buat Event' }}
                </button>
            </div>
        </div>
    </form>
</template>
