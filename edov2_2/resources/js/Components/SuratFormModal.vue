<script setup>
import { computed, nextTick, reactive, ref, useId, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SuratPihakField from './SuratPihakField.vue';
import { dashboard, persuratan } from '@/stores/dashboard';
import { jabatanSaya, pilihanJabatanSaya } from '@/stores/sessionDemo';
import { showToast } from '@/composables/useToast';
import { formatLongDate, todayISO } from '@/utils/format';
import { ARSIP_SURAT, BATAS_PDF_SURAT_MB, STATUS_SURAT, siapkanDokumenSurat, validasiBerkasSurat } from '@/utils/persuratan';

import { templateSurat } from '@/stores/templateSurat';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    pilihanTemplate: { type: Object, default: null },
    tulis: { type: Boolean, default: false },
    open: { type: Boolean, default: false },
    item: { type: Object, default: null },
    jenis: { type: String, required: true },
});
const emit = defineEmits(['close', 'saved', 'write']);
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const jenisArsip = computed(() => ARSIP_SURAT[props.jenis]);
const sisiPimpinan = computed(() => props.jenis === 'keluar' ? 'pengirim' : 'penerima');
const wajibPimpinan = (pihak) => sisiPimpinan.value === pihak && props.item?.[pihak]?.jenis !== 'manual';
const pimpinanDefault = computed(() => {
    if (jabatanSaya.value?.pimpinan) return jabatanSaya.value.pimpinan;
    const tersedia = new Map(pilihanJabatanSaya.value.map(({ pimpinan }) => [pimpinan.id, pimpinan]));
    return tersedia.size === 1 ? tersedia.values().next().value : null;
});
const pimpinanOptions = computed(() => dashboard.pimpinan.map((row) => ({
    value: row.id, label: row.nama, description: `${row.level} · ${row.org} · ${row.region}`,
})));

const form = reactive({});
const errors = ref({});
const errorSummary = ref(null);
const fileInput = ref(null);
const terkunci = computed(() => props.item?.penomoran);
const pimpinanWajibId = ref(null);
const isiNomorLengkap = computed(() => props.tulis || props.jenis === 'keluar' || (!!props.item && !terkunci.value));
const pilihanKodeIndeks = computed(() => templateSurat.klasifikasiTersedia());
const kodeIndeksAktif = computed({
    get() {
        const pilihan = form.kodeIndeks || props.pilihanTemplate?.klasifikasi;
        if (pilihan) return pilihan;
        const { indeks } = persuratan.konteksNomorArsip({
            jenis: props.jenis, pengirim: form.pengirim, penerima: form.penerima,
            pimpinanWajibId: pimpinanWajibId.value,
        });
        return indeks ? `${indeks.kelompok}:${indeks.kode}` : '';
    },
    set(value) {
        form.kodeIndeks = value;
        delete errors.value.kodeIndeks;
    },
});
const pratinjau = computed(() => !props.item && (props.tulis || props.jenis === 'masuk')
    ? persuratan.rencanaArsip({
        ...form, jenis: props.jenis, pimpinanWajibId: pimpinanWajibId.value,
        klasifikasiTemplate: form.kodeIndeks || props.pilihanTemplate?.klasifikasi,
    })
    : null);
const nomorUsulan = computed(() => form.nomor ?? pratinjau.value?.nomor ?? '');
const urutanUsulan = computed(() => pratinjau.value?.urut ?? pratinjau.value?.alokasi?.[0]?.urut ?? '');
const pihakForm = (pihak) => ({
    jenis: pihak?.jenis ?? 'pimpinan',
    nama: pihak?.nama ?? '',
    pimpinanIds: [...(pihak?.pimpinanIds ?? [])],
});

watch(() => props.open, (open) => {
    if (!open) return;
    const item = props.item;
    const pimpinan = pimpinanDefault.value;
    pimpinanWajibId.value = item ? item.pimpinanWajibId ?? null : pimpinan?.id ?? null;
    const pihakSaya = pimpinan ? { jenis: 'pimpinan', pimpinanIds: [pimpinan.id] } : null;
    Object.assign(form, {
        nomor: props.tulis ? null : item?.nomor ?? '', urut: null, kodeIndeks: '',
        perihal: item?.perihal ?? '', status: item?.status ?? 'Menunggu',
        tanggalSurat: item?.tanggalSurat ?? todayISO(), tanggalArsip: item?.tanggalArsip ?? todayISO(),
        pengirim: pihakForm(item ? item.pengirim : props.jenis === 'keluar' ? pihakSaya : null),
        penerima: pihakForm(item ? item.penerima : props.jenis === 'masuk' ? pihakSaya : null),
        kop: item?.kop ?? '', keterangan: item?.keterangan ?? '', berkas: item?.berkas ?? null,
    });
    errors.value = {};
}, { immediate: true });

function pilihBerkas(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    const error = validasiBerkasSurat(file);
    if (error) {
        errors.value.berkas = error;
        return;
    }
    delete errors.value.berkas;
    form.berkas = file;
}

function rapikanForm() {
    form.perihal = pascalCase(form.perihal);
    form.kop = pascalCase(form.kop);
    for (const side of ['pengirim', 'penerima']) {
        if (form[side].jenis === 'manual') form[side].nama = pascalCase(form[side].nama);
    }
}

function siapkanSurat() {
    rapikanForm();
    const perihal = form.perihal;
    const hasil = pratinjau.value;
    const template = props.pilihanTemplate ? templateSurat.bukaDokumen(props.pilihanTemplate.id) : null;
    const masalah = {};
    if (!perihal) masalah.perihal = 'Isi perihal surat.';
    const penerimaTerisi = form.penerima.jenis === 'manual' ? form.penerima.nama.trim() : form.penerima.pimpinanIds.length;
    if (!penerimaTerisi) {
        masalah.penerima = 'Isi penerima surat.';
    }
    if (props.pilihanTemplate && !template) masalah.form = 'Template tidak lagi tersedia. Pilih kembali dari daftar template.';
    const nomor = nomorUsulan.value.trim();
    const urut = hasil?.alokasi?.map((row) => String(row.urut).padStart(row.digit, '0')).join(' / ')
        ?? (hasil?.urut ? String(hasil.urut).padStart(hasil.digit, '0') : '');
    if (!nomor || nomor.length > 160) masalah.nomor = 'Isi nomor surat (maksimal 160 karakter).';
    if (hasil?.error) {
        const kolom = hasil.field === 'nomor' ? 'urut' : hasil.field === 'form' ? 'kodeIndeks' : hasil.field;
        masalah[kolom] ??= hasil.error;
    }
    errors.value = masalah;
    if (!hasil?.nomor || Object.keys(masalah).length) return;

    emit('write', siapkanDokumenSurat(template, {
        perihal, pengirim: persuratan.namaPihak(form.pengirim), penerima: persuratan.namaPihak(form.penerima),
        tanggal: formatLongDate(form.tanggalSurat), nomor, urut, kop: form.kop.trim(),
    }));
}

async function submit() {
    rapikanForm();
    if (props.tulis) {
        siapkanSurat();
        return;
    }
    const result = persuratan.simpanArsip({
        ...form, jenis: props.jenis, pimpinanWajibId: pimpinanWajibId.value,
    }, props.item?.id ?? null);
    errors.value = result.errors ?? {};
    if (!result.surat) {
        await nextTick();
        const first = Object.keys(errors.value)[0];
        (document.getElementById(field(first)) ?? errorSummary.value)?.focus();
        return;
    }
    showToast(props.item ? 'Arsip surat diperbarui.' : 'Surat berhasil dicatat.');
    emit('saved', result.surat);
}
</script>

<template>
    <BaseModal
        :open="open"
        :title="tulis ? 'Buat Surat Baru' : `${item ? 'Ubah' : 'Catat'} ${jenisArsip.label}`"
        :subtitle="tulis ? 'Lengkapi data untuk mengisi dokumen di editor.' : 'Data tersimpan di sesi demo. Mencatat surat tidak mengirimkannya.'"
        size="xl"
        @close="$emit('close')"
    >
        <form class="space-y-5 p-5 sm:p-6" novalidate @submit.prevent="submit">
            <p v-if="Object.keys(errors).length" ref="errorSummary" tabindex="-1" role="alert" class="rounded-xl border border-danger/30 bg-danger-soft p-3 text-xs text-danger">
                {{ errors.form ?? 'Periksa isian yang ditandai.' }}
            </p>

            <p v-if="tulis" class="flex items-center gap-2 rounded-xl bg-elevated px-3 py-2 text-xs text-muted">
                <i class="ph-light ph-file-text text-base text-brand" aria-hidden="true"></i>
                <span>{{ pilihanTemplate ? pilihanTemplate.dokumen.title : 'Tulis dari awal' }}</span>
            </p>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label :for="field('perihal')" class="label">Perihal <span class="text-danger">*</span></label>
                    <input :id="field('perihal')" v-model="form.perihal" class="input" required maxlength="255" data-autofocus
                        :aria-invalid="!!errors.perihal" :aria-describedby="errors.perihal ? field('perihal-error') : undefined" @blur="form.perihal = pascalCase(form.perihal)" />
                    <p v-if="errors.perihal" :id="field('perihal-error')" class="mt-1 text-xs text-danger">{{ errors.perihal }}</p>
                </div>
                <div>
                    <label :for="field('tanggalSurat')" class="label">Tanggal surat <span class="text-danger">*</span></label>
                    <input :id="field('tanggalSurat')" v-model="form.tanggalSurat" type="date" class="input" required :readonly="!!terkunci"
                        :aria-invalid="!!errors.tanggalSurat" :aria-describedby="errors.tanggalSurat ? field('tanggalSurat-error') : undefined" />
                    <p v-if="errors.tanggalSurat" :id="field('tanggalSurat-error')" class="mt-1 text-xs text-danger">{{ errors.tanggalSurat }}</p>
                </div>
                <div v-if="!tulis">
                    <label :for="field('tanggalArsip')" class="label">{{ jenisArsip.labelTanggal }} <span class="text-danger">*</span></label>
                    <input :id="field('tanggalArsip')" v-model="form.tanggalArsip" type="date" class="input" required
                        :aria-invalid="!!errors.tanggalArsip" :aria-describedby="errors.tanggalArsip ? field('tanggalArsip-error') : undefined" />
                    <p v-if="errors.tanggalArsip" :id="field('tanggalArsip-error')" class="mt-1 text-xs text-danger">{{ errors.tanggalArsip }}</p>
                </div>
                <div v-if="!tulis">
                    <label :for="field('status')" class="label">Status arsip <span class="text-danger">*</span></label>
                    <select :id="field('status')" v-model="form.status" class="select" required
                        :aria-invalid="!!errors.status" :aria-describedby="errors.status ? field('status-error') : undefined">
                        <option v-for="status in STATUS_SURAT" :key="status" :value="status">{{ status }}</option>
                    </select>
                    <p v-if="errors.status" :id="field('status-error')" class="mt-1 text-xs text-danger">{{ errors.status }}</p>
                </div>
            </div>

            <p v-if="!item && !pimpinanDefault" class="rounded-xl bg-info-soft px-3 py-2 text-xs text-info">
                Pilih Pimpinan {{ sisiPimpinan }} di bawah, atau atur pilihan default lewat Beranda Pribadi → Pilih Pimpinan.
            </p>
            <div class="grid items-start gap-3 sm:grid-cols-2">
                <SuratPihakField :id="field('pengirim')" v-model="form.pengirim" label="Pengirim" :options="pimpinanOptions" :error="errors.pengirim" :hanya-pimpinan="wajibPimpinan('pengirim')" :terkunci-id="sisiPimpinan === 'pengirim' ? pimpinanWajibId : null" @update:model-value="delete errors.pengirim" />
                <SuratPihakField :id="field('penerima')" v-model="form.penerima" label="Penerima" :options="pimpinanOptions" :error="errors.penerima" :hanya-pimpinan="wajibPimpinan('penerima')" :terkunci-id="sisiPimpinan === 'penerima' ? pimpinanWajibId : null" @update:model-value="delete errors.penerima" />
            </div>

            <div v-if="isiNomorLengkap || !item" class="grid items-start gap-3 sm:grid-cols-2">
                <div v-if="tulis">
                    <label :for="field('kodeIndeks')" class="label">Kode Indeks</label>
                    <select :id="field('kodeIndeks')" v-model="kodeIndeksAktif" class="select"
                        :aria-invalid="!!errors.kodeIndeks" :aria-describedby="field('kodeIndeks-info')">
                        <option value="" disabled>Pilih kode indeks</option>
                        <option v-if="kodeIndeksAktif && !pilihanKodeIndeks.some((opsi) => opsi.value === kodeIndeksAktif)" :value="kodeIndeksAktif" disabled>
                            {{ kodeIndeksAktif.split(':')[1] }} · Tidak tersedia
                        </option>
                        <option v-for="opsi in pilihanKodeIndeks" :key="opsi.value" :value="opsi.value">{{ opsi.label }}</option>
                    </select>
                    <p :id="field('kodeIndeks-info')" class="mt-1 text-xs" :class="errors.kodeIndeks ? 'text-danger' : 'text-muted'">
                        {{ errors.kodeIndeks ?? (pratinjau?.field === 'form' ? pratinjau.error : 'Kode ini dipakai untuk membentuk nomor otomatis.') }}
                    </p>
                </div>
                <div v-if="!item && (tulis || jenis === 'masuk')">
                    <label :for="field('urut')" class="label">Nomor urut surat</label>
                    <input :id="field('urut')" :value="form.urut ?? urutanUsulan" type="number"
                        min="1" max="999999" step="1" class="input font-mono" placeholder="Otomatis"
                        :aria-invalid="!!errors.urut" :aria-describedby="field('urut-info')"
                        @input="form.urut = $event.target.value" @blur="form.urut = form.urut === '' ? null : form.urut" />
                    <p :id="field('urut-info')" class="mt-1 text-xs" :class="errors.urut ? 'text-danger' : 'text-muted'">
                        {{ errors.urut ?? (pratinjau?.field === 'form' ? null : pratinjau?.error) ?? (pratinjau?.alokasi ? 'Isi urutan untuk kedua penerbit. Kosongkan untuk memakai seri masing-masing.' : 'Kosongkan untuk memakai urutan berikutnya.') }}
                    </p>
                </div>
                <div v-if="isiNomorLengkap" :class="{ 'sm:col-span-2': tulis }">
                    <label :for="field('nomor')" class="label">Nomor surat lengkap <span class="text-danger">*</span></label>
                    <input :id="field('nomor')" :value="tulis ? nomorUsulan : form.nomor" class="input font-mono"
                        required maxlength="160" :readonly="!!terkunci"
                        :aria-invalid="!!errors.nomor" :aria-describedby="field('nomor-info')"
                        @input="form.nomor = $event.target.value" />
                    <p :id="field('nomor-info')" class="mt-1 text-xs" :class="errors.nomor ? 'text-danger' : 'text-muted'">
                        {{ errors.nomor ?? (tulis ? 'Nomor usulan mengikuti urutan sampai nomor lengkap diubah.' : 'Masukkan nomor sesuai yang tercantum pada surat.') }}
                    </p>
                    <button v-if="tulis && form.nomor !== null" type="button" class="btn-ghost btn-sm mt-1" @click="form.nomor = null">
                        Pakai nomor otomatis
                    </button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-3">
                    <div>
                        <label :for="field('kop')" class="label">Kop surat / panitia <span class="font-normal text-muted">(opsional)</span></label>
                        <input :id="field('kop')" v-model="form.kop" class="input" maxlength="255" @blur="form.kop = pascalCase(form.kop)" />
                    </div>
                    <div v-if="!tulis">
                        <label :for="field('keterangan')" class="label">Keterangan <span class="font-normal text-muted">(opsional)</span></label>
                        <textarea :id="field('keterangan')" v-model="form.keterangan" rows="3" class="input h-auto py-2" maxlength="2000"></textarea>
                    </div>
                </div>
                <div v-if="!tulis" class="rounded-xl border border-dashed border-line bg-elevated/40 p-3">
                    <p class="label">Berkas surat (PDF) <span v-if="!item || item.berkas" class="text-danger">*</span></p>
                    <input ref="fileInput" type="file" accept="application/pdf,.pdf" hidden @change="pilihBerkas" />
                    <p :id="field('berkas-info')" class="break-words text-xs text-muted">{{ form.berkas?.name ?? 'Belum ada berkas.' }} · Maks. {{ BATAS_PDF_SURAT_MB }} MB</p>
                    <button :id="field('berkas')" type="button" class="btn-secondary btn-sm mt-3 min-h-10"
                        :aria-describedby="errors.berkas ? `${field('berkas-info')} ${field('berkas-error')}` : field('berkas-info')" @click="fileInput?.click()">
                        <i class="ph-light ph-upload-simple text-base" aria-hidden="true"></i>
                        {{ form.berkas ? 'Ganti PDF' : 'Pilih PDF' }}
                    </button>
                    <p v-if="errors.berkas" :id="field('berkas-error')" class="mt-1 text-xs text-danger">{{ errors.berkas }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary group min-h-11">
                    <span>{{ tulis ? 'Lanjut ke Editor' : item ? 'Simpan Perubahan' : 'Simpan Surat' }}</span>
                    <span v-if="tulis" class="btn-trail" aria-hidden="true"><i class="ph-light ph-arrow-up-right text-sm"></i></span>
                </button>
            </div>
        </form>
    </BaseModal>
</template>
