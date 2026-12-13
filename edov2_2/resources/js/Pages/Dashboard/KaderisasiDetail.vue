<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import BaseModal from '@/Components/BaseModal.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import KaderisasiEventForm from '@/Components/KaderisasiEventForm.vue';
import KaderisasiLogo from '@/Components/KaderisasiLogo.vue';
import KaderisasiPeserta from '@/Components/KaderisasiPeserta.vue';
import KaderisasiPesertaServer from '@/Components/KaderisasiPesertaServer.vue';
import KaderisasiPredikatServerModal from '@/Components/KaderisasiPredikatServerModal.vue';
import KaderisasiMateriModal from '@/Components/KaderisasiMateriModal.vue';
import KaderisasiMateriServerModal from '@/Components/KaderisasiMateriServerModal.vue';
import KaderisasiNilaiForm from '@/Components/KaderisasiNilaiForm.vue';
import KaderisasiAdministrasiForm from '@/Components/KaderisasiAdministrasiForm.vue';
import KaderisasiAdministrasiServer from '@/Components/KaderisasiAdministrasiServer.vue';
import KaderisasiEventSettings from '@/Components/KaderisasiEventSettings.vue';
import { useQueryTab } from '@/composables/usePageQuery';
import { kaderisasi, persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { formatLongDate } from '@/utils/format';
import { NOMOR_SERTIFIKAT_PATH } from '@/utils/persuratan';
import { deriveEventStatus, judulKegiatan, labelKlasifikasi, labelStatusPeserta, labelTipeEvent, registrationLabel, registrationOpen as isRegistrationOpen, tipeEvent } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    id: { type: String, required: true },
    // Data server (null = halaman memakai store prototipe).
    event: { type: Object, default: null },
    organizerIds: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    participants: { type: Array, default: [] },
    assignments: { type: Array, default: () => [] },
    scores: { type: Array, default: () => [] },
    materialOptions: { type: Array, default: () => [] },
    assignedMaterialIds: { type: Array, default: () => [] },
    checklist: { type: Array, default: () => [] },
    attachments: { type: Array, default: () => [] },
    memberOptions: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});
const id = computed(() => props.id);
const serverMode = computed(() => props.event !== null);

// Samakan bentuk event server dengan fixture agar template tidak bercabang.
function normalizeServerEvent(row) {
    return {
        id: row.id,
        nama: row.code,
        fullname: row.name,
        type: row.type,
        tanggal: row.start_date,
        startTime: row.start_time ?? '',
        durasi: row.duration_days,
        lokasi: row.location,
        pelaksana: row.organizers?.length ? row.organizers.join(' & ') : (row.external_organizer_name ?? '—'),
        externalPelaksana: row.external_organizer_name,
        registrationFrom: row.registration_start_date,
        registrationUntil: row.registration_end_date,
        registrationForced: row.force_registration_open,
        kuotaInternal: row.quotas?.internal?.limit ?? null,
        kuotaExternal: row.quotas?.external?.limit ?? null,
        organizerIds: [...props.organizerIds],
        updated_at: row.updated_at ?? row.id,
    };
}

const item = computed(() => (serverMode.value ? normalizeServerEvent(props.event) : kaderisasi.programById(id.value)));

const allTabs = [
    { key: 'kegiatan', label: 'Kegiatan' },
    { key: 'peserta', label: 'Peserta' },
    { key: 'materi', label: 'Materi' },
    { key: 'nilai', label: 'Nilai' },
    { key: 'administrasi', label: 'Administrasi' },
    { key: 'pengaturan', label: 'Pengaturan Event' },
];
// Administrasi/pengaturan belum punya tabel; tab itu hanya muncul di mode mock.
const tabs = computed(() =>
    serverMode.value ? allTabs.filter((row) => ['kegiatan', 'peserta', 'materi', 'nilai', 'administrasi'].includes(row.key)) : allTabs,
);
const { tab, setTab } = useQueryTab(tabs);

const deleting = ref(false);
const materialModalOpen = ref(false);
const materialServerOpen = ref(false);
const predikatOpen = ref(false);
const nilaiEditing = ref(null);
const nilaiError = ref('');
const nilaiDraft = ref({});
const eventError = ref('');

function simpanEvent(payload) {
    eventError.value = '';

    router.patch(`/dashboard/kaderisasi/${id.value}`, payload, {
        preserveScroll: true,
        onSuccess: () => showToast('Data event diperbarui.', 'success'),
        onError: (errors) => {
            eventError.value = errors.organizer_ids ?? errors.start_date ?? errors.duration_days
                ?? errors.location ?? errors.registration_end_date ?? errors.training_type_code
                ?? errors.name ?? errors.external_organizer_name ?? errors.form
                ?? 'Event gagal disimpan.';
        },
    });
}

function hitungUlang() {
    router.put(`/dashboard/kaderisasi/${id.value}/predikat`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Predikat event dihitung ulang.', 'success'),
        onError: () => showToast('Predikat gagal dihitung ulang.', 'error'),
    });
}

function openMateri() {
    if (serverMode.value) {
        materialServerOpen.value = true;

        return;
    }

    materialModalOpen.value = true;
}

function openNilai(row) {
    nilaiDraft.value = Object.fromEntries(assignments.value.map((assignment) => {
        const saved = props.scores.find((score) => score.enrollment_id === row.id && score.assignment_id === assignment.id);

        return [assignment.id, Object.fromEntries(
            assignment.snapshot.components.map((component) => [component.key, saved?.components?.[component.key] ?? '']),
        )];
    }));
    nilaiEditing.value = row;
    nilaiError.value = '';
}

function saveNilai() {
    if (!nilaiEditing.value) return;

    const scores = Object.fromEntries(Object.entries(nilaiDraft.value).map(([assignmentId, components]) => [
        assignmentId,
        Object.fromEntries(Object.entries(components).map(([key, value]) => [key, value === '' ? '' : Number(value)])),
    ]));

    router.put(`/dashboard/kaderisasi/${id.value}/nilai/${nilaiEditing.value.id}`, { scores }, {
        preserveScroll: true,
        onSuccess: () => {
            nilaiEditing.value = null;
            showToast('Nilai peserta berhasil disimpan.', 'success');
        },
        onError: (errors) => {
            nilaiError.value = errors.scores ?? 'Nilai gagal disimpan.';
        },
    });
}

watch(id, () => {
    deleting.value = false;
    materialModalOpen.value = false;
});

const title = computed(() => judulKegiatan(item.value));
const pelaksana = computed(() => item.value?.pelaksana ?? kaderisasi.labelPelaksana(item.value));
const assignments = computed(() => (serverMode.value
    ? props.assignments.map((row) => ({
        id: row.id,
        order: row.order,
        snapshot: {
            kode: row.snapshot.code,
            nama: row.snapshot.name,
            nameByGender: row.snapshot.names_by_gender,
            components: row.snapshot.components,
        },
    }))
    : kaderisasi.daftarMateri(id.value)));

const serverNilaiRows = computed(() => {
    if (!serverMode.value) return [];

    const scoresBy = new Map(props.scores.map((row) => [`${row.enrollment_id}:${row.assignment_id}`, row.score]));
    const bands = props.event?.grade_bands ?? [];

    return props.participants
        .filter((row) => row.status === 'OK')
        .map((row) => {
            const values = assignments.value.map((assignment) => scoresBy.get(`${row.id}:${assignment.id}`));
            const complete = values.length > 0 && values.every((value) => typeof value === 'number');
            const final = complete
                ? Math.round(values.reduce((sum, value) => sum + value, 0) / values.length * 100) / 100
                : null;
            const band = final === null ? null : bands.find((entry) => {
                const minimum = entry.minimum_score ?? entry.min;
                const maximum = entry.maximum_score ?? entry.max;

                return final >= Number(minimum) && final <= Number(maximum);
            });

            return {
                id: row.id,
                name: row.member_name ?? 'Peserta',
                scores: Object.fromEntries(assignments.value.map((assignment, index) => [assignment.id, values[index] ?? null])),
                final,
                predicate: band?.name ?? band?.label ?? null,
            };
        });
});
const counts = computed(() => (serverMode.value ? {
    peserta: props.participants.length,
    materi: assignments.value.length,
    administrasi: props.attachments.length,
} : {
    peserta: kaderisasi.jumlahPeserta(id.value),
    materi: assignments.value.length,
    administrasi: kaderisasi.daftarBerkas(id.value).length,
}));
const predicate = computed(() => (serverMode.value
    ? { configured: false, locked: false }
    : kaderisasi.statusPredikatEvent(id.value)));
const quotas = computed(() => (serverMode.value ? props.event.quotas : kaderisasi.kuota(id.value)));
const isFormal = computed(() => tipeEvent(item.value) === 'formal');
const registrationOpen = computed(() => isRegistrationOpen(item.value));
const alasanHapus = computed(() => (serverMode.value ? null : kaderisasi.alasanHapusEvent(id.value)));
const hanyaNomorIppnu = computed(() => !persuratan.daftarNomorSertifikatEvent(id.value).some((row) => row.banom === 'IPNU'));
const registrationPath = computed(() => `/register?t=${encodeURIComponent(id.value)}`);
const registrationLink = computed(() => `${typeof window !== 'undefined' ? window.location.origin : ''}${registrationPath.value}`);

function copyPredicate() {
    const saved = kaderisasi.salinPredikatEvent(id.value);
    showToast(saved ? 'Salinan predikat event diperbarui.' : 'Predikat event tidak dapat disalin ulang setelah penilaian.', saved ? 'success' : 'error');
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(registrationLink.value);
        showToast('Tautan pendaftaran berhasil disalin.', 'success');
    } catch {
        showToast('Tautan tidak dapat disalin otomatis. Salin manual dari tautan yang tertera.', 'error');
    }
}

function confirmDelete() {
    if (!item.value) return;

    if (serverMode.value) {
        router.delete(`/dashboard/kaderisasi/${id.value}`, {
            onSuccess: () => {
                deleting.value = false;
                showToast('Event pengkaderan berhasil dihapus.', 'success');
                router.visit('/dashboard/kaderisasi');
            },
            onError: () => {
                deleting.value = false;
                showToast('Event tidak dapat dihapus.', 'error');
            },
        });

        return;
    }

    if (!kaderisasi.hapusEvent(item.value.id)) {
        deleting.value = false;
        showToast(alasanHapus.value || 'Event tidak ditemukan.', 'error');
        return;
    }
    deleting.value = false;
    showToast('Event pengkaderan berhasil dihapus.', 'success');
    router.visit('/dashboard/kaderisasi');
}
</script>

<template>
    <Head :title="item ? `${title} · EDO v2` : 'Detail Kaderisasi · EDO v2'" />

    <div v-if="item" :key="item.id">
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/dashboard/kaderisasi" class="btn-ghost btn-sm min-h-11">
                <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                Kembali
            </Link>
            <h1 class="text-sm font-semibold md:hidden">Detail Kaderisasi</h1>
            <span class="hidden truncate text-xs text-muted md:inline">Detail event pengkaderan</span>
        </div>

        <!-- Hero -->
        <div class="card mt-4 overflow-hidden">
            <div class="relative cover-gradient p-6 text-white sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>

                <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center">
                    <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-white ring-1 ring-white/15">
                        <KaderisasiLogo :logo="item.logo"><i class="ph-light ph-graduation-cap text-3xl" aria-hidden="true"></i></KaderisasiLogo>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-white/80">{{ labelTipeEvent(item) }}</span>
                            <StatusBadge :status="deriveEventStatus(item)" />
                        </div>
                        <h2 class="mt-2 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ title }}</h2>
                        <p class="mt-1 text-xs text-white/75">{{ pelaksana }} · {{ formatLongDate(item.tanggal) }}{{ item.startTime ? ` · ${item.startTime}` : '' }} · {{ item.durasi }} hari</p>
                    </div>

                    <div class="w-full shrink-0 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:w-80">
                        <p class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/60">
                            <i class="ph-light ph-link text-sm" aria-hidden="true"></i>
                            Pendaftaran
                        </p>
                        <p class="mt-2 text-xs font-semibold text-white">{{ registrationLabel(item) }}</p>

                        <p v-if="serverMode" class="mt-2 text-[11px] text-white/75">
                            Pendaftaran daring belum tersedia di server. Kelola peserta lewat tab Peserta.
                        </p>

                        <template v-else-if="registrationOpen">
                            <Link :href="registrationPath" class="mt-1.5 block break-all text-xs font-semibold text-white underline decoration-white/40 underline-offset-2 hover:decoration-white">
                                {{ registrationLink }}
                            </Link>
                            <button type="button" class="mt-3 inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-white px-4 text-xs font-bold text-[rgb(var(--cover-b))] transition hover:bg-white/90 active:scale-[0.98]" @click="copyLink">
                                <i class="ph-light ph-copy" aria-hidden="true"></i>
                                Salin tautan
                            </button>
                            <p class="mt-2 text-[11px] text-white/75">Pendaftaran demo memakai data di sesi ini. Event baru atau perubahan lokal tidak terbawa ke sesi lain.</p>
                        </template>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4">
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pendaftaran tercatat</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ counts.peserta }}</p>
                </div>
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Durasi</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ item.durasi }} hari</p>
                </div>
                <div v-for="category in [{ key: 'internal', label: 'Internal' }, { key: 'external', label: 'Eksternal' }]" :key="category.key" class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kuota {{ category.label }}</p>
                    <p class="mt-1 text-sm font-semibold tabular-nums">
                        {{ quotas[category.key].used }}{{ quotas[category.key].limit !== null ? ` / ${quotas[category.key].limit}` : '' }} terisi
                    </p>
                    <p class="text-[11px] text-muted">{{ quotas[category.key].remaining === null ? 'Tanpa batas' : `${quotas[category.key].remaining} tersisa` }}</p>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="mt-4 card overflow-hidden">
            <DetailTabBar :tabs="tabs" :active="tab" label="Detail event pengkaderan" @change="setTab">
                <template #default="{ item: itemTab }"><span v-if="counts[itemTab.key] !== undefined" class="rounded-md bg-elevated px-1.5 py-0.5 font-mono text-[10px] text-muted">{{ counts[itemTab.key] }}</span></template>
            </DetailTabBar>

            <div class="p-5 sm:p-6">
                <!-- Kegiatan -->
                <div v-show="tab === 'kegiatan'" id="panel-kegiatan" role="tabpanel" aria-labelledby="tab-kegiatan" tabindex="0">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Kegiatan &amp; Pendaftaran</h2>
                            <p class="mt-1 text-xs text-muted">Perbarui event, pelaksana, dan pengaturan pendaftaran dalam satu form.</p>
                        </div>
                        <Link v-if="!serverMode && alasanHapus" :href="NOMOR_SERTIFIKAT_PATH" :data="{ event: id, ...(hanyaNomorIppnu ? { tab: 'ippnu' } : {}) }" class="btn-secondary min-h-11">
                            <i class="ph-light ph-certificate" aria-hidden="true"></i>
                            Kelola Nomor Sertifikat
                        </Link>
                        <button v-else-if="!serverMode || canManage" class="btn-secondary min-h-11 text-danger" @click="deleting = true">
                            <i class="ph-light ph-trash" aria-hidden="true"></i>
                            Hapus Event
                        </button>
                    </div>
                    <p v-if="alasanHapus" class="mb-4 rounded-xl bg-info-soft px-3 py-2 text-xs text-info">{{ alasanHapus }}</p>

                    <dl v-if="serverMode" class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jenis Pengkaderan</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ item.nama }} · {{ labelTipeEvent(item) }}</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Penyelenggara</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ pelaksana }}</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pelaksanaan</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ formatLongDate(item.tanggal) }}<span v-if="item.startTime"> · {{ item.startTime }}</span> · {{ item.durasi }} hari</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Lokasi</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ item.lokasi }}</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pendaftaran</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ registrationLabel(item) }}</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Kuota</dt>
                            <dd class="mt-1 text-sm font-semibold">Internal {{ quotas.internal.limit ?? 'tanpa batas' }} · Eksternal {{ quotas.external.limit ?? 'tanpa batas' }}</dd>
                        </div>
                    </dl>

                    <KaderisasiEventForm v-if="!serverMode || canManage" :item="item" :server-units="serverMode ? units : null" :submit-error="eventError" @submit="simpanEvent" />
                </div>

                <!-- Peserta -->
                <div v-show="tab === 'peserta'" id="panel-peserta" role="tabpanel" aria-labelledby="tab-peserta" tabindex="0">
                    <KaderisasiPeserta v-if="!serverMode" :program-id="id" />

                    <KaderisasiPesertaServer v-else :event-id="id" :participants="participants" :member-options="memberOptions" :can-manage="canManage" />
                </div>

                <div v-show="tab === 'materi'" id="panel-materi" role="tabpanel" aria-labelledby="tab-materi" tabindex="0" class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><h2 class="text-sm font-bold">Materi Kegiatan</h2><p class="mt-1 text-xs text-muted">Penugasan memakai salinan nama dan skema dari katalog.</p></div>
                        <button v-if="isFormal" type="button" class="btn-secondary min-h-11" @click="openMateri"><i class="ph-light ph-sliders-horizontal" aria-hidden="true"></i> Atur Materi</button>
                    </div>
                    <EmptyState v-if="!isFormal" icon="ph-book-open" title="Event Non-Formal" description="Katalog materi tersedia untuk pengkaderan formal." />
                    <ol v-else-if="assignments.length" class="divide-y divide-line rounded-xl border border-line">
                        <li v-for="assignment in assignments" :key="assignment.id" class="px-4 py-3">
                            <p class="text-sm font-semibold">{{ assignment.order }}. {{ assignment.snapshot.nama }}</p>
                            <p class="mt-1 text-[11px] text-muted">{{ assignment.snapshot.kode }} · {{ assignment.snapshot.components.map((part) => `${part.label} ${part.weight}%`).join(' · ') }}</p>
                            <p v-if="assignment.snapshot.description" class="mt-1 text-xs text-muted">{{ assignment.snapshot.description }}</p>
                        </li>
                    </ol>
                    <EmptyState v-else icon="ph-book-open" title="Belum ada penugasan materi" description="Tugaskan materi dari katalog sebelum mengisi nilai peserta." />
                </div>

                <div v-show="tab === 'nilai'" id="panel-nilai" role="tabpanel" aria-labelledby="tab-nilai" tabindex="0" class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Penilaian Peserta</h2>
                            <p v-if="assignments.length" class="mt-1 text-xs text-muted">{{ predicate.configured ? 'Memakai salinan predikat event.' : 'Belum ada predikat untuk event ini.' }}{{ predicate.locked ? ' Salinan terkunci karena sudah ada nilai.' : '' }}</p>
                        </div>
                        <button v-if="assignments.length && !predicate.locked && !serverMode" type="button" class="btn-secondary min-h-11" @click="copyPredicate">Salin Predikat Global</button>
                        <button v-if="serverMode && canManage" type="button" class="btn-secondary min-h-11" @click="predikatOpen = true">Atur Predikat</button>
                        <button v-if="serverMode && canManage" type="button" class="btn-secondary min-h-11" @click="hitungUlang">Hitung Ulang Predikat</button>
                    </div>
                    <KaderisasiNilaiForm v-if="assignments.length && !serverMode" :program-id="id" />

                    <div v-else-if="serverMode && assignments.length" class="overflow-x-auto">
                        <table class="tbl min-w-[640px]">
                            <caption class="sr-only">Nilai peserta per materi</caption>
                            <thead class="bg-elevated/70">
                                <tr>
                                    <th scope="col" class="th">Peserta</th>
                                    <th v-for="assignment in assignments" :key="assignment.id" scope="col" class="th">{{ assignment.snapshot.kode }}</th>
                                    <th scope="col" class="th">Akhir</th>
                                    <th scope="col" class="th">Predikat</th>
                                    <th v-if="canManage" scope="col" class="th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in serverNilaiRows" :key="row.id">
                                    <td class="td text-sm font-semibold">{{ row.name }}</td>
                                    <td v-for="assignment in assignments" :key="assignment.id" class="td font-mono text-xs tabular-nums">{{ row.scores[assignment.id] ?? '—' }}</td>
                                    <td class="td font-mono text-xs font-semibold tabular-nums">{{ row.final ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.predicate ?? '—' }}</td>
                                    <td v-if="canManage" class="td text-right">
                                        <button type="button" class="btn-ghost btn-sm min-h-11" @click="openNilai(row)">
                                            <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                            Isi Nilai
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!serverNilaiRows.length">
                                    <td :colspan="assignments.length + 3 + (canManage ? 1 : 0)" class="td text-center text-xs text-muted">Belum ada peserta berstatus Disetujui.</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mt-2 text-[11px] text-muted">Nilai akhir adalah rata-rata materi setelah seluruh materi memiliki nilai.</p>
                    </div>

                    <EmptyState v-else icon="ph-lock-key" title="Penilaian belum tersedia" :description="isFormal ? 'Tugaskan materi pada tab Materi sebelum mengisi nilai.' : 'Penilaian katalog tersedia untuk pengkaderan formal.'" />
                </div>

                <div v-show="tab === 'administrasi'" id="panel-administrasi" role="tabpanel" aria-labelledby="tab-administrasi" tabindex="0">
                    <KaderisasiAdministrasiServer v-if="serverMode" :event-id="id" :checklist="checklist" :attachments="attachments" :can-manage="canManage" />
                    <KaderisasiAdministrasiForm v-else :program-id="id" />
                </div>

                <div v-show="tab === 'pengaturan'" id="panel-pengaturan" role="tabpanel" aria-labelledby="tab-pengaturan" tabindex="0">
                    <KaderisasiEventSettings :program-id="id" />
                </div>
            </div>
        </div>

        <KaderisasiMateriModal v-if="!serverMode" :open="materialModalOpen" :program-id="id" @close="materialModalOpen = false" />
        <KaderisasiMateriServerModal v-if="serverMode" :open="materialServerOpen" :event-id="id" :options="materialOptions" :assigned="assignedMaterialIds" @close="materialServerOpen = false" />
        <KaderisasiPredikatServerModal v-if="serverMode" :open="predikatOpen" :event-id="id" :bands="event?.band_settings ?? []" @close="predikatOpen = false" />

        <BaseModal :open="!!nilaiEditing" :title="`Nilai ${nilaiEditing?.name ?? 'Peserta'}`" subtitle="Isi semua komponen setiap materi, atau kosongkan semuanya untuk menghapus nilai materi itu." @close="nilaiEditing = null">
            <form class="space-y-4 p-5" @submit.prevent="saveNilai">
                <p v-if="nilaiError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ nilaiError }}</p>
                <fieldset v-for="assignment in assignments" :key="assignment.id" class="min-w-0 space-y-3 rounded-xl border border-line bg-elevated/40 p-3">
                    <legend class="px-1 text-xs font-semibold">{{ assignment.snapshot.kode }} · {{ assignment.snapshot.nama }}</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div v-for="component in assignment.snapshot.components" :key="component.key">
                            <label :for="`nilai-${assignment.id}-${component.key}`" class="label">{{ component.label }} <span class="font-normal text-muted">· bobot {{ component.weight }}%</span></label>
                            <input :id="`nilai-${assignment.id}-${component.key}`" v-model="nilaiDraft[assignment.id][component.key]" type="number" min="0" :max="component.maxScore" step="0.01" class="input min-h-11" />
                        </div>
                    </div>
                </fieldset>
                <div class="flex justify-end gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" @click="nilaiEditing = null">Batal</button>
                    <button type="submit" class="btn-primary min-h-11">Simpan Nilai</button>
                </div>
            </form>
        </BaseModal>

        <ConfirmModal
            :open="deleting"
            title="Hapus event?"
            :message="serverMode ? `Event “${title}” beserta peserta, materi, dan nilainya akan dihapus permanen.` : `Event “${title}” beserta peserta, materi event, nilai, tim, dan berkasnya akan dihapus dari sesi ini. Akun anggota dan pengaturan global tetap tersimpan.`"
            confirm-label="Hapus event"
            @close="deleting = false"
            @confirm="confirmDelete"
        />
    </div>

    <div v-else class="card p-10 text-center">
        <i class="ph-light ph-graduation-cap mx-auto block text-4xl text-muted" aria-hidden="true"></i>
        <h2 class="mt-3 text-lg font-bold">Event tidak ditemukan</h2>
        <p class="mt-1 text-sm text-muted">Data event mungkin sudah dihapus.</p>
        <Link href="/dashboard/kaderisasi" class="btn-primary mt-5">Kembali ke daftar event</Link>
    </div>
</template>
