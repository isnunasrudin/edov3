<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import KonteksPimpinan from '@/Components/KonteksPimpinan.vue';
import LevelBadge from '@/Components/LevelBadge.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import PimpinanFormModal from '@/Components/PimpinanFormModal.vue';
import { showToast } from '@/composables/useToast';
import { formatNumber, formatDate } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    units: { type: Object, required: true },
    addresses: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
    filters: { type: Object, default: () => ({ q: '', org: 'semua', level: 'semua', status: 'semua' }) },
    stats: { type: Object, default: () => ({ total: 0, ipnu: 0, ippnu: 0, pengurus: 0 }) },
});

const query = ref(props.filters.q ?? '');
const org = ref(props.filters.org ?? 'semua');
const level = ref(props.filters.level ?? 'semua');
const status = ref(props.filters.status ?? 'semua');
const formOpen = ref(false);
const formError = ref('');
const deleting = ref(null);
let timer = null;

function openCreate() {
    formError.value = '';
    formOpen.value = true;
}

function storePimpinan(payload) {
    formError.value = '';

    router.post('/sh3d0w/pimpinan', payload, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
            showToast('Pimpinan berhasil dibuat.');
        },
        onError: (errors) => {
            formError.value = errors.address_id
                ?? errors.organizations
                ?? errors.komisariat_name
                ?? errors.pimpinan
                ?? errors.form
                ?? 'Pimpinan gagal dibuat.';
        },
    });
}

function deletePimpinan() {
    const row = deleting.value;
    if (!row) return;
    deleting.value = null;

    router.delete(`/sh3d0w/pimpinan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Pimpinan dihapus.'),
        onError: (errors) => showToast(errors.pimpinan ?? errors.unit ?? 'Pimpinan gagal dihapus.', 'error'),
    });
}

function visit(page = 1) {
    router.get('/sh3d0w/pimpinan', {
        q: query.value || undefined,
        org: org.value === 'semua' ? undefined : org.value,
        level: level.value === 'semua' ? undefined : level.value,
        status: status.value === 'semua' ? undefined : status.value,
        page: page > 1 ? page : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(() => visit(1), 300);
});

watch([org, level, status], () => visit(1));

function resetFilters() {
    query.value = '';
    org.value = 'semua';
    level.value = 'semua';
    status.value = 'semua';
    visit(1);
}
</script>

<template>
    <Head title="Data Pimpinan · EDO v2" />

    <PageHeader eyebrow="Organisasi" title="Data Pimpinan" description="Pimpinan IPNU & IPPNU Trenggalek dari tingkat cabang hingga ranting." icon="ph-buildings">
        <template #actions>
            <button v-if="canManage" type="button" class="btn-add min-h-11" @click="openCreate">
                <i class="ph-light ph-plus text-base" aria-hidden="true"></i> Tambah Pimpinan
            </button>
            <span class="badge bg-brand-soft text-brand">{{ formatNumber(stats.total) }} pimpinan</span>
        </template>
    </PageHeader>

    <div class="mt-4">
        <KonteksPimpinan />
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatNumber(stats.total) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">IPNU</p><p class="mt-1 text-2xl font-semibold tabular-nums text-brand">{{ formatNumber(stats.ipnu) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">IPPNU</p><p class="mt-1 text-2xl font-semibold tabular-nums text-info">{{ formatNumber(stats.ippnu) }}</p></div>
        <div class="stat-tile"><p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pengurus aktif</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatNumber(stats.pengurus) }}</p></div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="pimpinan-search" class="sr-only">Cari pimpinan</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="pimpinan-search" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari nama atau wilayah…" autocomplete="off" />
            </div>
            <select v-model="org" class="select h-9 w-full sm:w-32" aria-label="Filter banom">
                <option value="semua">Semua banom</option>
                <option value="IPNU">IPNU</option>
                <option value="IPPNU">IPPNU</option>
            </select>
            <select v-model="level" class="select h-9 w-full sm:w-32" aria-label="Filter tingkat">
                <option value="semua">Semua tingkat</option>
                <option v-for="item in ['PC', 'PAC', 'PR', 'PK', 'PW']" :key="item" :value="item.toLowerCase()">{{ item }}</option>
            </select>
            <select v-model="status" class="select h-9 w-full sm:w-40" aria-label="Filter status">
                <option value="semua">Semua status</option>
                <option value="aktif">Punya periode aktif</option>
                <option value="belum">Belum ada periode</option>
            </select>
            <button class="btn-ghost btn-sm min-h-11 sm:ml-auto" @click="resetFilters"><i class="ph-light ph-arrow-counter-clockwise text-base" aria-hidden="true"></i> Reset</button>
        </div>

        <div class="overflow-x-auto">
            <table class="tbl min-w-[960px]">
                <caption class="sr-only">Daftar pimpinan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Pimpinan</th>
                        <th scope="col" class="th">Wilayah</th>
                        <th scope="col" class="th">Ketua / Sekretaris</th>
                        <th scope="col" class="th">Pengurus</th>
                        <th scope="col" class="th">Periode</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template v-if="units.data.length">
                        <tr v-for="unit in units.data" :key="unit.id" class="hover:bg-elevated/60">
                            <td class="td">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link :href="`/sh3d0w/pimpinan/${unit.id}`" class="font-semibold hover:text-brand">{{ unit.name }}</Link>
                                    <LevelBadge :level="unit.level" />
                                    <OrgBadge :org="unit.org" />
                                </div>
                                <p v-if="unit.parent" class="mt-0.5 text-[11px] text-muted">Induk: {{ unit.parent }}</p>
                            </td>
                            <td class="td text-xs">{{ unit.region ?? '—' }}</td>
                            <td class="td">
                                <p class="text-xs font-semibold">{{ unit.ketua ?? '—' }}</p>
                                <p class="text-[11px] text-muted">{{ unit.sekretaris ?? '—' }}</p>
                            </td>
                            <td class="td text-xs tabular-nums">{{ unit.members }}</td>
                            <td class="td">
                                <template v-if="unit.period">
                                    <p class="text-xs">{{ formatDate(unit.period.start) }} – {{ formatDate(unit.period.end) }}</p>
                                    <StatusBadge :status="unit.status" />
                                </template>
                                <StatusBadge v-else :status="unit.status" />
                            </td>
                            <td class="td text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="`/sh3d0w/pimpinan/${unit.id}`" class="btn-ghost btn-sm min-h-10">Detail</Link>
                                    <button v-if="unit.can_manage" type="button" class="btn-ghost btn-sm min-h-10 text-danger" @click="deleting = unit">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-else><td colspan="6"><EmptyState icon="ph-buildings" title="Pimpinan tidak ditemukan" description="Coba ubah kata kunci atau filter." /></td></tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-2 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Menampilkan {{ units.from ?? 0 }}–{{ units.to ?? 0 }} dari {{ units.total }} pimpinan</p>
            <Pagination :page="units.current_page" :pages="units.last_page" @update:page="visit" />
        </div>
    </div>

    <PimpinanFormModal :open="formOpen" :addresses="addresses" :error="formError" @close="formOpen = false" @submit="storePimpinan" />

    <ConfirmModal
        :open="!!deleting"
        title="Hapus pimpinan?"
        :message="`Hapus ${deleting?.name ?? 'pimpinan ini'}? Pimpinan yang masih memiliki periode atau relasi tidak dapat dihapus.`"
        confirm-label="Hapus"
        @close="deleting = null"
        @confirm="deletePimpinan"
    />
</template>
