<script setup>
import { computed, nextTick, reactive, ref, useId, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SuratPihakField from './SuratPihakField.vue';
import { dashboard, persuratan, pimpinanById } from '@/stores/dashboard';
import { jabatanSaya, pilihanJabatanSaya } from '@/stores/sessionDemo';
import { showToast } from '@/composables/useToast';
import { todayISO } from '@/utils/format';
import { ARSIP_SURAT, BATAS_PDF_SURAT_MB, STATUS_SURAT, labelKodeSurat, validasiBerkasSurat } from '@/utils/persuratan';
import { KELOMPOK_KODE, LINGKUP_KODE, penerbitNomorSurat } from '@/utils/nomorSurat';
import { BANOM_PIMPINAN } from '@/utils/pimpinan';

const props = defineProps({
    open: { type: Boolean, default: false },
    item: { type: Object, default: null },
    jenis: { type: String, required: true },
});
const emit = defineEmits(['close', 'saved']);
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
const penomoran = persuratan.penomoran;
const terkunci = computed(() => props.item?.penomoran);
const bisaOtomatis = computed(() => !props.item && props.jenis === 'keluar');
const bersama = computed(() => bisaOtomatis.value && form.modeNomor === 'otomatis-bersama');
const otomatis = computed(() => bersama.value || (bisaOtomatis.value && form.modeNomor === 'otomatis'));
const calonPenerbit = computed(() => form.pengirim?.jenis === 'pimpinan'
    ? form.pengirim.pimpinanIds.map(pimpinanById).filter(Boolean)
    : []);
const pilihanPenerbit = (rows, id) => rows.length === 1 ? rows[0].id : rows.find((row) => row.id === id)?.id ?? '';
const penerbitId = computed(() => pilihanPenerbit(calonPenerbit.value, form.penerbitId));
const calonBersama = computed(() => Object.fromEntries(BANOM_PIMPINAN.map((banom) => [
    banom, calonPenerbit.value.filter((row) => row.org === banom),
])));
const pasangan = computed(() => bersama.value ? Object.fromEntries(BANOM_PIMPINAN.map((banom) => [
    banom, pilihanPenerbit(calonBersama.value[banom], form.pasangan?.[banom]),
])) : null);
const banomKode = computed(() => bersama.value ? 'BERSAMA' : otomatis.value ? pimpinanById(penerbitId.value)?.org : form.banomKode);
const namaPenerbitTerkunci = computed(() => penerbitNomorSurat(terkunci.value).map((id) => pimpinanById(id)?.nama).filter(Boolean).join(' · '));
const opsiKode = computed(() => {
    const lama = props.item?.indeks;
    const rows = penomoran.daftarKode().filter((row) => row.aktif && row.banom === banomKode.value && row.id !== lama?.id);
    if (lama && lama.banom === banomKode.value) rows.push(lama);
    return rows;
});
const kodeId = computed(() => opsiKode.value.some((row) => row.id === form.kodeId) ? form.kodeId : '');
const dataNomor = computed(() => ({ penerbitId: penerbitId.value, pasangan: pasangan.value, kodeId: kodeId.value, tanggalSurat: form.tanggalSurat }));
const pratinjau = computed(() => otomatis.value && kodeId.value && (bersama.value ? pasangan.value.IPNU && pasangan.value.IPPNU : penerbitId.value)
    ? penomoran.rencana(dataNomor.value)
    : null);
const pihakForm = (pihak) => ({
    jenis: pihak?.jenis ?? 'pimpinan',
    nama: pihak?.nama ?? '',
    pimpinanIds: [...(pihak?.pimpinanIds ?? [])],
});

watch(() => props.open, (open) => {
    if (!open) return;
    const item = props.item;
    const pimpinan = pimpinanDefault.value;
    const pihakSaya = pimpinan ? { jenis: 'pimpinan', pimpinanIds: [pimpinan.id] } : null;
    Object.assign(form, {
        nomor: item?.nomor ?? '', modeNomor: 'manual', penerbitId: !item && props.jenis === 'keluar' ? pimpinan?.id ?? '' : '', pasangan: { IPNU: '', IPPNU: '' },
        banomKode: item?.indeks?.banom ?? 'IPNU', kodeId: item?.indeks?.id ?? '',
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

async function submit() {
    const result = persuratan.simpanArsip({
        ...form, ...dataNomor.value, jenis: props.jenis,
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
        :title="`${item ? 'Ubah' : 'Catat'} ${jenisArsip.label}`"
        subtitle="Data tersimpan di sesi demo. Mencatat surat tidak mengirimkannya."
        size="xl"
        @close="$emit('close')"
    >
        <form class="space-y-5 p-5 sm:p-6" novalidate @submit.prevent="submit">
            <p v-if="Object.keys(errors).length" ref="errorSummary" tabindex="-1" role="alert" class="rounded-xl border border-danger/30 bg-danger-soft p-3 text-xs text-danger">
                {{ errors.form ?? 'Periksa isian yang ditandai. Arsip belum tersimpan.' }}
            </p>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <label :for="field('perihal')" class="label">Perihal <span class="text-danger">*</span></label>
                    <input :id="field('perihal')" v-model="form.perihal" class="input" required maxlength="255" data-autofocus
                        :aria-invalid="!!errors.perihal" :aria-describedby="errors.perihal ? field('perihal-error') : undefined" />
                    <p v-if="errors.perihal" :id="field('perihal-error')" class="mt-1 text-xs text-danger">{{ errors.perihal }}</p>
                </div>
                <div>
                    <label :for="field('tanggalSurat')" class="label">Tanggal surat <span class="text-danger">*</span></label>
                    <input :id="field('tanggalSurat')" v-model="form.tanggalSurat" type="date" class="input" required :readonly="!!terkunci"
                        :aria-invalid="!!errors.tanggalSurat" :aria-describedby="errors.tanggalSurat ? field('tanggalSurat-error') : undefined" />
                    <p v-if="errors.tanggalSurat" :id="field('tanggalSurat-error')" class="mt-1 text-xs text-danger">{{ errors.tanggalSurat }}</p>
                </div>
                <div>
                    <label :for="field('tanggalArsip')" class="label">{{ jenisArsip.labelTanggal }} <span class="text-danger">*</span></label>
                    <input :id="field('tanggalArsip')" v-model="form.tanggalArsip" type="date" class="input" required
                        :aria-invalid="!!errors.tanggalArsip" :aria-describedby="errors.tanggalArsip ? field('tanggalArsip-error') : undefined" />
                    <p v-if="errors.tanggalArsip" :id="field('tanggalArsip-error')" class="mt-1 text-xs text-danger">{{ errors.tanggalArsip }}</p>
                </div>
                <div>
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
                <SuratPihakField :id="field('pengirim')" v-model="form.pengirim" label="Pengirim" :options="pimpinanOptions" :error="errors.pengirim" :hanya-pimpinan="wajibPimpinan('pengirim')" @update:model-value="delete errors.pengirim" />
                <SuratPihakField :id="field('penerima')" v-model="form.penerima" label="Penerima" :options="pimpinanOptions" :error="errors.penerima" :hanya-pimpinan="wajibPimpinan('penerima')" @update:model-value="delete errors.penerima" />
            </div>

            <fieldset class="min-w-0 space-y-3 rounded-xl border border-line bg-elevated/40 p-3">
                <legend class="px-1 text-xs font-semibold">Nomor &amp; kode indeks</legend>
                <template v-if="terkunci">
                    <p class="break-all font-mono text-sm font-semibold">{{ item.nomor }}</p>
                    <p class="text-xs text-muted">{{ labelKodeSurat(item) }} · {{ namaPenerbitTerkunci }}. Nomor, kode, dan tanggal surat sudah ditetapkan.</p>
                </template>
                <template v-else>
                    <div v-if="bisaOtomatis" class="sm:max-w-md">
                        <label :for="field('modeNomor')" class="label">Cara pencatatan nomor</label>
                        <select :id="field('modeNomor')" v-model="form.modeNomor" class="select">
                            <option value="manual">Masukkan nomor yang sudah ada</option>
                            <option value="otomatis">Nomor otomatis — satu penerbit</option>
                            <option value="otomatis-bersama">Nomor otomatis bersama — IPNU dan IPPNU</option>
                        </select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <template v-if="bersama">
                            <div v-for="banom in BANOM_PIMPINAN" :key="banom">
                                <label :for="field(`penerbit-${banom}`)" class="label">Penerbit {{ banom }} <span class="text-danger">*</span></label>
                                <select :id="field(`penerbit-${banom}`)" :value="pasangan?.[banom]" class="select" required @change="form.pasangan[banom] = $event.target.value">
                                    <option value="" disabled>{{ calonBersama[banom].length ? 'Pilih dari daftar pengirim' : `Tambahkan Pimpinan ${banom} sebagai pengirim` }}</option>
                                    <option v-for="row in calonBersama[banom]" :key="row.id" :value="row.id">{{ row.nama }}</option>
                                </select>
                            </div>
                        </template>
                        <div v-else-if="otomatis">
                            <label :for="field('penerbitId')" class="label">Pimpinan penerbit <span class="text-danger">*</span></label>
                            <select :id="field('penerbitId')" :value="penerbitId" class="select" required :aria-invalid="!!errors.penerbitId"
                                :aria-describedby="errors.penerbitId ? field('penerbit-error') : undefined" @change="form.penerbitId = $event.target.value">
                                <option value="" disabled>{{ calonPenerbit.length ? 'Pilih salah satu pengirim' : 'Tambahkan Pimpinan sebagai pengirim' }}</option>
                                <option v-for="row in calonPenerbit" :key="row.id" :value="row.id">{{ row.nama }}</option>
                            </select>
                            <p v-if="errors.penerbitId" :id="field('penerbit-error')" class="mt-1 text-xs text-danger">{{ errors.penerbitId }}</p>
                        </div>
                        <div v-else>
                            <label :for="field('banomKode')" class="label">Referensi kode</label>
                            <select :id="field('banomKode')" v-model="form.banomKode" class="select">
                                <option v-for="(label, banom) in LINGKUP_KODE" :key="banom" :value="banom">{{ label }}</option>
                            </select>
                        </div>
                        <div :class="{ 'sm:col-span-2': bersama }">
                            <label :for="field('kodeId')" class="label">Kode indeks <span v-if="otomatis" class="text-danger">*</span></label>
                            <select :id="field('kodeId')" :value="kodeId" class="select" :required="otomatis" :aria-invalid="!!errors.kodeId"
                                :aria-describedby="errors.kodeId ? field('kode-error') : undefined" @change="form.kodeId = $event.target.value">
                                <option value="" :disabled="otomatis">{{ otomatis ? 'Pilih kode aktif' : item?.klasifikasi ? `Pertahankan ${labelKodeSurat(item)}` : 'Tanpa kode indeks' }}</option>
                                <optgroup v-for="(label, kelompok) in KELOMPOK_KODE" :key="kelompok" :label="label" :hidden="!opsiKode.some((row) => row.kelompok === kelompok)">
                                    <option v-for="row in opsiKode.filter((row) => row.kelompok === kelompok)" :key="row.id" :value="row.id">{{ row.kode }} — {{ row.nama }}</option>
                                </optgroup>
                            </select>
                            <p v-if="errors.kodeId" :id="field('kode-error')" class="mt-1 text-xs text-danger">{{ errors.kodeId }}</p>
                        </div>
                    </div>
                    <div v-if="otomatis" :id="field('nomor')" tabindex="-1" class="rounded-lg border border-line bg-surface p-3" aria-live="polite">
                        <p class="text-xs font-semibold">Pratinjau nomor otomatis</p>
                        <p v-if="pratinjau?.nomor" class="mt-1 break-all font-mono text-sm text-brand">{{ pratinjau.nomor }}</p>
                        <p v-else class="mt-1 text-xs" :class="pratinjau?.error ? 'text-danger' : 'text-muted'">{{ pratinjau?.error ?? (bersama ? 'Pilih dua penerbit setingkat dan sewilayah, kode, dan tanggal surat.' : 'Pilih penerbit, kode, dan tanggal surat untuk melihat nomor.') }}</p>
                        <div v-if="pratinjau?.alokasi" class="mt-1 flex flex-wrap gap-2 text-[11px] text-muted">
                            <span v-for="row in pratinjau.alokasi" :key="row.penerbitId">{{ pimpinanById(row.penerbitId)?.org }}: <strong class="font-mono">{{ String(row.urut).padStart(row.digit, '0') }}</strong></span>
                        </div>
                        <p class="mt-1 text-[11px] text-muted">{{ bersama ? 'Kedua nomor baru dicatat bersama saat arsip disimpan.' : 'Nomor baru dicatat saat arsip disimpan.' }} Berkas PDF tidak diubah.</p>
                    </div>
                    <div v-else>
                        <label :for="field('nomor')" class="label">Nomor surat <span class="text-danger">*</span></label>
                        <input :id="field('nomor')" v-model="form.nomor" class="input font-mono" maxlength="160" required placeholder="Tulis nomor lengkap sesuai surat"
                            :aria-invalid="!!errors.nomor" :aria-describedby="errors.nomor ? field('nomor-error') : undefined" />
                        <p v-if="errors.nomor" :id="field('nomor-error')" class="mt-1 text-xs text-danger">{{ errors.nomor }}</p>
                    </div>
                </template>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-3">
                    <div>
                        <label :for="field('kop')" class="label">Kop surat / panitia <span class="font-normal text-muted">(opsional)</span></label>
                        <input :id="field('kop')" v-model="form.kop" class="input" maxlength="255" />
                    </div>
                    <div>
                        <label :for="field('keterangan')" class="label">Keterangan <span class="font-normal text-muted">(opsional)</span></label>
                        <textarea :id="field('keterangan')" v-model="form.keterangan" rows="3" class="input h-auto py-2" maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="rounded-xl border border-dashed border-line bg-elevated/40 p-3">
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
                <button type="submit" class="btn-primary">{{ item ? 'Simpan Perubahan' : 'Simpan Surat' }}</button>
            </div>
        </form>
    </BaseModal>
</template>
