<script setup>
import { computed, ref } from 'vue';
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
import KaderisasiPredikatModal from '@/Components/KaderisasiPredikatModal.vue';
import KaderisasiSertifikat from '@/Components/KaderisasiSertifikat.vue';
import KaderisasiTim from '@/Components/KaderisasiTim.vue';
import KaderisasiMateriModal from '@/Components/KaderisasiMateriModal.vue';
import KaderisasiAdministrasi from '@/Components/KaderisasiAdministrasi.vue';
import { useQueryTab } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { formatLongDate } from '@/utils/format';
import { deriveEventStatus, judulKegiatan, labelTipeEvent, registrationLabel } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    id: { type: String, required: true },
    event: { type: Object, required: true },
    organizerIds: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    participants: { type: Array, default: () => [] },
    assignments: { type: Array, default: () => [] },
    scores: { type: Array, default: () => [] },
    materialOptions: { type: Array, default: () => [] },
    additionalMaterialOptions: { type: Array, default: () => [] },
    assignedMaterialIds: { type: Array, default: () => [] },
    additionalMaterialIds: { type: Array, default: () => [] },
    checklist: { type: Array, default: () => [] },
    attachments: { type: Array, default: () => [] },
    banoms: { type: Array, default: () => [] },
    staff: { type: Array, default: () => [] },
    memberOptions: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const id = computed(() => props.id);

const item = computed(() => ({
    id: props.event.id,
    nama: props.event.code,
    fullname: props.event.name,
    type: props.event.type,
    tanggal: props.event.start_date,
    startTime: props.event.start_time ?? '',
    durasi: props.event.duration_days,
    lokasi: props.event.location,
    pelaksana: props.event.organizers?.length
        ? props.event.organizers.join(' & ')
        : (props.event.external_organizer_name ?? '—'),
    externalPelaksana: props.event.external_organizer_name,
    registrationFrom: props.event.registration_start_date,
    registrationUntil: props.event.registration_end_date,
    registrationForced: props.event.force_registration_open,
    kuotaInternal: props.event.quotas?.internal?.limit ?? null,
    kuotaExternal: props.event.quotas?.external?.limit ?? null,
    organizerIds: [...props.organizerIds],
    updated_at: props.event.updated_at ?? props.event.id,
}));

const tabs = [
    { key: 'kegiatan', label: 'Kegiatan' },
    { key: 'peserta', label: 'Peserta' },
    { key: 'materi', label: 'Materi' },
    { key: 'nilai', label: 'Nilai' },
    { key: 'administrasi', label: 'Administrasi' },
    { key: 'sertifikat', label: 'Sertifikat' },
    { key: 'pengaturan', label: 'Pengaturan Event' },
];
const { tab, setTab } = useQueryTab(tabs);

const deleting = ref(false);
const materiOpen = ref(false);
const predikatOpen = ref(false);
const nilaiEditing = ref(null);
const nilaiError = ref('');
const nilaiDraft = ref({});
const eventError = ref('');
const eventEditing = ref(false);
const removingMaterial = ref(null);

const assignments = computed(() => props.assignments.map((row) => ({
    id: row.id,
    material_id: row.material_id,
    order: row.order,
    is_required: Boolean(row.is_required ?? row.snapshot?.is_required),
    snapshot: {
        kode: row.snapshot.code,
        nama: row.snapshot.name,
        nameByGender: row.snapshot.names_by_gender,
        components: row.snapshot.components,
    },
})));
const requiredAssignments = computed(() => assignments.value.filter((row) => row.is_required));
const additionalAssignments = computed(() => assignments.value.filter((row) => !row.is_required));
const additionalAssignedIds = computed(() => (props.additionalMaterialIds.length
    ? props.additionalMaterialIds
    : additionalAssignments.value.map((row) => row.material_id)));

const counts = computed(() => ({
    peserta: props.participants.length,
    materi: assignments.value.length,
    administrasi: props.attachments.length,
    sertifikat: props.participants.filter((row) => row.certificate).length,
}));

const quotas = computed(() => props.event.quotas);
const title = computed(() => judulKegiatan(item.value));

const nilaiRows = computed(() => {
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

function simpanEvent(payload) {
    eventError.value = '';

    router.patch(`/sh3d0w/kaderisasi/${id.value}`, payload, {
        preserveScroll: true,
        onSuccess: () => {
            eventEditing.value = false;
            showToast('Data event diperbarui.', 'success');
        },
        onError: (errors) => {
            eventError.value = errors.organizer_ids ?? errors.start_date ?? errors.duration_days
                ?? errors.location ?? errors.registration_end_date ?? errors.training_type_code
                ?? errors.name ?? errors.external_organizer_name ?? errors.form
                ?? 'Event gagal disimpan.';
        },
    });
}

function hitungUlang() {
    router.put(`/sh3d0w/kaderisasi/${id.value}/predikat`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Predikat event dihitung ulang.', 'success'),
        onError: () => showToast('Predikat gagal dihitung ulang.', 'error'),
    });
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

    router.put(`/sh3d0w/kaderisasi/${id.value}/nilai/${nilaiEditing.value.id}`, { scores }, {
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

function confirmDelete() {
    router.delete(`/sh3d0w/kaderisasi/${id.value}`, {
        onSuccess: () => {
            deleting.value = false;
            showToast('Event pengkaderan berhasil dihapus.', 'success');
            router.visit('/sh3d0w/kaderisasi');
        },
        onError: () => {
            deleting.value = false;
            showToast('Event tidak dapat dihapus.', 'error');
        },
    });
}

function removeAdditionalMaterial() {
    const row = removingMaterial.value;
    if (!row) return;

    router.delete(`/sh3d0w/kaderisasi/${id.value}/materi/tambahan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            removingMaterial.value = null;
            showToast('Materi tambahan dilepas.');
        },
        onError: (errors) => {
            removingMaterial.value = null;
            showToast(errors.material ?? 'Materi tambahan gagal dilepas.', 'error');
        },
    });
}
</script>

<template>
    <Head :title="`${title} · EDO v2`" />

    <div>
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/sh3d0w/kaderisasi" class="btn-ghost btn-sm min-h-11">
                <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                Kembali
            </Link>
            <h1 class="text-sm font-semibold md:hidden">Detail Kaderisasi</h1>
            <span class="hidden truncate text-xs text-muted md:inline">Detail event pengkaderan</span>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="relative cover-gradient p-6 text-white sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>

                <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center">
                    <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-white ring-1 ring-white/15">
                        <KaderisasiLogo :logo="null"><i class="ph-light ph-graduation-cap text-3xl" aria-hidden="true"></i></KaderisasiLogo>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-white/80">{{ labelTipeEvent(item) }}</span>
                            <StatusBadge :status="deriveEventStatus(item)" />
                        </div>
                        <h2 class="mt-2 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ title }}</h2>
                        <p class="mt-1 text-xs text-white/75">{{ item.pelaksana }} · {{ formatLongDate(item.tanggal) }}{{ item.startTime ? ` · ${item.startTime}` : '' }} · {{ item.durasi }} hari</p>
                    </div>

                    <div class="w-full shrink-0 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm sm:w-80">
                        <p class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/60">
                            <i class="ph-light ph-link text-sm" aria-hidden="true"></i>
                            Pendaftaran
                        </p>
                        <p class="mt-2 text-xs font-semibold text-white">{{ registrationLabel(item) }}</p>
                        <p class="mt-2 text-[11px] text-white/75">Kelola pendaftaran dan peserta lewat tab Peserta.</p>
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

        <div class="mt-4 card overflow-hidden">
            <DetailTabBar :tabs="tabs" :active="tab" label="Detail event pengkaderan" @change="setTab">
                <template #default="{ item: itemTab }"><span v-if="counts[itemTab.key] !== undefined" class="rounded-md bg-elevated px-1.5 py-0.5 font-mono text-[10px] text-muted">{{ counts[itemTab.key] }}</span></template>
            </DetailTabBar>

            <div class="p-5 sm:p-6">
                <div v-show="tab === 'kegiatan'" id="panel-kegiatan" role="tabpanel" aria-labelledby="tab-kegiatan" tabindex="0">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Kegiatan &amp; Pendaftaran</h2>
                            <p class="mt-1 text-xs text-muted">{{ eventEditing ? 'Perbarui event, pelaksana, dan pengaturan pendaftaran.' : 'Ringkasan informasi kegiatan dan pendaftaran event.' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button v-if="canManage && !eventEditing" type="button" class="btn-secondary min-h-11" @click="eventEditing = true">
                                <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                Edit Kegiatan
                            </button>
                            <button v-if="canManage" type="button" class="btn-secondary min-h-11 text-danger" @click="deleting = true">
                                <i class="ph-light ph-trash" aria-hidden="true"></i>
                                Hapus Event
                            </button>
                        </div>
                    </div>

                    <div v-if="eventEditing" class="rounded-xl border border-line bg-elevated/30 p-4 sm:p-5">
                        <KaderisasiEventForm
                            :item="item"
                            :units="units"
                            :submit-error="eventError"
                            :cancelable="true"
                            @submit="simpanEvent"
                            @cancel="eventEditing = false"
                        />
                    </div>

                    <dl v-else class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jenis Pengkaderan</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ item.nama }} · {{ labelTipeEvent(item) }}</dd>
                        </div>
                        <div class="rounded-xl border border-line p-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Penyelenggara</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ item.pelaksana }}</dd>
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
                </div>

                <div v-show="tab === 'peserta'" id="panel-peserta" role="tabpanel" aria-labelledby="tab-peserta" tabindex="0">
                    <KaderisasiPeserta :event-id="id" :participants="participants" :can-manage="canManage" />
                </div>

                <div v-show="tab === 'materi'" id="panel-materi" role="tabpanel" aria-labelledby="tab-materi" tabindex="0" class="space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Materi Kegiatan</h2>
                            <p class="mt-1 text-xs text-muted">Materi wajib mengikuti jenis pengkaderan; materi tambahan ditambahkan manual untuk event ini.</p>
                        </div>
                        <button v-if="canManage" type="button" class="btn-add min-h-11" @click="materiOpen = true">
                            <i class="ph-light ph-plus" aria-hidden="true"></i>
                            Tambah Materi Tambahan
                        </button>
                    </div>

                    <section class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-muted">Materi Wajib</h3>
                            <span class="badge bg-brand-soft text-brand">{{ requiredAssignments.length }} materi</span>
                        </div>
                        <ol v-if="requiredAssignments.length" class="divide-y divide-line rounded-xl border border-line">
                            <li v-for="assignment in requiredAssignments" :key="assignment.id" class="flex items-start gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold">{{ assignment.order }}. {{ assignment.snapshot.nama }}</p>
                                    <p class="mt-1 text-[11px] text-muted">{{ assignment.snapshot.kode }} · {{ assignment.snapshot.components.map((part) => `${part.label} ${part.weight}%`).join(' · ') }}</p>
                                </div>
                                <span class="badge shrink-0 bg-brand-soft text-brand">Wajib</span>
                            </li>
                        </ol>
                        <p v-else class="rounded-xl border border-dashed border-line px-4 py-4 text-xs text-muted">Belum ada materi wajib untuk jenis pengkaderan ini.</p>
                    </section>

                    <section class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-muted">Materi Tambahan</h3>
                            <span class="badge border border-line bg-elevated text-muted">{{ additionalAssignments.length }} materi</span>
                        </div>
                        <ol v-if="additionalAssignments.length" class="divide-y divide-line rounded-xl border border-line">
                            <li v-for="assignment in additionalAssignments" :key="assignment.id" class="flex items-start gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold">{{ assignment.order }}. {{ assignment.snapshot.nama }}</p>
                                    <p class="mt-1 text-[11px] text-muted">{{ assignment.snapshot.kode }} · {{ assignment.snapshot.components.map((part) => `${part.label} ${part.weight}%`).join(' · ') }}</p>
                                </div>
                                <button v-if="canManage" type="button" class="icon-btn-sm h-10 w-10 shrink-0 hover:text-danger" :aria-label="`Lepas ${assignment.snapshot.nama}`" title="Lepas materi tambahan" @click="removingMaterial = assignment">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </li>
                        </ol>
                        <p v-else class="rounded-xl border border-dashed border-line px-4 py-4 text-xs text-muted">Belum ada materi tambahan pada event ini. Tambahkan manual jika diperlukan.</p>
                    </section>
                </div>

                <div v-show="tab === 'nilai'" id="panel-nilai" role="tabpanel" aria-labelledby="tab-nilai" tabindex="0" class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Penilaian Peserta</h2>
                            <p v-if="assignments.length" class="mt-1 text-xs text-muted">Nilai akhir adalah rata-rata materi setelah seluruh materi memiliki nilai.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button v-if="canManage" type="button" class="btn-secondary min-h-11" @click="predikatOpen = true">Atur Predikat</button>
                            <button v-if="canManage" type="button" class="btn-secondary min-h-11" @click="hitungUlang">Hitung Ulang Predikat</button>
                        </div>
                    </div>

                    <div v-if="assignments.length" class="overflow-x-auto">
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
                                <tr v-for="row in nilaiRows" :key="row.id">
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
                                <tr v-if="!nilaiRows.length">
                                    <td :colspan="assignments.length + 3 + (canManage ? 1 : 0)" class="td text-center text-xs text-muted">Belum ada peserta berstatus Disetujui.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else icon="ph-lock-key" title="Penilaian belum tersedia" description="Tugaskan materi pada tab Materi sebelum mengisi nilai peserta." />
                </div>

                <div v-show="tab === 'administrasi'" id="panel-administrasi" role="tabpanel" aria-labelledby="tab-administrasi" tabindex="0">
                    <KaderisasiAdministrasi :event-id="id" :checklist="checklist" :attachments="attachments" :can-manage="canManage" />
                </div>

                <div v-show="tab === 'sertifikat'" id="panel-sertifikat" role="tabpanel" aria-labelledby="tab-sertifikat" tabindex="0">
                    <KaderisasiSertifikat :event-id="id" :participants="participants" :banoms="banoms" :can-manage="canManage" />
                </div>

                <div v-show="tab === 'pengaturan'" id="panel-pengaturan" role="tabpanel" aria-labelledby="tab-pengaturan" tabindex="0">
                    <KaderisasiTim :event-id="id" :staff="staff" :member-options="memberOptions" :can-manage="canManage" />
                </div>
            </div>
        </div>

        <KaderisasiMateriModal :open="materiOpen" :event-id="id" :options="additionalMaterialOptions" :assigned="additionalAssignedIds" @close="materiOpen = false" />
        <KaderisasiPredikatModal :open="predikatOpen" :event-id="id" :bands="event.band_settings ?? []" @close="predikatOpen = false" />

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
            :message="`Event “${title}” beserta peserta, materi, dan nilainya akan dihapus permanen.`"
            confirm-label="Hapus event"
            @close="deleting = false"
            @confirm="confirmDelete"
        />

        <ConfirmModal
            :open="!!removingMaterial"
            title="Lepas materi tambahan?"
            :message="`Materi “${removingMaterial?.snapshot?.nama ?? ''}” akan dilepas dari event ini. Materi yang sudah memiliki nilai tidak dapat dilepas.`"
            confirm-label="Lepas materi"
            @close="removingMaterial = null"
            @confirm="removeAdditionalMaterial"
        />
    </div>
</template>
