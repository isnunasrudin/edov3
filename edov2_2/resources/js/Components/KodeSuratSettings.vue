<script setup>
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import { persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { KELOMPOK_KODE, LINGKUP_KODE } from '@/utils/nomorSurat';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    banom: { type: String, required: true },
    indexCodes: { type: Array, default: null },
});

const katalog = persuratan.penomoran;
const query = ref('');
const kelompok = ref('');
const modalOpen = ref(false);
const editing = ref(null);
const deleting = ref(null);
const error = ref('');

const SCOPE_OF = { IPNU: 'IPNU', IPPNU: 'IPPNU', BERSAMA: 'JOINT' };
const CATEGORY_OF = { umum: 'GENERAL', khusus: 'SPECIAL', bersama: 'JOINT' };
const KELOMPOK_OF = { GENERAL: 'umum', SPECIAL: 'khusus', JOINT: 'bersama' };

const serverMode = computed(() => Array.isArray(props.indexCodes));
const labelLingkup = computed(() => LINGKUP_KODE[props.banom]);
const daftarKelompok = computed(() => props.banom === 'BERSAMA'
    ? { bersama: KELOMPOK_KODE.bersama }
    : { umum: KELOMPOK_KODE.umum, khusus: KELOMPOK_KODE.khusus });
const kosong = () => ({ kode: '', nama: '', kelompok: props.banom === 'BERSAMA' ? 'bersama' : 'umum', aktif: true });
const form = reactive(kosong());

const serverRows = computed(() => (props.indexCodes ?? [])
    .filter((row) => row.scope === SCOPE_OF[props.banom])
    .map((row) => ({
        id: row.id,
        banom: props.banom,
        kode: row.code,
        nama: row.name,
        kelompok: KELOMPOK_OF[row.category],
        aktif: row.is_active,
        dipakai: Boolean(row.is_used),
    })));

const sourceRows = computed(() => serverMode.value
    ? serverRows.value
    : katalog.daftarKode().filter((row) => row.banom === props.banom));

const rows = computed(() => sourceRows.value
    .filter((row) => !kelompok.value || row.kelompok === kelompok.value)
    .filter((row) => `${row.kode} ${row.nama}`.toLowerCase().includes(query.value.trim().toLowerCase()))
    .sort((a, b) => Object.keys(KELOMPOK_KODE).indexOf(a.kelompok) - Object.keys(KELOMPOK_KODE).indexOf(b.kelompok) || a.kode.localeCompare(b.kode, 'id')),
);

const terkunci = computed(() => Boolean(editing.value) && dipakai(editing.value));

function dipakai(row) {
    if (!row) return false;

    return serverMode.value ? Boolean(row.dipakai) : katalog.kodeDipakai(row.id);
}

function openForm(item = null) {
    editing.value = item;
    Object.assign(form, item ?? kosong());
    error.value = '';
    modalOpen.value = true;
}

function submit() {
    error.value = '';
    form.nama = pascalCase(form.nama);

    if (serverMode.value) {
        const payload = {
            scope: SCOPE_OF[props.banom],
            category: CATEGORY_OF[form.kelompok],
            code: form.kode.trim(),
            name: form.nama,
            is_active: Boolean(form.aktif),
        };
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                query.value = '';
                kelompok.value = '';
                showToast('Kode indeks disimpan.');
            },
            onError: (errors) => {
                error.value = errors.code ?? errors.category ?? errors.name ?? errors.scope ?? 'Kode indeks gagal disimpan.';
            },
        };

        if (editing.value) router.patch(`/sh3d0w/jenis-surat/${editing.value.id}`, payload, options);
        else router.post('/sh3d0w/jenis-surat', payload, options);

        return;
    }

    const result = katalog.simpanKode(props.banom, form, editing.value?.id ?? null);
    error.value = result.error ?? '';
    if (!result.kode) return;
    modalOpen.value = false;
    query.value = '';
    kelompok.value = '';
    showToast('Kode indeks disimpan.');
}

function hapus() {
    const item = deleting.value;
    if (!item) return;
    deleting.value = null;

    if (serverMode.value) {
        router.delete(`/sh3d0w/jenis-surat/${item.id}`, {
            preserveScroll: true,
            onSuccess: () => showToast('Kode indeks dihapus.'),
            onError: (errors) => showToast(errors.code ?? 'Kode tidak dapat dihapus.', 'error'),
        });

        return;
    }

    const removed = katalog.hapusKode(item.id);
    showToast(
        removed ? 'Kode indeks dihapus.' : 'Kode tidak dapat dihapus. Nonaktifkan jika sudah dipakai.',
        removed ? 'success' : 'error',
    );
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
        <div>
            <h3 class="text-sm font-bold">Katalog jenis surat {{ labelLingkup }}</h3>
            <p class="mt-1 text-xs text-muted">Kode peka kapitalisasi. Contoh: <code>SK</code> dan <code>Sk</code> tidak sama.</p>
        </div>
        <button type="button" class="btn-primary min-h-10" @click="openForm()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Jenis Surat</button>
    </div>
    <div class="flex flex-wrap gap-2 border-b border-line px-4 py-3 sm:px-5">
        <label for="cari-kode-surat" class="sr-only">Cari kode atau nama</label>
        <input id="cari-kode-surat" v-model="query" type="search" class="input sm:max-w-xs" placeholder="Cari kode atau nama…" />
        <label for="kelompok-kode-surat" class="sr-only">Filter kelompok kode</label>
        <select id="kelompok-kode-surat" v-model="kelompok" class="select sm:w-40">
            <option value="">Semua kelompok</option>
            <option v-for="(label, key) in daftarKelompok" :key="key" :value="key">{{ label }}</option>
        </select>
    </div>
    <div v-if="rows.length" class="overflow-x-auto" role="region" aria-label="Tabel katalog kode indeks" tabindex="0">
        <table class="tbl w-full min-w-[570px]">
            <caption class="sr-only">Kode indeks surat {{ banom }}</caption>
            <thead class="bg-elevated/70">
                <tr><th scope="col" class="th">Kode</th><th scope="col" class="th">Nama</th><th scope="col" class="th">Kelompok</th><th scope="col" class="th">Status</th><th scope="col" class="th text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                <tr v-for="row in rows" :key="row.id" class="hover:bg-elevated/50">
                    <td class="td font-mono text-xs font-semibold">{{ row.kode }}</td>
                    <td class="td max-w-xs break-words">{{ row.nama }}</td>
                    <td class="td text-xs text-muted">{{ KELOMPOK_KODE[row.kelompok] }}</td>
                    <td class="td"><span :class="['badge', row.aktif ? 'bg-brand-soft text-brand' : 'bg-elevated text-muted']">{{ row.aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="td">
                        <div class="flex justify-end gap-1">
                            <button type="button" class="icon-btn-sm" :aria-label="`Ubah ${row.kode}`" title="Ubah kode" @click="openForm(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                            <button type="button" class="icon-btn-sm hover:text-danger disabled:cursor-not-allowed disabled:opacity-50" :aria-label="`Hapus ${row.kode}`"
                                :disabled="dipakai(row)" :title="dipakai(row) ? 'Sudah dipakai; nonaktifkan melalui Ubah' : 'Hapus kode'" @click="deleting = row"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <EmptyState v-else icon="ph-tag" title="Kode tidak ditemukan" description="Ubah filter atau pilih Tambah Jenis Surat untuk menambahkan kode." />
    <p class="border-t border-line px-4 py-3 text-xs text-muted sm:px-5">Nonaktifkan kode yang tidak lagi dipakai. Arsip lama tetap menampilkan kode saat surat dicatat.</p>

    <BaseModal :open="modalOpen" :title="editing ? 'Ubah Jenis Surat' : 'Tambah Jenis Surat'" :subtitle="`Katalog ${labelLingkup}`" @close="modalOpen = false">
        <form class="space-y-4 p-5" @submit.prevent="submit">
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="aturan-kode" class="label">Kode <span class="text-danger">*</span></label>
                    <input id="aturan-kode" v-model="form.kode" class="input font-mono" maxlength="24" required :readonly="terkunci" />
                </div>
                <div>
                    <label for="aturan-kelompok" class="label">Kelompok <span class="text-danger">*</span></label>
                    <select id="aturan-kelompok" v-model="form.kelompok" class="select" :disabled="terkunci || banom === 'BERSAMA'">
                        <option v-for="(label, key) in daftarKelompok" :key="key" :value="key">{{ label }}</option>
                    </select>
                </div>
            </div>
            <p v-if="terkunci" class="text-xs text-muted">Kode dan kelompok terkunci karena sudah dipakai.</p>
            <div>
                <label for="aturan-nama-kode" class="label">Nama kode <span class="text-danger">*</span></label>
                <input id="aturan-nama-kode" v-model="form.nama" class="input" maxlength="100" required :data-autofocus="terkunci ? '' : undefined" @blur="form.nama = pascalCase(form.nama)" />
            </div>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.aktif" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /> Tersedia untuk surat baru</label>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="modalOpen = false">Batal</button>
                <button type="submit" class="btn-primary">Simpan Kode</button>
            </div>
        </form>
    </BaseModal>
    <ConfirmModal :open="!!deleting" title="Hapus kode indeks?" :message="`Kode ${deleting?.kode ?? ''} akan dihapus dari katalog ${labelLingkup}.`"
        confirm-label="Hapus kode" @close="deleting = null" @confirm="hapus" />
</template>
