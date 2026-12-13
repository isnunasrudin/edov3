<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AnggotaBiodataForm from '@/Components/AnggotaBiodataForm.vue';
import AnggotaKontak from '@/Components/AnggotaKontak.vue';
import AnggotaPendidikan from '@/Components/AnggotaPendidikan.vue';
import AnggotaPengkaderan from '@/Components/AnggotaPengkaderan.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import KeanggotaanFormModal from '@/Components/KeanggotaanFormModal.vue';
import AnggotaProfilServer from '@/Components/AnggotaProfilServer.vue';
import { anggotaById, dashboard, detachJabatan, jenisJabatanById, pendidikanAnggota, periodeById, pimpinanById, ringkasanAnggota } from '@/stores/dashboard';
import { useQueryTab } from '@/composables/usePageQuery';
import { initials } from '@/utils/format';
import { labelPeriode, labelStatusKeanggotaan, rentangPeriode } from '@/utils/pimpinan';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    id: { type: String, default: null },
    // Profil server; null berarti halaman memakai store prototipe.
    profile: { type: Object, default: null },
});
const item = computed(() => anggotaById(props.id));
const id = computed(() => item.value?.id ?? null);
const ringkasan = computed(() => item.value ? ringkasanAnggota(item.value) : null);
const nickname = computed(() => item.value?.nama.split(/\s+/)[0] ?? '');
const pageTitle = 'Detail Anggota';

const tabs = [
    { key: 'biodata', label: 'Biodata', icon: 'ph-user' },
    { key: 'pendidikan', label: 'Pendidikan', icon: 'ph-student' },
    { key: 'keanggotaan', label: 'Keanggotaan', icon: 'ph-users-three' },
    { key: 'pengkaderan', label: 'Pengkaderan', icon: 'ph-graduation-cap' },
    { key: 'kta', label: 'KTA', icon: 'ph-identification-badge' },
];
const { tab, setTab } = useQueryTab(tabs, { jabatan: 'keanggotaan', pimpinan: 'keanggotaan' });

const membershipOpen = ref(false);
const editingMembership = ref(null);
const deletingMembership = ref(null);

watch(id, () => {
    membershipOpen.value = false;
    editingMembership.value = null;
    deletingMembership.value = null;
});

function openCreateMembership() {
    editingMembership.value = null;
    membershipOpen.value = true;
}

function openEditMembership(position) {
    editingMembership.value =
        dashboard.jabatan.find((row) => row.id === position.id) ?? position;
    membershipOpen.value = true;
}

function onMembershipSaved({ item: saved, mode }) {
    membershipOpen.value = false;
    editingMembership.value = null;

    const pimpinan = pimpinanById(saved.pimpinanId);

    showToast(
        mode === 'attached'
            ? `Keanggotaan pada ${pimpinan?.nama ?? 'pimpinan'} menunggu konfirmasi.`
            : 'Jabatan keanggotaan berhasil diperbarui.',
    );
}

function confirmDeleteMembership() {
    if (!deletingMembership.value) return;

    const pimpinan = pimpinanById(deletingMembership.value.pimpinanId);
    const detachingId = deletingMembership.value.id;
    deletingMembership.value = null;
    if (!detachJabatan(detachingId)) {
        showToast('Keanggotaan tidak dapat dilepas.', 'error');
        return;
    }
    showToast(`Keanggotaan pada ${pimpinan?.nama ?? 'pimpinan'} dilepas.`);
}

const education = computed(() => pendidikanAnggota(id.value));

const positions = computed(() =>
    dashboard.jabatan
        .filter((row) => row.anggotaId === id.value)
        .map((row) => ({
            ...row,
            pimpinan: pimpinanById(row.pimpinanId),
            periode: periodeById(row.periodeId),
            role: jenisJabatanById(row.roleId),
        })),
);

const pimpinanCount = computed(() => new Set(positions.value.filter((row) => row.pimpinan).map((row) => row.pimpinanId)).size);

</script>

<template>
    <Head :title="`${item?.nama ?? pageTitle} · EDO v2`" />
    <AnggotaProfilServer v-if="profile" :profile="profile" />
    <template v-else>

    <div v-if="item" :key="item.id">
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/dashboard/anggota" class="btn-ghost btn-sm min-h-11">
                <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                Kembali
            </Link>
            <p class="text-sm font-semibold md:text-xs md:text-muted">{{ pageTitle }}</p>
        </div>

        <!-- Hero -->
        <div class="card mt-4 overflow-hidden">
            <div class="relative cover-gradient p-6 text-white sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>

                <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center">
                    <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 font-mono text-xl font-bold text-white ring-1 ring-white/15">
                        <img v-if="item.picture" :src="item.picture" alt="" class="h-full w-full object-cover" />
                        <template v-else>{{ initials(item.nama) }}</template>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <OrgBadge v-if="ringkasan.banom" :org="ringkasan.banom" />
                        </div>
                        <h2 class="mt-2 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ item.nama }}</h2>
                        <p class="mt-1 text-xs text-white/75">
                            {{ nickname }} · {{ ringkasan.nia ?? 'Belum ada NIA' }}<span v-if="ringkasan.kecamatan"> · {{ ringkasan.kecamatan.nama }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4">
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pendidikan</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ education.length }}</p>
                </div>
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jabatan</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ positions.length }}</p>
                </div>
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pimpinan</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ pimpinanCount }}</p>
                </div>
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Tahun masuk</p>
                    <p class="mt-1 font-mono text-xl font-semibold tabular-nums">{{ item.joined ?? '—' }}</p>
                </div>
            </div>
        </div>

        <div class="card mt-4 overflow-hidden">
            <DetailTabBar :tabs="tabs" :active="tab" :label="pageTitle" @change="setTab" />

            <div class="p-5 sm:p-6">
                <div v-show="tab === 'biodata'" id="panel-biodata" role="tabpanel" aria-labelledby="tab-biodata" tabindex="0">
                    <div class="mb-4">
                        <h2 class="text-sm font-bold">Biodata Anggota</h2>
                        <p class="mt-1 text-xs text-muted">Perbarui identitas dan domisili. Nomor anggota dan keanggotaan dikelola terpisah.</p>
                    </div>
                    <AnggotaKontak :anggota-id="item.id" class="mb-5 border-b border-line pb-5" />
                    <AnggotaBiodataForm :item="item" />
                </div>

                <div v-show="tab === 'pendidikan'" id="panel-pendidikan" role="tabpanel" aria-labelledby="tab-pendidikan" tabindex="0">
                    <AnggotaPendidikan :anggota-id="item.id" />
                </div>

                <div v-show="tab === 'keanggotaan'" id="panel-keanggotaan" role="tabpanel" aria-labelledby="tab-keanggotaan" tabindex="0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Riwayat Keanggotaan</h2>
                            <p class="mt-1 text-xs text-muted">Pimpinan, jabatan, dan periode yang pernah/sedang diikuti.</p>
                        </div>
                        <button class="btn-primary min-h-11" @click="openCreateMembership">
                            <i class="ph-light ph-plus" aria-hidden="true"></i>
                            Tambah Keanggotaan
                        </button>
                    </div>

                    <div v-if="positions.length" class="mt-4 space-y-2">
                        <div v-for="row in positions" :key="row.id" class="flex flex-col gap-2 rounded-xl border border-line p-3 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="badge bg-brand-soft text-brand">{{ row.role?.nama ?? '—' }}</span>
                                    <Link :href="`/dashboard/pimpinan/${row.pimpinanId}?period=${encodeURIComponent(row.periodeId)}&tab=keanggotaan`" class="text-sm font-semibold hover:text-brand">
                                        {{ row.pimpinan?.nama ?? '—' }}
                                    </Link>
                                </div>
                                <p class="mt-1 text-[11px] text-muted">
                                    {{ labelPeriode(row.periode) }} · {{ rentangPeriode(row.periode) }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                <StatusBadge :status="labelStatusKeanggotaan(row.status)" />
                                <button class="icon-btn-sm h-11 w-11" :aria-label="`Ubah jabatan di ${row.pimpinan?.nama ?? 'pimpinan'}`" title="Ubah jabatan" @click="openEditMembership(row)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Lepas keanggotaan di ${row.pimpinan?.nama ?? 'pimpinan'}`" title="Lepas keanggotaan" @click="deletingMembership = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <EmptyState v-else class="mt-4" icon="ph-users-three" title="Belum ada keanggotaan" description="Tambahkan jabatan untuk menghubungkan anggota dengan pimpinan." />
                </div>

                <div v-show="tab === 'pengkaderan'" id="panel-pengkaderan" role="tabpanel" aria-labelledby="tab-pengkaderan" tabindex="0">
                    <AnggotaPengkaderan :anggota-id="item.id" />
                </div>

                <div v-show="tab === 'kta'" id="panel-kta" role="tabpanel" aria-labelledby="tab-kta" tabindex="0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Kartu Tanda Anggota</h2>
                            <p class="mt-1 text-xs text-muted">Pratinjau mengikuti NIA anggota. Pengajuan dan penerbitan resmi belum tersedia.</p>
                        </div>
                        <Link v-if="ringkasan.nia" :href="`/dashboard/kta?anggota=${encodeURIComponent(item.id)}`" class="btn-secondary min-h-11">Buka Layanan KTA</Link>
                    </div>
                    <KtaPreview v-if="ringkasan.nia" class="mt-4 max-w-lg" :member="{ ...item, ...ringkasan }" />
                    <EmptyState v-else class="mt-4" icon="ph-identification-badge" title="Belum ada NIA" description="KTA tidak dipratinjau sebelum anggota memiliki nomor anggota." />
                </div>
            </div>
        </div>

        <KeanggotaanFormModal
            :open="membershipOpen"
            :item="editingMembership"
            :anggota-id="item.id"
            @close="membershipOpen = false; editingMembership = null"
            @saved="onMembershipSaved"
        />
        <ConfirmModal
            :open="!!deletingMembership"
            title="Lepas Keanggotaan"
            confirm-label="Lepas"
            :message="`Lepas keanggotaan di ${deletingMembership?.pimpinan?.nama ?? 'pimpinan'}? Hanya keanggotaan pada periode ini yang dilepas.`"
            @close="deletingMembership = null"
            @confirm="confirmDeleteMembership"
        />
    </div>

    <div v-else class="card p-10 text-center">
        <i class="ph-light ph-users mx-auto block text-4xl text-muted" aria-hidden="true"></i>
        <h2 class="mt-3 text-lg font-bold">Anggota tidak ditemukan</h2>
        <p class="mt-1 text-sm text-muted">Data anggota mungkin sudah dihapus.</p>
        <Link href="/dashboard/anggota" class="btn-primary mt-5">Kembali ke daftar anggota</Link>
    </div>
</template>
</template>
