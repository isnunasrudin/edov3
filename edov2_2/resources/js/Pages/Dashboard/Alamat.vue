<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import AlamatFormModal from '@/Components/AlamatFormModal.vue';
import AlamatTreeNode from '@/Components/AlamatTreeNode.vue';
import { useAlamatTree } from '@/composables/useAlamatTree';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    stats: { type: Object, default: () => ({ total: 0, provinsi: 0, kabupaten: 0, kecamatan: 0, desa: 0 }) },
});

const query = ref('');
const formOpen = ref(false);
const editing = ref(null);
const parentId = ref('');
const deleting = ref(null);

const { tree, status, truncated, toggle, loadBranch, expandBranch, retry } = useAlamatTree(query);

function openCreateRoot() {
    editing.value = null;
    parentId.value = '';
    formOpen.value = true;
}

function openAddChild(node) {
    editing.value = null;
    parentId.value = node.id;
    formOpen.value = true;
}

function openEdit(node) {
    editing.value = node;
    parentId.value = node.parentId ?? '';
    formOpen.value = true;
}

function onSaved(saved) {
    if (!editing.value && saved.parentId && !query.value.trim()) expandBranch(saved.parentId);
    formOpen.value = false;
    editing.value = null;
    parentId.value = '';
    showToast(`Alamat ${saved.nama} berhasil disimpan.`);
}

function simpanAlamat(payload) {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
            editing.value = null;
            parentId.value = '';
            showToast('Alamat disimpan.');
        },
        onError: (errors) => showToast(errors.kode ?? errors.nama ?? 'Alamat gagal disimpan.', 'error'),
    };

    editing.value
        ? router.patch(`/dashboard/alamat/${editing.value.id}`, payload, options)
        : router.post('/dashboard/alamat', payload, options);
}

function requestDelete(node) {
    deleting.value = node;
}

function confirmDelete() {
    if (!deleting.value) return;

    router.delete(`/dashboard/alamat/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => { showToast(`Alamat ${deleting.value.nama} dihapus.`); deleting.value = null; },
        onError: (errors) => { showToast(errors.address ?? 'Alamat yang masih dipakai atau memiliki turunan tidak dapat dihapus.', 'error'); deleting.value = null; },
    });
}
</script>

<template>
    <Head title="Alamat · EDO v2" />

    <PageHeader
        eyebrow="Data Master"
        title="Alamat"
        description="Referensi wilayah bertingkat provinsi, kabupaten/kota, kecamatan, dan desa/kelurahan."
        icon="ph-tree-structure"
    >
        <template #actions>
            <button class="btn-primary min-h-11" @click="openCreateRoot">
                <i class="ph-light ph-plus" aria-hidden="true"></i>
                Tambah Provinsi
            </button>
        </template>
    </PageHeader>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div v-reveal class="stat-tile">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Total</p>
            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums">{{ stats.total }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Provinsi</p>
            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums text-brand">{{ stats.provinsi }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kab/Kota</p>
            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums text-info">{{ stats.kabupaten }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kecamatan</p>
            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums text-accent">{{ stats.kecamatan }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Desa/Kel.</p>
            <p class="mt-1 font-mono text-2xl font-semibold tabular-nums text-muted">{{ stats.desa }}</p>
        </div>
    </div>

    <div v-reveal class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-sm">
                <label for="alamat-search" class="sr-only">Cari alamat</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="alamat-search" v-model="query" type="search" class="input h-11 pl-9" placeholder="Cari nama atau kode wilayah…" autocomplete="off" maxlength="120" />
            </div>
            <p class="text-[11px] text-muted sm:ml-auto">
                Buka cabang untuk memuat turunannya. Gunakan tombol <b>+</b> untuk menambah wilayah.
            </p>
            <button v-if="query" class="btn-ghost btn-sm min-h-11" @click="query = ''">
                <i class="ph-light ph-x text-base" aria-hidden="true"></i>
                Bersihkan
            </button>
        </div>

        <div :aria-busy="status === 'loading'">
            <p v-if="status === 'loading'" role="status" class="flex min-h-24 items-center justify-center gap-2 px-4 text-sm text-muted">
                <i class="ph-light ph-circle-notch animate-spin text-lg" aria-hidden="true"></i>
                {{ query.trim() ? 'Mencari wilayah…' : 'Memuat provinsi…' }}
            </p>
            <div v-else-if="status === 'error'" class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                <p role="alert" class="text-sm text-danger">{{ query.trim() ? 'Pencarian alamat gagal.' : 'Daftar provinsi gagal dimuat.' }}</p>
                <button type="button" class="btn-secondary min-h-11" @click="retry">Coba Lagi</button>
            </div>
            <template v-else>
                <p v-if="truncated" role="status" class="border-b border-line bg-elevated px-4 py-3 text-xs text-muted">Hasil dibatasi. Persempit pencarian untuk menemukan wilayah lain.</p>
                <div v-if="tree.length" class="space-y-2 p-3 sm:p-4">
                    <AlamatTreeNode
                        v-for="node in tree"
                        :key="node.id"
                        :node="node"
                        @toggle="toggle"
                        @retry="loadBranch"
                        @edit="openEdit"
                        @delete="requestDelete"
                        @add-child="openAddChild"
                    />
                </div>
                <EmptyState
                    v-else
                    icon="ph-tree-structure"
                    :title="query.trim() ? 'Alamat tidak ditemukan' : 'Belum ada provinsi'"
                    :description="query.trim() ? 'Coba ubah kata kunci pencarian.' : 'Tambahkan provinsi untuk memulai.'"
                />
            </template>
        </div>
    </div>

    <p class="mt-4 text-[11px] text-muted">
        <i class="ph-light ph-info mr-1" aria-hidden="true"></i>
        Tambah, ubah, dan hapus tersimpan di database dan langsung dipakai pada form anggota serta pimpinan.
    </p>

    <AlamatFormModal
        :open="formOpen"
        :item="editing"
        :parent-id="parentId"
        server
        @close="formOpen = false; editing = null; parentId = ''"
        @submit="simpanAlamat"
    />
    <ConfirmModal
        :open="!!deleting"
        title="Hapus Alamat"
        :message="`Hapus alamat ${deleting?.nama ?? ''}? Tindakan ini tidak dapat dibatalkan.`"
        @close="deleting = null"
        @confirm="confirmDelete"
    />
</template>
