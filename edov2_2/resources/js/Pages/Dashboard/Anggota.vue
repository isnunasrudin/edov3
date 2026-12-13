<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { downloadCSV } from '@/utils/export';
import { showToast } from '@/composables/useToast';
import { formatNumber, initials } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    members: { type: Object, required: true },
    filters: { type: Object, default: () => ({ q: '', org: 'semua', kecamatan: 'semua', status: 'semua' }) },
    kecamatan: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ total: 0, ipnu: 0, ippnu: 0, inactive: 0 }) },
});

const query = ref(props.filters.q ?? '');
const domisili = ref(props.filters.kecamatan ?? 'semua');
const status = ref(props.filters.status ?? 'semua');
const org = ref(props.filters.org ?? 'semua');
let timer = null;

function visit(page = 1) {
    router.get('/dashboard/anggota', {
        q: query.value || undefined,
        org: org.value === 'semua' ? undefined : org.value,
        kecamatan: domisili.value === 'semua' ? undefined : domisili.value,
        status: status.value === 'semua' ? undefined : status.value,
        page: page > 1 ? page : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(() => visit(1), 300);
});

watch([domisili, status, org], () => visit(1));

const rows = computed(() => props.members.data);

function resetFilters() {
    query.value = '';
    domisili.value = 'semua';
    status.value = 'semua';
    org.value = 'semua';
    visit(1);
}

function exportAnggota() {
    const data = [['Nama', 'NIA', 'Banom', 'Kecamatan domisili', 'Status', 'Tahun masuk']];
    props.members.data.forEach((item) => data.push([
        item.name, item.nia, item.banom, item.kecamatan?.name, item.active ? 'Aktif' : 'Belum aktif', item.joined_year,
    ].map((value) => value ?? '')));

    downloadCSV('data-anggota.csv', data);
    showToast('Data anggota diekspor sebagai CSV.');
}
</script>

<template>
    <Head title="Data Anggota · EDO v2" />

    <PageHeader eyebrow="Keanggotaan" title="Data Anggota" description="Basis data anggota IPNU & IPPNU se-Kabupaten Trenggalek." icon="ph-users-three">
        <template #actions>
            <button class="btn-secondary min-h-11" @click="exportAnggota">
                <i class="ph-light ph-download-simple text-base" aria-hidden="true"></i> Ekspor CSV
            </button>
        </template>
    </PageHeader>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div v-reveal class="stat-tile">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{{ formatNumber(stats.total) }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">IPNU</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums text-brand">{{ formatNumber(stats.ipnu) }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">IPPNU</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums text-info">{{ formatNumber(stats.ippnu) }}</p>
        </div>
        <div v-reveal class="stat-tile">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Belum aktif</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums text-muted">{{ formatNumber(stats.inactive) }}</p>
        </div>
    </div>

    <div v-reveal class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:flex-wrap sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="member-search" class="sr-only">Cari anggota</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="member-search" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari nama, NIA, domisili…" autocomplete="off" />
            </div>
            <select v-model="org" class="select h-9 w-full sm:w-32" aria-label="Filter banom">
                <option value="semua">Semua banom</option>
                <option value="IPNU">IPNU</option>
                <option value="IPPNU">IPPNU</option>
            </select>
            <select v-model="domisili" class="select h-9 w-full sm:w-44" aria-label="Filter kecamatan">
                <option value="semua">Semua kecamatan</option>
                <option v-for="row in kecamatan" :key="row.id" :value="row.id">{{ row.name }}</option>
            </select>
            <select v-model="status" class="select h-9 w-full sm:w-40" aria-label="Filter status">
                <option value="semua">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="belum">Belum aktif</option>
            </select>
            <button class="btn-ghost btn-sm min-h-11 sm:ml-auto" @click="resetFilters">
                <i class="ph-light ph-arrow-counter-clockwise text-base" aria-hidden="true"></i> Reset
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="tbl min-w-[860px]">
                <caption class="sr-only">Daftar anggota</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Nama Anggota</th>
                        <th scope="col" class="th">NIA</th>
                        <th scope="col" class="th hidden md:table-cell">Kecamatan domisili</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template v-if="rows.length">
                        <tr v-for="item in rows" :key="item.id" class="hover:bg-elevated/60">
                            <td class="td">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-soft font-mono text-[10px] font-bold text-brand" aria-hidden="true">{{ initials(item.name) }}</span>
                                    <div class="min-w-0">
                                        <Link :href="`/dashboard/anggota/${item.id}`" class="block truncate font-semibold hover:text-brand">{{ item.name }}</Link>
                                        <div class="mt-0.5"><OrgBadge :org="item.banom" /></div>
                                    </div>
                                </div>
                            </td>
                            <td class="td font-mono text-xs">{{ item.nia ?? '—' }}</td>
                            <td class="td hidden text-muted md:table-cell">{{ item.kecamatan?.name ?? '—' }}</td>
                            <td class="td"><StatusBadge :status="item.active ? 'Aktif' : 'Belum aktif'" /></td>
                            <td class="td text-right">
                                <Link :href="`/dashboard/anggota/${item.id}`" class="btn-ghost btn-sm min-h-10">Detail</Link>
                            </td>
                        </tr>
                    </template>
                    <tr v-else>
                        <td colspan="5"><EmptyState icon="ph-users" title="Anggota tidak ditemukan" description="Coba ubah kata kunci atau filter." /></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-2 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Menampilkan {{ members.from ?? 0 }}–{{ members.to ?? 0 }} dari {{ members.total }} anggota</p>
            <Pagination :page="members.current_page" :pages="members.last_page" @update:page="visit" />
        </div>
    </div>

    <p class="mt-4 text-[11px] text-muted">
        <i class="ph-light ph-info mr-1" aria-hidden="true"></i>
        Data anggota dibaca dari database. Status “Aktif” berarti memiliki keanggotaan pada periode kepengurusan aktif.
    </p>
</template>
