<script setup>
import { computed, nextTick, reactive, ref, useId } from 'vue';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import KaderisasiKomponenEditor from './KaderisasiKomponenEditor.vue';
import { FORMAL_PENGKADERAN } from '@/data/reference';
import { kaderisasi } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';

const { referensi } = kaderisasi;
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const term = ref('');
const open = ref(false);
const editing = ref(null);
const deleting = ref(null);
const error = ref('');
const summary = ref(null);
const copyFrom = ref('');
const form = reactive({});
const rows = computed(() => referensi.daftarKatalog().filter((row) => `${row.kode} ${row.nama}`.toLowerCase().includes(term.value.trim().toLowerCase())));

function openForm(row = null) {
    editing.value = row;
    copyFrom.value = '';
    error.value = '';
    Object.assign(form, {
        kode: row?.kode ?? '', nama: row?.nama ?? '', description: row?.description ?? '',
        nameByGender: { L: row?.nameByGender?.L ?? '', P: row?.nameByGender?.P ?? '' },
        trainingCodes: row ? [...row.trainingCodes] : [],
        active: row?.active ?? true, order: row?.order ?? 0,
        components: row ? row.components.map((part) => ({ ...part })) : referensi.skemaJenjang('MAKESTA'),
    });
    open.value = true;
}

async function save() {
    const result = referensi.simpanKatalog(form, editing.value?.id ?? null);
    error.value = result.error ?? '';
    if (result.error) {
        await nextTick();
        summary.value?.focus();
        return;
    }
    open.value = false;
    showToast('Materi katalog disimpan.');
}

function remove() {
    const row = deleting.value;
    if (!row) return;
    const removed = referensi.hapusKatalog(row.id);
    deleting.value = null;
    showToast(removed ? 'Materi katalog dihapus.' : 'Materi yang sudah ditugaskan hanya dapat dinonaktifkan.', removed ? 'success' : 'error');
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Katalog Materi</h2>
                <p class="mt-1 text-xs text-muted">Perubahan katalog tidak mengubah salinan materi yang sudah ditugaskan pada event.</p>
            </div>
            <button type="button" class="btn-primary min-h-11" @click="openForm()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Materi</button>
        </div>
        <input v-model="term" type="search" aria-label="Cari materi" placeholder="Cari nama atau kode…" class="input min-h-11 max-w-sm" />
        <div v-if="rows.length" class="overflow-x-auto">
            <table class="tbl min-w-[650px]">
                <caption class="sr-only">Daftar materi katalog</caption>
                <thead class="bg-elevated/70"><tr><th scope="col" class="th">Materi</th><th scope="col" class="th">Jenjang</th><th scope="col" class="th">Penugasan</th><th scope="col" class="th text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in rows" :key="row.id">
                        <td class="td"><p class="text-sm font-semibold">{{ row.nama }}</p><p class="text-[11px] text-muted">{{ row.kode }} · {{ row.active ? 'Aktif' : 'Nonaktif' }}</p></td>
                        <td class="td max-w-xs text-xs text-muted">{{ row.trainingCodes.join(', ') }}</td>
                        <td class="td font-mono text-xs">{{ referensi.countAssignments(row.id) }}</td>
                        <td class="td"><div class="flex justify-end gap-1">
                            <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Ubah ${row.nama}`" title="Ubah materi" @click="openForm(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                            <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" :disabled="referensi.countAssignments(row.id) > 0" :aria-label="`Hapus ${row.nama}`" :title="referensi.countAssignments(row.id) ? 'Sudah ditugaskan; nonaktifkan dari form ubah' : 'Hapus materi'" @click="deleting = row"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                        </div></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-book-open" title="Materi tidak ditemukan" description="Ubah pencarian atau tambahkan materi ke katalog." />
    </div>

    <BaseModal :open="open" :title="editing ? 'Ubah Materi Katalog' : 'Tambah Materi Katalog'" size="xl" @close="open = false">
        <form class="space-y-4 p-5 sm:p-6" novalidate @submit.prevent="save">
            <p v-if="error" ref="summary" tabindex="-1" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label :for="field('kode')" class="label">Kode <span class="text-danger">*</span></label><input :id="field('kode')" v-model.trim="form.kode" class="input min-h-11" maxlength="64" required /></div>
                <div><label :for="field('nama')" class="label">Nama Materi <span class="text-danger">*</span></label><input :id="field('nama')" v-model.trim="form.nama" class="input min-h-11" maxlength="255" required /></div>
                <div><label :for="field('name-l')" class="label">Nama untuk IPNU (opsional)</label><input :id="field('name-l')" v-model="form.nameByGender.L" class="input min-h-11" maxlength="255" /></div>
                <div><label :for="field('name-p')" class="label">Nama untuk IPPNU (opsional)</label><input :id="field('name-p')" v-model="form.nameByGender.P" class="input min-h-11" maxlength="255" /></div>
                <div class="sm:col-span-2"><label :for="field('description')" class="label">Deskripsi</label><textarea :id="field('description')" v-model="form.description" class="input min-h-19 py-2" rows="2"></textarea></div>
                <div><label :for="field('order')" class="label">Urutan katalog <span class="text-danger">*</span></label><input :id="field('order')" v-model.number="form.order" type="number" min="0" step="1" class="input min-h-11" required /></div>
                <label class="flex min-h-11 items-center gap-2 self-end rounded-lg border border-line px-3 text-xs"><input v-model="form.active" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /> Aktif agar bisa ditugaskan</label>
            </div>
            <fieldset class="rounded-xl border border-line p-3">
                <legend class="px-1 text-xs font-semibold">Jenjang tujuan <span class="text-danger">*</span></legend>
                <div class="grid grid-cols-2 gap-x-2 sm:grid-cols-4">
                    <label v-for="type in FORMAL_PENGKADERAN" :key="type.shortname" class="flex min-h-11 items-center gap-2 text-xs"><input v-model="form.trainingCodes" :value="type.shortname" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /> {{ type.shortname }}</label>
                </div>
            </fieldset>
            <div class="space-y-2">
                <h3 class="text-sm font-semibold">Skema Penilaian</h3>
                <div class="flex flex-wrap items-end gap-2">
                    <div class="min-w-36 flex-1"><label :for="field('default')" class="label">Salin skema bawaan jenjang (opsional)</label>
                        <select :id="field('default')" v-model="copyFrom" class="select min-h-11"><option value="">Pilih jenjang</option><option v-for="type in FORMAL_PENGKADERAN" :key="type.shortname" :value="type.shortname">{{ type.shortname }}</option></select>
                    </div>
                    <button type="button" class="btn-secondary min-h-11" :disabled="!copyFrom" @click="form.components = referensi.skemaJenjang(copyFrom)">Salin ke form</button>
                </div>
                <KaderisasiKomponenEditor v-model="form.components" />
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="open = false">Batal</button>
                <button type="submit" class="btn-primary min-h-11">Simpan Materi</button>
            </div>
        </form>
    </BaseModal>

    <ConfirmModal :open="!!deleting" title="Hapus materi katalog?" :message="`Materi “${deleting?.nama ?? ''}” akan dihapus dari katalog.`" @close="deleting = null" @confirm="remove" />
</template>
