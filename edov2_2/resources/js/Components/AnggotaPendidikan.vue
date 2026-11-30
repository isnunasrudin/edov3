<script setup>
import { computed, nextTick, reactive, ref, useId } from 'vue';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import { hapusPendidikan, pendidikanAnggota, simpanPendidikan } from '@/stores/dashboard';
import { labelTingkatPendidikan, TINGKAT_PENDIDIKAN, tingkatKampus } from '@/utils/pendidikan';
import { showToast } from '@/composables/useToast';

const props = defineProps({ anggotaId: { type: String, required: true } });
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const rows = computed(() => pendidikanAnggota(props.anggotaId));
const editing = ref(null);
const deleting = ref(null);
const open = ref(false);
const errors = ref({});
const summary = ref(null);
const form = reactive({});
const legacyLevel = computed(() => {
    const tingkat = editing.value?.tingkat;
    return tingkat && !TINGKAT_PENDIDIKAN.some((option) => option.value === tingkat) ? tingkat : null;
});
const hasMajor = computed(() => tingkatKampus(form.tingkat) || ['SLTA', legacyLevel.value].includes(form.tingkat));

function openForm(row = null) {
    editing.value = row;
    Object.assign(form, {
        tingkat: row?.tingkat ?? '', nama: row?.nama ?? '', jurusan: row?.jurusan ?? '',
        tahunMulai: row?.tahunMulai ?? '', tahunSelesai: row?.tahunSelesai ?? '',
    });
    errors.value = {};
    open.value = true;
}

function focusField(key) {
    document.getElementById(field(key))?.focus();
}

async function save() {
    const result = simpanPendidikan(props.anggotaId, form, editing.value?.id ?? null);
    errors.value = result.errors ?? {};
    if (result.errors) {
        await nextTick();
        summary.value?.focus();
        return;
    }
    open.value = false;
    showToast('Riwayat pendidikan disimpan.');
}

function remove() {
    if (!deleting.value) return;
    const removed = hapusPendidikan(props.anggotaId, deleting.value.id);
    deleting.value = null;
    showToast(removed ? 'Riwayat pendidikan dihapus.' : 'Riwayat pendidikan tidak ditemukan.', removed ? 'success' : 'error');
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Riwayat Pendidikan</h2>
                <p class="mt-1 text-xs text-muted">Sekolah dan perguruan tinggi yang pernah diikuti.</p>
            </div>
            <button type="button" class="btn-primary min-h-11" @click="openForm()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Pendidikan</button>
        </div>
        <div v-if="rows.length" class="space-y-2">
            <article v-for="row in rows" :key="row.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-3 sm:p-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge bg-brand-soft text-brand">{{ labelTingkatPendidikan(row.tingkat) }}</span>
                        <p class="break-words text-sm font-bold">{{ row.nama }}</p>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ row.tahunMulai }}–{{ row.tahunSelesai }}<span v-if="row.jurusan"> · {{ row.jurusan }}</span></p>
                    <p v-if="row.alamatContoh || row.statusContoh" class="mt-1 text-[11px] text-muted">{{ [row.alamatContoh, row.statusContoh].filter(Boolean).join(' · ') }} (data contoh)</p>
                </div>
                <div class="flex gap-1">
                    <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Ubah ${row.nama}`" title="Ubah riwayat" @click="openForm(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                    <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Hapus ${row.nama}`" title="Hapus riwayat" @click="deleting = row"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                </div>
            </article>
        </div>
        <EmptyState v-else icon="ph-student" title="Belum ada riwayat pendidikan" description="Tambahkan riwayat pendidikan anggota ini." />
    </div>

    <BaseModal :open="open" :title="editing ? 'Ubah Pendidikan' : 'Tambah Pendidikan'" size="md" @close="open = false">
        <form class="space-y-4 p-5" novalidate @submit.prevent="save">
            <div v-if="Object.keys(errors).length" ref="summary" tabindex="-1" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">
                <p class="font-semibold">{{ errors.form ?? 'Periksa data pendidikan.' }}</p>
                <ul v-if="!errors.form" class="mt-1 list-inside list-disc">
                    <li v-for="(message, key) in errors" :key="key"><a class="underline" :href="`#${field(key)}`" @click.prevent="focusField(key)">{{ message }}</a></li>
                </ul>
            </div>
            <div>
                <label :for="field('tingkat')" class="label">Tingkat <span class="text-danger">*</span></label>
                <select :id="field('tingkat')" v-model="form.tingkat" class="select min-h-11" required :aria-invalid="!!errors.tingkat" :aria-describedby="errors.tingkat ? field('tingkat-error') : undefined">
                    <option value="" disabled>Pilih tingkat</option>
                    <option v-for="option in TINGKAT_PENDIDIKAN" :key="option.value" :value="option.value">{{ option.label }}</option>
                    <option v-if="legacyLevel" :value="legacyLevel">{{ legacyLevel }} (data lama)</option>
                </select>
                <p v-if="errors.tingkat" :id="field('tingkat-error')" class="mt-1 text-[11px] text-danger">{{ errors.tingkat }}</p>
            </div>
            <div>
                <label :for="field('nama')" class="label">{{ tingkatKampus(form.tingkat) ? 'Nama perguruan tinggi' : 'Nama institusi' }} <span class="text-danger">*</span></label>
                <input :id="field('nama')" v-model="form.nama" class="input min-h-11" required :aria-invalid="!!errors.nama" :aria-describedby="errors.nama ? field('nama-error') : undefined" />
                <p v-if="errors.nama" :id="field('nama-error')" class="mt-1 text-[11px] text-danger">{{ errors.nama }}</p>
            </div>
            <div v-if="hasMajor">
                <label :for="field('jurusan')" class="label">Jurusan <span v-if="tingkatKampus(form.tingkat)" class="text-danger">*</span></label>
                <input :id="field('jurusan')" v-model="form.jurusan" class="input min-h-11" :required="tingkatKampus(form.tingkat)" :aria-invalid="!!errors.jurusan" :aria-describedby="errors.jurusan ? field('jurusan-error') : undefined" />
                <p v-if="errors.jurusan" :id="field('jurusan-error')" class="mt-1 text-[11px] text-danger">{{ errors.jurusan }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div v-for="year in [{ key: 'tahunMulai', label: 'Tahun mulai' }, { key: 'tahunSelesai', label: 'Tahun selesai' }]" :key="year.key">
                    <label :for="field(year.key)" class="label">{{ year.label }} <span class="text-danger">*</span></label>
                    <input :id="field(year.key)" v-model="form[year.key]" inputmode="numeric" maxlength="4" class="input min-h-11 font-mono" required :aria-invalid="!!errors[year.key]" :aria-describedby="errors[year.key] ? field(`${year.key}-error`) : undefined" />
                    <p v-if="errors[year.key]" :id="field(`${year.key}-error`)" class="mt-1 text-[11px] text-danger">{{ errors[year.key] }}</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="open = false">Batal</button>
                <button type="submit" class="btn-primary min-h-11">Simpan Pendidikan</button>
            </div>
        </form>
    </BaseModal>
    <ConfirmModal :open="!!deleting" title="Hapus pendidikan?" :message="`Riwayat di ${deleting?.nama ?? 'institusi ini'} akan dihapus.`" @close="deleting = null" @confirm="remove" />
</template>
