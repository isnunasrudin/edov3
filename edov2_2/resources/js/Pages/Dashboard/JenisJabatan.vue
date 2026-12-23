<script setup>
import { reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import BaseModal from '@/Components/BaseModal.vue';
import JenisJabatanFormFields from '@/Components/JenisJabatanFormFields.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { showToast } from '@/composables/useToast';
import { formatNumber } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    tree: { type: Array, default: () => [] },
    positions: { type: Object, default: null },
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
const collapsed = reactive(new Set());
let timer = null;

function visit() {
    router.get('/sh3d0w/jenis-jabatan', {
        q: query.value || undefined,
        org: org.value === 'semua' ? undefined : org.value,
        type: type.value === 'semua' ? undefined : type.value,
        status: status.value === 'semua' ? undefined : status.value,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watch(query, () => { clearTimeout(timer); timer = setTimeout(visit, 300); });
watch([org, type, status], visit);

function resetFilters() {
    query.value = '';
    org.value = 'semua';
    type.value = 'semua';
    status.value = 'semua';
    visit();
}

function toggle(id) {
    if (collapsed.has(id)) collapsed.delete(id);
    else collapsed.add(id);
}

function isOpen(id) {
    return !collapsed.has(id);
}

const formOpen = ref(false);
const editing = ref(null);
const preset = ref(null);
const deleting = ref(null);
const error = ref('');

function openForm(row = null, defaults = null) {
    editing.value = row;
    preset.value = defaults;
    error.value = '';
    formOpen.value = true;
}

function submit(payload) {
    error.value = '';
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
            showToast(editing.value ? 'Jenis jabatan diperbarui.' : 'Jenis jabatan ditambahkan.');
        },
        onError: (errors) => {
            error.value = errors.code ?? errors.name ?? errors.is_default ?? 'Jenis jabatan gagal disimpan.';
        },
    };

    editing.value
        ? router.patch(`/sh3d0w/jenis-jabatan/${editing.value.id}`, payload, options)
        : router.post('/sh3d0w/jenis-jabatan', payload, options);
}

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(`/sh3d0w/jenis-jabatan/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null;
            showToast('Jenis jabatan dihapus.');
        },
        onError: (errors) => {
            deleting.value = null;
            showToast(errors.position ?? 'Jenis jabatan gagal dihapus.', 'error');
        },
    });
}
</script>

<template>
    <Head title="Jenis Jabatan · EDO v2" />
    <PageHeader eyebrow="Master Data" title="Jenis Jabatan" icon="ph-identification-card">
        <template #actions>
            <button v-if="canManage" class="btn-add min-h-11" @click="openForm()">
                <i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Jabatan
            </button>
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

        <div v-if="tree.length" class="divide-y divide-line">
            <section v-for="orgNode in tree" :key="orgNode.id">
                <div class="flex items-center gap-1.5 bg-elevated/40 px-2 py-1.5">
                    <button
                        type="button"
                        class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink"
                        :aria-label="`${isOpen(orgNode.id) ? 'Tutup' : 'Buka'} ${orgNode.name}`"
                        :aria-expanded="isOpen(orgNode.id)"
                        @click="toggle(orgNode.id)"
                    >
                        <i :class="['ph-light text-sm', isOpen(orgNode.id) ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
                    </button>
                    <OrgBadge :org="orgNode.name" class="px-1.5 py-0 text-[10px]" />
                    <span class="text-xs font-semibold">{{ orgNode.name }}</span>
                    <span class="ml-auto text-[10px] text-muted">{{ orgNode.count }} jabatan</span>
                </div>

                <div v-show="isOpen(orgNode.id)">
                    <div v-for="categoryNode in orgNode.children" :key="categoryNode.id" class="border-t border-line/50">
                        <div class="flex items-center gap-1.5 px-2 py-1 pl-4 sm:pl-5">
                            <button
                                type="button"
                                class="grid h-7 w-7 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-elevated hover:text-ink"
                                :aria-label="`${isOpen(categoryNode.id) ? 'Tutup' : 'Buka'} ${categoryNode.name}`"
                                :aria-expanded="isOpen(categoryNode.id)"
                                @click="toggle(categoryNode.id)"
                            >
                                <i :class="['ph-light text-xs', isOpen(categoryNode.id) ? 'ph-caret-down' : 'ph-caret-right']" aria-hidden="true"></i>
                            </button>
                            <span class="text-[11px] font-semibold">{{ categoryNode.name }}</span>
                            <span class="text-[10px] text-muted">{{ categoryNode.count }}</span>
                            <button
                                v-if="canManage"
                                type="button"
                                class="icon-btn-sm ml-auto h-7 w-7 text-success hover:bg-success-soft"
                                :aria-label="`Tambah jabatan kategori ${categoryNode.name} ${categoryNode.organization_code}`"
                                title="Tambah jabatan pada kategori ini"
                                @click="openForm(null, { organization_code: categoryNode.organization_code, category: categoryNode.name })"
                            >
                                <i class="ph-light ph-plus text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div v-show="isOpen(categoryNode.id)">
                            <div v-if="categoryNode.children.length" class="divide-y divide-line/50 border-t border-line/40">
                                <div v-for="row in categoryNode.children" :key="row.id" class="flex items-center gap-2 px-2 py-1 pl-9 sm:pl-12">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="truncate text-xs font-semibold">{{ row.name }}</span>
                                            <span v-if="row.default" class="badge px-1.5 py-0 text-[10px] bg-brand-soft text-brand">Bawaan</span>
                                            <StatusBadge :status="row.active ? 'Aktif' : 'Non-aktif'" />
                                        </div>
                                        <p class="truncate text-[10px] text-muted">
                                            <span class="font-mono">{{ row.code }}</span> · {{ row.type }}{{ row.multiple ? ' · jamak' : '' }}{{ row.restricted ? ' · PR/PK' : '' }} · {{ row.used }} dipakai
                                        </p>
                                    </div>
                                    <div v-if="canManage" class="flex shrink-0 items-center justify-end gap-0.5">
                                        <button type="button" class="icon-btn-sm h-7 w-7" :aria-label="`Ubah ${row.name}`" title="Ubah jabatan" @click="openForm(row)">
                                            <i class="ph-light ph-pencil-simple text-sm" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="icon-btn-sm h-7 w-7 hover:text-danger disabled:opacity-40" :disabled="row.default || row.used > 0" :aria-label="`Hapus ${row.name}`" title="Hapus jabatan" @click="deleting = row">
                                            <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="px-2 py-1 pl-9 text-[11px] text-muted sm:pl-12">Belum ada jabatan pada kategori ini.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <EmptyState v-else icon="ph-identification-card" title="Jenis jabatan tidak ditemukan" description="Coba ubah pencarian atau filter." />
    </div>

    <BaseModal :open="formOpen" :title="editing ? 'Ubah Jenis Jabatan' : 'Tambah Jenis Jabatan'" size="lg" @close="formOpen = false">
        <JenisJabatanFormFields
            v-if="formOpen"
            :row="editing"
            :preset="preset"
            :error="error"
            :categories="CATEGORIES"
            :types="TYPES"
            @submit="submit"
            @cancel="formOpen = false"
        />
    </BaseModal>

    <ConfirmModal :open="!!deleting" title="Hapus jenis jabatan?" :message="`Jabatan “${deleting?.name ?? ''}” akan dihapus. Jabatan yang sudah dipakai tidak dapat dihapus.`" confirm-label="Hapus" @close="deleting = null" @confirm="confirmDelete" />
</template>
