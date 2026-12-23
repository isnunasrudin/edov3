<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import LevelBadge from './LevelBadge.vue';
import OrgBadge from './OrgBadge.vue';
import ConfirmModal from './ConfirmModal.vue';
import MasaKhidmatFormModal from './MasaKhidmatFormModal.vue';
import PimpinanBiodataForm from './PimpinanBiodataForm.vue';
import PimpinanKeanggotaanFormModal from './PimpinanKeanggotaanFormModal.vue';
import StatusBadge from './StatusBadge.vue';
import Pagination from './Pagination.vue';
import { showToast } from '@/composables/useToast';
import { formatDate } from '@/utils/format';

const props = defineProps({ unit: { type: Object, required: true } });

const page = usePage();
const tab = ref(new URLSearchParams(page.url.split('?')[1] ?? '').get('tab') === 'periode' ? 'periode' : 'profil');
const editOpen = ref(false);
const periodOpen = ref(false);
const periodEditing = ref(null);
const periodToDelete = ref(null);
const periodToActivate = ref(null);
const attachOpen = ref(false);
const attachErrors = ref({});
const membershipToDetach = ref(null);
const periodLabel = computed(() => (props.unit.org === 'IPPNU' ? 'Masa Bakti' : 'Masa Khidmat'));
const tabs = [
    { key: 'profil', label: 'Profil' },
    { key: 'periode', label: 'Periode' },
    { key: 'keanggotaan', label: 'Keanggotaan' },
    { key: 'pengkaderan', label: 'Pengkaderan' },
];

const membershipPage = ref(1);
const eventPage = ref(1);
const pageSize = 8;
const selectedTermId = ref(props.unit.selected_term_id ?? '');

const memberships = computed(() => {
    if (!selectedTermId.value) return [];

    return (props.unit.memberships ?? []).filter((row) => row.term_id === selectedTermId.value);
});
const membershipPages = computed(() => Math.max(1, Math.ceil(memberships.value.length / pageSize)));
const membershipRows = computed(() => memberships.value.slice((membershipPage.value - 1) * pageSize, membershipPage.value * pageSize));
const events = computed(() => props.unit.events);
const eventPages = computed(() => Math.max(1, Math.ceil(events.value.length / pageSize)));
const eventRows = computed(() => events.value.slice((eventPage.value - 1) * pageSize, eventPage.value * pageSize));
const channelEntries = computed(() => Object.entries(props.unit.channels ?? {}).filter(([, value]) => String(value ?? '').trim() !== ''));

function handleSaved() {
    editOpen.value = false;
    showToast('Informasi pimpinan disimpan.');
}

const applicationBusy = ref(false);

function startApplication(row, kind) {
    if (applicationBusy.value) return;
    applicationBusy.value = true;
    router.post(row.application_start_url, { kind }, {
        onError: (errors) => showToast(errors.kind ?? 'Pengajuan tidak dapat dibuka.', 'error'),
        onFinish: () => { applicationBusy.value = false; },
    });
}

function openPeriod(row = null) {
    periodEditing.value = row;
    periodOpen.value = true;
}

function periodSaved(message = '') {
    periodOpen.value = false;
    periodEditing.value = null;
    if (message) showToast(message);
}

function requestDeletePeriod(row) {
    periodOpen.value = false;
    periodEditing.value = null;
    periodToDelete.value = row;
}

function deletePeriod() {
    const row = periodToDelete.value;
    if (!row) return;

    router.delete(`/sh3d0w/pimpinan/${props.unit.id}/periode/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            periodToDelete.value = null;
            showToast('Periode dihapus.');
        },
        onError: (errors) => {
            periodToDelete.value = null;
            showToast(errors.periode ?? 'Periode gagal dihapus.', 'error');
        },
    });
}

function activatePeriod() {
    const row = periodToActivate.value;
    if (!row) return;

    router.post(`/sh3d0w/pimpinan/${props.unit.id}/periode/${row.id}/aktifkan`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            periodToActivate.value = null;
            showToast('Periode diaktifkan.');
        },
        onError: (errors) => {
            periodToActivate.value = null;
            showToast(errors.periode ?? 'Periode gagal diaktifkan.', 'error');
        },
    });
}

function openAttach() {
    attachErrors.value = {};
    attachOpen.value = true;
}

function closeAttach() {
    attachOpen.value = false;
    attachErrors.value = {};
}

function selectMembershipPeriod(termId) {
    if (!termId || termId === selectedTermId.value) return;

    selectedTermId.value = termId;
    membershipPage.value = 1;
    router.get(`/sh3d0w/pimpinan/${props.unit.id}`, { periode: termId }, {
        only: ['unit'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function attachMembership(payload) {
    router.post(`/sh3d0w/pimpinan/${props.unit.id}/keanggotaan`, payload, {
        preserveScroll: true,
        onSuccess: () => {
            attachOpen.value = false;
            attachErrors.value = {};
            showToast('Anggota berhasil di-attach.');

            if (payload.leadership_term_id !== selectedTermId.value) {
                selectMembershipPeriod(payload.leadership_term_id);
            }
        },
        onError: (errors) => {
            attachErrors.value = errors;
            showToast(errors.member_id
                ?? errors.leadership_term_id
                ?? errors.position_type_id
                ?? errors.status
                ?? 'Anggota gagal di-attach.', 'error');
        },
    });
}

function detachMembership() {
    const row = membershipToDetach.value;
    if (!row) return;

    router.delete(`/sh3d0w/pimpinan/${props.unit.id}/keanggotaan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            membershipToDetach.value = null;
            showToast('Keanggotaan berhasil di-detach.');
        },
        onError: (errors) => {
            membershipToDetach.value = null;
            showToast(errors.membership ?? 'Keanggotaan gagal di-detach.', 'error');
        },
    });
}

watch(membershipPages, (value) => { if (membershipPage.value > value) membershipPage.value = value; });
watch(() => props.unit.selected_term_id, (value) => { selectedTermId.value = value ?? ''; });
watch(eventPages, (value) => { if (eventPage.value > value) eventPage.value = value; });
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/sh3d0w/pimpinan" class="btn-ghost btn-sm min-h-11"><i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i> Kembali</Link>
        </div>

        <section class="card cover-gradient mt-4 overflow-hidden p-6 text-white sm:p-8">
            <div class="flex flex-wrap items-center gap-3">
                <img v-if="unit.logo_url" :src="unit.logo_url" alt="" class="size-14 rounded-xl bg-white object-contain p-1" />
                <LevelBadge :level="unit.level" />
                <OrgBadge :org="unit.org" />
            </div>
            <h1 class="mt-3 break-words text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ unit.name }}</h1>
            <p class="mt-1 text-xs text-white/75">{{ unit.region ?? 'Wilayah belum diisi' }}<span v-if="unit.parent"> · Induk {{ unit.parent }}</span></p>
        </section>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-wrap gap-1 border-b border-line px-3 py-2">
                <button v-for="item in tabs" :key="item.key" :class="['rounded-lg px-3 py-2 text-xs font-semibold transition', tab === item.key ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-elevated']" :aria-pressed="tab === item.key" @click="tab = item.key">{{ item.label }}</button>
            </div>
            <div class="p-4 sm:p-6">
                <div v-if="tab === 'profil'">
                    <PimpinanBiodataForm
                        v-if="editOpen"
                        :unit="unit"
                        @saved="handleSaved"
                        @cancel="editOpen = false"
                    />
                    <template v-else>
                        <div v-if="unit.can_manage" class="mb-4 flex justify-end">
                            <button type="button" class="btn-secondary min-h-10" @click="editOpen = true">Edit Informasi</button>
                        </div>
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Nama</dt><dd class="mt-1 text-sm font-semibold">{{ unit.name }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Banom</dt><dd class="mt-1 text-sm font-semibold">{{ unit.org }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Tingkat</dt><dd class="mt-1 text-sm font-semibold">{{ unit.level }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Wilayah</dt><dd class="mt-1 text-sm font-semibold">{{ unit.region ?? '—' }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pimpinan induk</dt><dd class="mt-1 text-sm font-semibold">{{ unit.parent ?? '—' }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Sekretariat</dt><dd class="mt-1 text-sm font-semibold">{{ unit.secretariat ?? '—' }}</dd></div>
                        </dl>
                        <dl v-if="channelEntries.length" class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                            <div v-for="[key, value] in channelEntries" :key="key">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">{{ key }}</dt>
                                <dd class="mt-1 break-words text-sm">{{ value }}</dd>
                            </div>
                        </dl>
                    </template>
                </div>

                <div v-else-if="tab === 'periode'">
                    <div v-if="unit.can_manage" class="mb-3 flex justify-end">
                        <button type="button" class="btn-add min-h-10" @click="openPeriod()">
                            <i class="ph-light ph-plus" aria-hidden="true"></i> Tambah {{ periodLabel }}
                        </button>
                    </div>
                    <div v-if="unit.terms.length" class="overflow-x-auto">
                        <table class="tbl min-w-[760px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Periode</th><th class="th">Ketua</th><th class="th">Sekretaris</th><th class="th">Pengurus</th><th class="th">Status</th><th v-if="unit.can_manage" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in unit.terms" :key="row.id">
                                    <td class="td text-xs">
                                        <p>{{ formatDate(row.start) }} – {{ formatDate(row.end) }}</p>
                                        <p v-if="row.term_number" class="mt-0.5 text-[11px] text-muted">Kepengurusan ke-{{ row.term_number }}</p>
                                        <p v-if="row.approval_letter_number" class="mt-0.5 text-[11px] text-muted">{{ row.approval_letter_number }}</p>
                                        <a v-if="row.approval_letter_url" :href="row.approval_letter_url" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-flex text-[11px] font-semibold text-brand hover:underline">
                                            Surat Pengesahan
                                        </a>
                                        <div v-if="row.application_start_url" class="mt-2 flex flex-wrap items-center gap-2">
                                            <Link v-for="application in row.applications" :key="application.kind" :href="application.url" class="text-xs font-semibold text-brand hover:underline">
                                                {{ application.kind === 'RECOMMENDATION' ? 'Lihat Rekomendasi' : 'Lihat Pengesahan' }}
                                            </Link>
                                            <button v-if="['pr', 'pk'].includes(row.unit_level) && !row.applications.some(app => app.kind === 'RECOMMENDATION' && app.status !== 'REJECTED')" type="button" class="btn-secondary btn-sm" :disabled="applicationBusy" @click="startApplication(row, 'RECOMMENDATION')">Minta Rekomendasi</button>
                                            <button v-if="['pac', 'pr', 'pk'].includes(row.unit_level) && !row.approval_letter_number && !row.approval_letter_url && !row.applications.some(app => app.kind === 'RATIFICATION' && app.status !== 'REJECTED')" type="button" class="btn-secondary btn-sm" :disabled="applicationBusy" @click="startApplication(row, 'RATIFICATION')">Ajukan Pengesahan</button>
                                        </div>
                                    </td>
                                    <td class="td text-xs">{{ row.ketua ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.sekretaris ?? '—' }}</td>
                                    <td class="td text-xs tabular-nums">{{ row.members }}</td>
                                    <td class="td"><StatusBadge :status="row.active ? 'Aktif' : 'Berakhir'" /></td>
                                    <td v-if="unit.can_manage" class="td">
                                        <div class="flex justify-end gap-1">
                                            <button v-if="!row.active" type="button" class="btn-secondary btn-sm min-h-10" @click="periodToActivate = row">Aktifkan</button>
                                            <button type="button" class="icon-btn-sm h-10 w-10" :aria-label="`Ubah periode ${row.start ?? ''}`" title="Ubah periode" @click="openPeriod(row)">
                                                <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" :aria-label="`Hapus periode ${row.start ?? ''}`" title="Hapus periode" @click="periodToDelete = row">
                                                <i class="ph-light ph-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada periode kepengurusan.</p>
                </div>

                <div v-else-if="tab === 'keanggotaan'">
                    <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="w-full sm:max-w-xs">
                            <label for="pimpinan-keanggotaan-filter-periode" class="label">Periode</label>
                            <select
                                id="pimpinan-keanggotaan-filter-periode"
                                :value="selectedTermId"
                                class="select min-h-11"
                                :disabled="!unit.terms.length"
                                @change="selectMembershipPeriod($event.target.value)"
                            >
                                <option value="" disabled>Pilih periode</option>
                                <option v-for="term in unit.terms" :key="term.id" :value="term.id">
                                    {{ formatDate(term.start) }} – {{ formatDate(term.end) }}{{ term.active ? ' (Aktif)' : '' }}
                                </option>
                            </select>
                        </div>
                        <button v-if="unit.can_manage" type="button" class="btn-add min-h-10" :disabled="!unit.terms.length" @click="openAttach">
                            <i class="ph-light ph-plus" aria-hidden="true"></i> Attach Anggota
                        </button>
                    </div>
                    <p v-if="unit.can_manage && !unit.terms.length" class="mb-3 rounded-xl bg-accent-soft p-3 text-xs text-accent">
                        Tambahkan periode terlebih dahulu sebelum attach anggota.
                    </p>
                    <div v-if="selectedTermId && membershipRows.length" class="overflow-x-auto">
                        <table class="tbl min-w-[700px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Nama</th><th class="th">Jabatan</th><th class="th">Periode</th><th class="th">Status</th><th v-if="unit.can_manage" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in membershipRows" :key="row.id">
                                    <td class="td text-xs font-semibold">{{ row.member ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.position ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.period }}</td>
                                    <td class="td"><StatusBadge :status="row.status === 'OK' ? 'Aktif' : (row.status === 'ALUMNI' ? 'Alumni' : 'Menunggu')" /></td>
                                    <td v-if="unit.can_manage" class="td">
                                        <div class="flex justify-end">
                                            <button type="button" class="btn-ghost btn-sm min-h-10 whitespace-nowrap text-danger" @click="membershipToDetach = row">Detach</button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else-if="!selectedTermId" class="text-xs text-muted">Pilih periode terlebih dahulu untuk menampilkan keanggotaan.</p>
                    <p v-else class="text-xs text-muted">Belum ada pengurus pada periode ini.</p>
                    <div v-if="memberships.length > pageSize" class="mt-3 flex justify-end">
                        <Pagination v-model:page="membershipPage" :pages="membershipPages" />
                    </div>
                </div>

                <div v-else-if="tab === 'pengkaderan'">
                    <div v-if="eventRows.length" class="overflow-x-auto">
                        <table class="tbl min-w-[560px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Lokasi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in eventRows" :key="row.id">
                                    <td class="td text-sm font-semibold"><Link :href="`/sh3d0w/kaderisasi/${row.id}`" class="hover:text-brand">{{ row.code }}</Link><span class="block text-[11px] font-normal text-muted">{{ row.name }}</span></td>
                                    <td class="td text-xs">{{ formatDate(row.start_date) }}</td>
                                    <td class="td text-xs">{{ row.location }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada kegiatan yang diselenggarakan.</p>
                    <div v-if="events.length > pageSize" class="mt-3 flex justify-end">
                        <Pagination v-model:page="eventPage" :pages="eventPages" />
                    </div>
                </div>
            </div>
        </div>

        <MasaKhidmatFormModal
            v-if="unit.can_manage"
            :open="periodOpen"
            :item="periodEditing"
            :pimpinan-id="unit.id"
            :label="periodLabel"
            @close="periodOpen = false"
            @saved="periodSaved"
            @delete="requestDeletePeriod"
        />

        <PimpinanKeanggotaanFormModal
            v-if="unit.can_manage"
            :open="attachOpen"
            :unit="unit"
            :errors="attachErrors"
            @close="closeAttach"
            @submit="attachMembership"
        />

        <ConfirmModal
            :open="!!periodToActivate"
            title="Aktifkan periode?"
            :message="`Aktifkan periode ${periodToActivate ? `${periodToActivate.start ?? ''} – ${periodToActivate.end ?? ''}` : ''}? Keanggotaan pada periode lain yang lebih lama akan menjadi ALUMNI.`"
            confirm-label="Aktifkan"
            @close="periodToActivate = null"
            @confirm="activatePeriod"
        />

        <ConfirmModal
            :open="!!periodToDelete"
            title="Hapus periode?"
            message="Data periode akan dihapus. Periode yang masih memiliki anggota tidak dapat dihapus."
            confirm-label="Hapus"
            @close="periodToDelete = null"
            @confirm="deletePeriod"
        />

        <ConfirmModal
            :open="!!membershipToDetach"
            title="Detach keanggotaan?"
            :message="`Lepas ${membershipToDetach?.member ?? 'anggota ini'} dari jabatan ${membershipToDetach?.position ?? '—'} pada periode ${membershipToDetach?.period ?? '—'}?`"
            confirm-label="Detach"
            @close="membershipToDetach = null"
            @confirm="detachMembership"
        />
    </div>
</template>
