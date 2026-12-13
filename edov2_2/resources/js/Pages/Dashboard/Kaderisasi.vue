<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ProgramFormModal from '@/Components/ProgramFormModal.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import KaderisasiLogo from '@/Components/KaderisasiLogo.vue';
import { kaderisasi, totalAnggota } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { formatDate, formatNumber } from '@/utils/format';
import { judulKegiatan, labelTipeEvent, registrationLabel, registrationOpen, tipeEvent } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    // Data server (null = halaman memakai store prototipe).
    events: { type: Array, default: null },
    stats: { type: Array, default: null },
    canManage: { type: Boolean, default: false },
    units: { type: Array, default: () => [] },
});

const serverMode = computed(() => Array.isArray(props.events));

const query = ref('');
const type = ref('semua');
const currentPage = ref(1);
const pageSize = 8;

const programModalOpen = ref(false);
const deletingProgram = ref(null);
const createError = ref('');

const activityIcons = { MAKESTA: 'ph-seal-check', LAKMUD: 'ph-graduation-cap', Lainnya: 'ph-list-dashes', 'Jumlah Anggota': 'ph-users-three' };
const stats = computed(() => {
    const source = props.stats ?? [
        ...kaderisasi.jumlahAnggotaPerPengkaderan().map((row) => ({ ...row, note: 'Pendaftaran disetujui' })),
        { label: 'Jumlah Anggota', value: totalAnggota, note: 'Total contoh' },
    ];
    return source.map((row) => ({ ...row, icon: activityIcons[row.label] ?? 'ph-users-three' }));
});

// Samakan bentuk baris server dengan fixture agar template tidak bercabang.
function normalizeServerEvent(row) {
    return {
        id: row.id,
        nama: row.code,
        fullname: row.name,
        type: row.type,
        tanggal: row.start_date,
        durasi: row.duration_days,
        lokasi: row.location,
        pelaksana: row.organizers?.length ? row.organizers.join(' & ') : (row.external_organizer_name ?? '—'),
        externalPelaksana: row.external_organizer_name,
        pesertaCount: row.enrollments_count,
        registrationFrom: row.registration_start_date,
        registrationUntil: row.registration_end_date,
        registrationForced: row.force_registration_open,
        logo: null,
    };
}

const activities = computed(() =>
    serverMode.value ? props.events.map(normalizeServerEvent) : kaderisasi.events,
);

function pelaksana(row) {
    return row.pelaksana ?? kaderisasi.labelPelaksana(row);
}

function jumlahPeserta(row) {
    return row.pesertaCount ?? kaderisasi.jumlahPeserta(row.id);
}

function alasanHapus(row) {
    return serverMode.value ? '' : kaderisasi.alasanHapusEvent(row.id);
}

const filtered = computed(() => {
    const term = query.value.toLowerCase().trim();

    return activities.value
        .filter((item) => type.value === 'semua' || tipeEvent(item) === type.value)
        .filter((item) => {
            if (!term) return true;
            return `${item.nama} ${judulKegiatan(item)} ${pelaksana(item)} ${item.lokasi}`
                .toLowerCase()
                .includes(term);
        })
        .sort((a, b) => String(a.tanggal).localeCompare(String(b.tanggal)));
});

const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / pageSize)));

watch(pages, (value) => {
    if (currentPage.value > value) currentPage.value = value;
});

watch([query, type], () => {
    currentPage.value = 1;
});

const rows = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filtered.value.slice(start, start + pageSize);
});

const showingFrom = computed(() =>
    filtered.value.length === 0 ? 0 : (currentPage.value - 1) * pageSize + 1,
);
const showingTo = computed(() => Math.min(currentPage.value * pageSize, filtered.value.length));

function resetFilters() {
    query.value = '';
    type.value = 'semua';
    currentPage.value = 1;
}

function openCreate() {
    createError.value = '';
    programModalOpen.value = true;
}

function simpanEvent(payload) {
    createError.value = '';

    router.post('/dashboard/kaderisasi', payload, {
        onSuccess: () => {
            programModalOpen.value = false;
            showToast('Event pengkaderan dibuat.', 'success');
        },
        onError: (errors) => {
            createError.value = errors.organizer_ids ?? errors.start_date ?? errors.duration_days
                ?? errors.location ?? errors.registration_end_date ?? errors.training_type_code
                ?? errors.name ?? errors.external_organizer_name ?? errors.form
                ?? 'Event gagal dibuat.';
        },
    });
}

function confirmDelete() {
    if (!deletingProgram.value) return;

    const target = deletingProgram.value;

    if (serverMode.value) {
        router.delete(`/dashboard/kaderisasi/${target.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                deletingProgram.value = null;
                showToast('Event pengkaderan berhasil dihapus.');
            },
            onError: () => {
                deletingProgram.value = null;
                showToast('Event tidak dapat dihapus.', 'error');
            },
        });

        return;
    }

    const removed = kaderisasi.hapusEvent(target.id);
    deletingProgram.value = null;
    showToast(removed ? 'Event pengkaderan berhasil dihapus.' : kaderisasi.alasanHapusEvent(target.id) || 'Event tidak ditemukan.', removed ? 'success' : 'error');
}
</script>

<template>
    <Head title="Kaderisasi · EDO v2" />

    <PageHeader
        eyebrow="Pengembangan"
        title="Kaderisasi"
        description="Pantau pengkaderan anggota dan kelola kegiatan serta pendaftaran peserta."
        icon="ph-graduation-cap"
    >
        <template #actions>
            <Link v-if="!serverMode" href="/dashboard/kaderisasi/pengaturan" class="btn-secondary min-h-11"><i class="ph-light ph-sliders-horizontal" aria-hidden="true"></i> Pengaturan Pengkaderan</Link>
            <button v-if="!serverMode || canManage" class="btn-primary min-h-11 group" @click="openCreate">
                <span>Buat Event</span>
                <span class="btn-trail" aria-hidden="true">
                    <i class="ph-light ph-plus text-sm"></i>
                </span>
            </button>
        </template>
    </PageHeader>

    <div v-reveal class="mt-6 min-w-0 overflow-x-auto pb-1" role="region" aria-label="Ringkasan pengkaderan dan jumlah anggota" tabindex="0">
        <div class="grid min-w-[34rem] grid-cols-4 gap-3">
            <article v-for="stat in stats" :key="stat.label" class="card p-3 sm:p-4">
                <h2 class="flex items-center gap-1.5 text-xs font-semibold text-muted">
                    <i :class="['ph-light shrink-0 text-base', stat.icon]" aria-hidden="true"></i>{{ stat.label }}
                </h2>
                <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{{ formatNumber(stat.value) }}</p>
                <p class="mt-1 text-[11px] text-muted">{{ stat.note }}</p>
            </article>
        </div>
    </div>
    <p class="mt-2 text-[11px] text-muted">Setiap anggota dihitung sekali per kategori pengkaderan, berdasarkan pendaftaran yang disetujui di sesi ini.</p>

    <div class="mt-6">
        <h2 class="text-sm font-bold">Event Pengkaderan</h2>
        <p class="mt-0.5 text-xs text-muted">Kelola agenda, pelaksana, dan pendaftaran peserta.</p>
    </div>

    <div v-reveal class="card mt-3 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="program-search" class="sr-only">Cari event pengkaderan</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="program-search" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari event, pelaksana, tempat…" autocomplete="off" />
            </div>
            <select v-model="type" class="select h-9 w-full sm:w-44" aria-label="Filter tipe event">
                <option value="semua">Semua tipe</option>
                <option value="formal">Formal</option>
                <option value="nonformal">Non-Formal</option>
            </select>
            <button class="btn-ghost btn-sm min-h-11 sm:ml-auto" @click="resetFilters">
                <i class="ph-light ph-arrow-counter-clockwise text-base" aria-hidden="true"></i>
                Reset
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="tbl min-w-[1040px]">
                <caption class="sr-only">Daftar event pengkaderan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Nama Event</th>
                        <th scope="col" class="th">Pelaksana</th>
                        <th scope="col" class="th">Tanggal Pelaksanaan</th>
                        <th scope="col" class="th">Peserta</th>
                        <th scope="col" class="th">Pendaftaran</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in rows" :key="row.id" class="transition-colors hover:bg-elevated/60">
                        <td class="td">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-soft text-brand">
                                    <KaderisasiLogo :logo="row.logo"><i class="ph-light ph-graduation-cap text-base" aria-hidden="true"></i></KaderisasiLogo>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <Link :href="`/dashboard/kaderisasi/${row.id}`" class="block truncate font-semibold hover:text-brand">{{ row.nama }}</Link>
                                        <span class="badge shrink-0 border border-line bg-elevated text-muted">{{ labelTipeEvent(row) }}</span>
                                    </div>
                                    <p class="truncate text-[11px] text-muted">
                                        {{ tipeEvent(row) === 'formal' ? judulKegiatan(row) : 'Kegiatan non-formal' }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="td">
                            <span class="block max-w-[18rem] text-xs">{{ pelaksana(row) }}</span>
                            <span v-if="row.externalPelaksana" class="mt-0.5 inline-block text-[10px] font-semibold text-muted">Penyelenggara eksternal</span>
                        </td>
                        <td class="td whitespace-nowrap">
                            <span class="block font-mono text-xs">{{ formatDate(row.tanggal) }}</span>
                            <span class="block text-[10px] text-muted">{{ row.durasi }} hari</span>
                        </td>
                        <td class="td">
                            <span class="badge bg-brand-soft text-brand">{{ jumlahPeserta(row) }}</span>
                            <span class="ml-1 text-[10px] text-muted">tercatat</span>
                        </td>
                        <td class="td">
                            <span v-if="registrationOpen(row)" class="badge whitespace-nowrap bg-info-soft text-info">{{ registrationLabel(row) }}</span>
                            <span v-else class="whitespace-nowrap text-xs text-muted">{{ registrationLabel(row) }}</span>
                        </td>
                        <td class="td text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Link :href="`/dashboard/kaderisasi/${row.id}`" class="icon-btn-sm" :aria-label="`Lihat ${row.nama}`" title="Lihat detail">
                                    <i class="ph-light ph-eye" aria-hidden="true"></i>
                                </Link>
                                <Link v-if="!serverMode" :href="`/dashboard/kaderisasi/${row.id}`" class="icon-btn-sm" :aria-label="`Ubah ${row.nama}`" title="Ubah event">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </Link>
                                <button v-if="!serverMode || canManage" class="icon-btn-sm hover:text-danger disabled:cursor-not-allowed disabled:opacity-50" :aria-label="alasanHapus(row) || `Hapus ${row.nama}`"
                                    :title="alasanHapus(row) || 'Hapus event'" :disabled="!!alasanHapus(row)" @click="deletingProgram = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="6">
                            <EmptyState icon="ph-graduation-cap" title="Event tidak ditemukan" description="Coba ubah kata kunci atau filter." />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-2 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Menampilkan {{ showingFrom }}–{{ showingTo }} dari {{ filtered.length }} event</p>
            <Pagination v-model:page="currentPage" :pages="pages" />
        </div>
    </div>

    <p class="mt-4 text-[11px] text-muted">
        <i class="ph-light ph-info mr-1" aria-hidden="true"></i>
        <template v-if="serverMode">Daftar event dan perubahan data tersimpan di database.</template>
        <template v-else>Perubahan pendaftaran dan event hanya tersimpan di sesi prototipe ini.</template>
    </p>

    <ProgramFormModal :open="programModalOpen" :server-units="serverMode ? units : null" :error="createError" @close="programModalOpen = false" @submit="simpanEvent" />

    <ConfirmModal
        :open="!!deletingProgram"
        title="Hapus event?"
        :message="`Event “${deletingProgram?.nama ?? ''}” beserta peserta, materi event, nilai, tim, dan berkasnya akan dihapus dari sesi ini. Akun anggota dan pengaturan global tetap tersimpan.`"
        confirm-label="Hapus event"
        @close="deletingProgram = null"
        @confirm="confirmDelete"
    />

</template>
