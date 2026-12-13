<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import BaseModal from '@/Components/BaseModal.vue';
import JenisJabatanFormFields from '@/Components/JenisJabatanFormFields.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { showToast } from '@/composables/useToast';
import { formatNumber } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    positions: { type: Object, required: true },
    filters: { type: Object, default: () => ({ q: '', org: 'semua', type: 'semua', status: 'semua' }) },
    stats: { type: Object, default: () => ({ total: 0, pengurus: 0, anggota: 0, nonaktif: 0 }) },
    canManage: { type: Boolean, default: false },
});

const CATEGORIES = ['Pengurus Harian', 'Departemen', 'Lembaga', 'Badan', 'Anggota'];
const TYPES = ['Pengurus', 'Anggota'];

const query = ref(props.filters.q ?? '');
const org = ref(props.filters.org ?? 'semua');
const type = ref(props.filters.type ?? 'semua');
const status = ref(props.filters.status ?? 'semua');
let timer = null;

function visit(page = 1) {
    router.get('/dashboard/jenis-jabatan', {
        q: query.value || undefined,
        org: org.value === 'semua' ? undefined : org.value,
        type: type.value === 'semua' ? undefined : type.value,
        status: status.value === 'semua' ? undefined : status.value,
        page: page > 1 ? page : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watch(query, () => { clearTimeout(timer); timer = setTimeout(() => visit(1), 300); });
watch([org, type, status], () => visit(1));

function resetFilters() {
    query.value = '';
    org.value = 'semua';
    type.value = 'semua';
    status.value = 'semua';
    visit(1);
}

const formOpen = ref(false);
const editing = ref(null);
const deleting = ref(null);
const error = ref('');
function openForm(row = null) {
    editing.value = row;
    error.value = '';
    formOpen.value = true;
}

function submit(payload) {
    error.value = '';
    const options = {
        preserveScroll: true,
        onSuccess: () => { formOpen.value = false; showToast(editing.value ? 'Jenis jabatan diperbarui.' : 'Jenis jabatan ditambahkan.'); },
        onError: (errors) => { error.value = errors.code ?? errors.name ?? errors.is_default ?? 'Jenis jabatan gagal disimpan.'; },
    };

    editing.value
        ? router.patch(`/dashboard/jenis-jabatan/${editing.value.id}`, payload, options)
        : router.post('/dashboard/jenis-jabatan', payload, options);
}

function confirmDelete() {
    if (!deleting.value) return;
    router.delete(`/dashboard/jenis-jabatan/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null; showToast('Jenis jabatan dihapus.'); },
        onError: (errors) => { deleting.value = null; showToast(errors.position ?? 'Jenis jabatan gagal dihapus.', 'error'); },
    });
}
</script>

<template>
    <Head title="Jenis Jabatan · EDO v2" />
    <PageHeader eyebrow="Master Data" title="Jenis Jabatan" description="Katalog jabatan organisasi yang dipakai pada keanggotaan pimpinan." icon="ph-identification-card">
        <template #actions>
            <button v-if="canManage" class="btn-primary min-h-11" @click="openForm()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Jabatan</button>
        </template>
    </PageHeader>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatNumber(stats.total) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pengurus</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatNumber(stats.pengurus) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Anggota</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatNumber(stats.anggota) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Non-aktif</p><p class="mt-1 text-2xl font-semibold tabular-nums text-muted">{{ formatNumber(stats.nonaktif) }}</p></div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="jabatan-search" class="sr-only">Cari jenis jabatan</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="jabatan-search" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari nama atau kode…" autocomplete="off" />
            </div>
            <select v-model="org" class="select h-9 w-full sm:w-32" aria-label="Filter banom"><option value="semua">Semua banom</option><option value="IPNU">IPNU</option><option value="IPPNU">IPPNU</option></select>
            <select v-model="type" class="select h-9 w-full sm:w-36" aria-label="Filter tipe"><option value="semua">Semua tipe</option><option v-for="item in TYPES" :key="item" :value="item">{{ item }}</option></select>
            <select v-model="status" class="select h-9 w-full sm:w-36" aria-label="Filter status"><option value="semua">Semua status</option><option value="aktif">Aktif</option><option value="nonaktif">Non-aktif</option></select>
            <button class="btn-ghost btn-sm min-h-11 sm:ml-auto" @click="resetFilters"><i class="ph-light ph-arrow-counter-clockwise text-base" aria-hidden="true"></i> Reset</button>
        </div>

        <div class="overflow-x-auto">
            <table class="tbl min-w-[900px]">
                <caption class="sr-only">Daftar jenis jabatan</caption>
                <thead class="bg-elevated/70">
                    <tr><th class="th">Jabatan</th><th class="th">Banom</th><th class="th">Kategori</th><th class="th">Tipe</th><th class="th">Dipakai</th><th class="th">Status</th><th class="th text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template v-if="positions.data.length">
                        <tr v-for="row in positions.data" :key="row.id" class="hover:bg-elevated/60">
                            <td class="td"><p class="text-sm font-semibold">{{ row.name }}</p><p class="font-mono text-[11px] text-muted">{{ row.code }}</p></td>
                            <td class="td"><OrgBadge :org="row.org" /></td>
                            <td class="td text-xs">{{ row.category }}</td>
                            <td class="td text-xs">{{ row.type }}{{ row.multiple ? ' · jamak' : '' }}{{ row.restricted ? ' · PR/PK' : '' }}</td>
                            <td class="td text-xs tabular-nums">{{ row.used }}</td>
                            <td class="td"><StatusBadge :status="row.active ? 'Aktif' : 'Non-aktif'" /><span v-if="row.default" class="ml-1 badge bg-brand-soft text-brand">Bawaan</span></td>
                            <td class="td">
                                <div class="flex justify-end gap-1">
                                    <button v-if="canManage" type="button" class="icon-btn-sm h-10 w-10" aria-label="Ubah jabatan" @click="openForm(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                    <button v-if="canManage" type="button" class="icon-btn-sm h-10 w-10 hover:text-danger disabled:opacity-40" :disabled="row.default || row.used > 0" aria-label="Hapus jabatan" @click="deleting = row"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-else><td colspan="7"><EmptyState icon="ph-identification-card" title="Jenis jabatan tidak ditemukan" description="Coba ubah pencarian atau filter." /></td></tr>
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-2 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Menampilkan {{ positions.from ?? 0 }}–{{ positions.to ?? 0 }} dari {{ positions.total }} jabatan</p>
            <Pagination :page="positions.current_page" :pages="positions.last_page" @update:page="visit" />
        </div>
    </div>

    <BaseModal :open="formOpen" :title="editing ? 'Ubah Jenis Jabatan' : 'Tambah Jenis Jabatan'" size="lg" @close="formOpen = false">
        <JenisJabatanFormFields v-if="formOpen" :row="editing" :error="error" :categories="CATEGORIES" :types="TYPES" @submit="submit" @cancel="formOpen = false" />
    </BaseModal>

    <ConfirmModal :open="!!deleting" title="Hapus jenis jabatan?" :message="`Jabatan “${deleting?.name ?? ''}” akan dihapus. Jabatan yang sudah dipakai tidak dapat dihapus.`" confirm-label="Hapus" @close="deleting = null" @confirm="confirmDelete" />
</template>
