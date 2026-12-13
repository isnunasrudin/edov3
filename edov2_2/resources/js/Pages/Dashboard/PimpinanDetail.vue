<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import LevelBadge from '@/Components/LevelBadge.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import KeanggotaanFormModal from '@/Components/KeanggotaanFormModal.vue';
import MasaKhidmatFormModal from '@/Components/MasaKhidmatFormModal.vue';
import MovePeriodeModal from '@/Components/MovePeriodeModal.vue';
import PimpinanBiodataForm from '@/Components/PimpinanBiodataForm.vue';
import PimpinanPengkaderan from '@/Components/PimpinanPengkaderan.vue';
import PimpinanProfilServer from '@/Components/PimpinanProfilServer.vue';
import {
    aktifkanPeriode,
    anggotaById,
    dashboard,
    detachJabatan,
    detachPeriode,
    jenisJabatanById,
    jumlahPengurusPeriode,
    ketuaPeriode,
    niaAnggota,
    periodeAktif,
    periodePimpinan,
    pimpinanById,
    pindahKeanggotaan,
    sekretarisPeriode,
    ubahStatusKeanggotaan,
} from '@/stores/dashboard';
import { deskripsiPeriode, labelPeriode, labelStatusKeanggotaan, rentangPeriode, romawiKepengurusan, statusPeriode } from '@/utils/pimpinan';
import { downloadFile } from '@/utils/export';
import { initials } from '@/utils/format';
import { showToast } from '@/composables/useToast';

const props = defineProps({
    id: { type: String, required: true },
    unit: { type: Object, default: null },
});
defineOptions({ layout: AppLayout, inheritAttrs: false });

const page = usePage();
const item = computed(() => pimpinanById(props.id));
const periodLabel = computed(() => item.value?.org === 'IPPNU' ? 'Masa Bakti' : 'Masa Khidmat');
const periods = computed(() => periodePimpinan(props.id));
const activePeriod = computed(() => periodeAktif(props.id));
const query = computed(() => new URL(page.url, 'http://localhost').searchParams);
const periodParam = computed(() => query.value.get('period') ?? '');
const viewedPeriod = computed(() => periods.value.find((row) => row.id === periodParam.value) ?? activePeriod.value ?? periods.value[0] ?? null);
const viewedPeriodId = computed(() => viewedPeriod.value?.id ?? '');

const tabs = [
    { key: 'informasi', label: 'Informasi', icon: 'ph-info' },
    { key: 'periode', label: 'Periode', icon: 'ph-calendar-blank' },
    { key: 'keanggotaan', label: 'Keanggotaan', icon: 'ph-users-three' },
    { key: 'pengkaderan', label: 'Pengkaderan', icon: 'ph-graduation-cap' },
];
const tab = computed(() => tabs.find((entry) => entry.key === query.value.get('tab'))?.key ?? 'informasi');

function changeContext({ periodId = periodParam.value, panel = tab.value }, afterChange) {
    const url = new URL(page.url, window.location.origin);
    if (periodId) url.searchParams.set('period', periodId);
    else url.searchParams.delete('period');
    if (panel !== 'informasi') url.searchParams.set('tab', panel);
    else url.searchParams.delete('tab');
    const path = `${url.pathname}${url.search}${url.hash}`;
    if (path === page.url) {
        afterChange?.();
        return;
    }
    router.replace({ url: path, preserveState: true, preserveScroll: true, onSuccess: afterChange });
}

function viewMemberships(periodId) {
    changeContext({ periodId, panel: 'keanggotaan' }, () => nextTick(() => document.getElementById('panel-keanggotaan')?.focus()));
}

const periodModal = ref(false);
const editingPeriod = ref(null);
const deletingPeriod = ref(null);
const activatingPeriod = ref(null);
const membershipModal = ref(false);
const editingMembership = ref(null);
const deletingMembership = ref(null);
const statusAction = ref(null);
const selectedIds = ref([]);
const moving = ref(false);
const moveError = ref('');

const positions = computed(() => dashboard.jabatan
    .filter((row) => row.pimpinanId === props.id && row.periodeId === viewedPeriodId.value)
    .map((row) => {
        const anggota = anggotaById(row.anggotaId);
        return {
            ...row,
            anggota,
            role: jenisJabatanById(row.roleId),
            namaTampil: anggota?.nama ?? row.namaEksternal ?? '—',
        };
    })
    .sort((a, b) => (a.role?.urutan ?? 999) - (b.role?.urutan ?? 999)));
const selectable = computed(() => positions.value.filter((row) => row.anggota));
const allSelected = computed({
    get: () => selectable.value.length > 0 && selectable.value.every((row) => selectedIds.value.includes(row.id)),
    set: (checked) => { selectedIds.value = checked ? selectable.value.map((row) => row.id) : []; },
});
const moveOptions = computed(() => periods.value.filter((row) => row.id !== viewedPeriodId.value).map((row) => ({
    value: row.id,
    label: labelPeriode(row),
    description: deskripsiPeriode(row),
})));

watch([() => props.id, viewedPeriodId], () => {
    selectedIds.value = [];
    moving.value = false;
    moveError.value = '';
    membershipModal.value = false;
    editingMembership.value = null;
    deletingMembership.value = null;
    statusAction.value = null;
});
watch(() => props.id, () => {
    periodModal.value = false;
    editingPeriod.value = null;
    deletingPeriod.value = null;
    activatingPeriod.value = null;
});

function openPeriod(period = null) {
    editingPeriod.value = period;
    periodModal.value = true;
}

function onPeriodSaved(saved) {
    changeContext({ periodId: saved.id, panel: 'periode' });
    showToast(`${periodLabel.value} ${labelPeriode(saved)} berhasil disimpan.`);
}

function confirmActivatePeriod() {
    const period = activatingPeriod.value;
    activatingPeriod.value = null;
    if (!period) return;
    if (!aktifkanPeriode(props.id, period.id)) {
        showToast('Periode tidak dapat diaktifkan.', 'error');
        return;
    }
    showToast(`${periodLabel.value} ${labelPeriode(period)} diaktifkan.`);
}

function confirmDeletePeriod() {
    const period = deletingPeriod.value;
    deletingPeriod.value = null;
    if (!period) return;
    if (!detachPeriode(period.id)) {
        showToast('Periode masih memiliki keanggotaan atau sudah tidak tersedia.', 'error');
        return;
    }
    if (periodParam.value === period.id) changeContext({ periodId: '' });
    showToast(`Periode ${labelPeriode(period)} dihapus.`);
}

function unduhSuratPengesahan(period) {
    const file = period.suratPengesahan;
    if (file) downloadFile(file.name, file, file.type);
}

function openMembership(row = null) {
    editingMembership.value = row;
    membershipModal.value = true;
}

function onMembershipSaved({ item: saved, mode }) {
    selectedIds.value = selectedIds.value.filter((id) => id !== saved.id);
    showToast(mode === 'attached' ? 'Keanggotaan ditambahkan dan menunggu konfirmasi.' : 'Jabatan keanggotaan diperbarui.');
}

function confirmStatus() {
    const entry = statusAction.value;
    statusAction.value = null;
    if (!entry) return;
    const saved = ubahStatusKeanggotaan(props.id, entry.row.id, entry.action);
    if (!saved) {
        showToast('Status keanggotaan tidak dapat diubah.', 'error');
        return;
    }
    showToast(`Status keanggotaan: ${labelStatusKeanggotaan(saved.status)}.`);
}

function confirmDetach() {
    const row = deletingMembership.value;
    deletingMembership.value = null;
    if (!row) return;
    if (!detachJabatan(row.id)) {
        showToast('Keanggotaan tidak dapat dilepas.', 'error');
        return;
    }
    selectedIds.value = selectedIds.value.filter((id) => id !== row.id);
    showToast(`${row.namaTampil} dilepas dari periode ini.`);
}

function moveMemberships(targetId) {
    const result = pindahKeanggotaan(props.id, viewedPeriodId.value, targetId, selectedIds.value);
    moveError.value = result.error ?? '';
    if (result.error) return;

    moving.value = false;
    selectedIds.value = [];
    showToast(`${result.count} keanggotaan dipindahkan.`);
}
</script>

<template>
    <Head :title="item ? `${item.nama} · EDO v2` : 'Detail Pimpinan · EDO v2'" />
    <PimpinanProfilServer v-if="unit" :unit="unit" />
    <template v-else>

    <div v-if="item">
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/dashboard/pimpinan" class="btn-ghost btn-sm min-h-11">
                <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>Kembali
            </Link>
            <h1 class="text-sm font-semibold md:hidden">Detail Pimpinan</h1>
            <span class="hidden text-xs text-muted md:inline">Detail pimpinan</span>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="relative cover-gradient p-6 text-white sm:p-8">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>
                <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center">
                    <span class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white p-3 ring-1 ring-white/20 sm:h-24 sm:w-24">
                        <img :src="item.picture || '/images/edo.png'" alt="" class="block h-auto max-h-full w-auto max-w-full select-none object-contain" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <LevelBadge :level="item.level" />
                            <OrgBadge :org="item.org" />
                            <StatusBadge :status="item.status" />
                        </div>
                        <h2 class="mt-2 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ item.nama }}</h2>
                        <p class="mt-1 text-xs text-white/75">{{ item.region }}</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-3">
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">{{ periodLabel }} aktif</p>
                    <p class="mt-1 font-mono text-lg font-semibold">{{ activePeriod ? labelPeriode(activePeriod) : 'Belum ada' }}</p>
                </div>
                <div class="stat-tile">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Keanggotaan periode yang dilihat</p>
                    <p class="mt-1 font-mono text-lg font-semibold">{{ positions.length }}</p>
                </div>
                <div class="stat-tile">
                    <label for="pimpinan-periode-tampil" class="label">Periode yang dilihat</label>
                    <select id="pimpinan-periode-tampil" :value="viewedPeriodId" :disabled="!periods.length" class="select h-11" @change="changeContext({ periodId: $event.target.value })">
                        <option v-if="!periods.length" value="">Belum ada periode</option>
                        <option v-for="period in periods" :key="period.id" :value="period.id">{{ labelPeriode(period) }} · {{ statusPeriode(period) }}</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card mt-4 overflow-hidden">
            <DetailTabBar :tabs="tabs" :active="tab" label="Detail pimpinan" @change="changeContext({ panel: $event })" />

            <div class="p-5 sm:p-6">
                <div v-show="tab === 'informasi'" id="panel-informasi" role="tabpanel" aria-labelledby="tab-informasi" tabindex="0">
                    <div class="mb-4">
                        <h2 class="text-sm font-bold">Informasi Pimpinan</h2>
                        <p class="mt-1 text-xs text-muted">Identitas mengikuti master wilayah. Logo, sekretariat, dan kanal resmi dapat diperbarui di sini.</p>
                    </div>
                    <PimpinanBiodataForm :item="item" />
                </div>

                <div v-show="tab === 'periode'" id="panel-periode" role="tabpanel" aria-labelledby="tab-periode" tabindex="0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">{{ periodLabel }}</h2>
                            <p class="mt-1 text-xs text-muted">Melihat periode tidak mengaktifkannya. Gunakan tindakan Aktifkan untuk mengganti periode aktif.</p>
                        </div>
                        <button class="btn-primary min-h-11" @click="openPeriod()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Periode</button>
                    </div>

                    <div v-if="periods.length" class="mt-4 overflow-x-auto">
                        <table class="tbl min-w-[980px]">
                            <caption class="sr-only">Daftar periode pimpinan</caption>
                            <thead class="bg-elevated/70">
                                <tr>
                                    <th scope="col" class="th">Periode</th>
                                    <th scope="col" class="th">Ketua / Sekretaris</th>
                                    <th scope="col" class="th">Keanggotaan</th>
                                    <th scope="col" class="th">Surat Pengesahan</th>
                                    <th scope="col" class="th">Status</th>
                                    <th scope="col" class="th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="period in periods" :key="period.id" :class="period.id === viewedPeriodId ? 'bg-brand-soft/40' : ''">
                                    <td class="td">
                                        <p class="font-mono text-sm font-semibold">{{ labelPeriode(period) }}</p>
                                        <p class="mt-1 whitespace-nowrap text-xs text-muted">{{ rentangPeriode(period) }}</p>
                                        <p class="mt-1 text-xs text-muted">
                                            {{ period.urutanKepengurusan ? `Kepengurusan ke-${period.urutanKepengurusan} (${romawiKepengurusan(period.urutanKepengurusan)})` : 'Urutan kepengurusan belum diisi' }}
                                        </p>
                                    </td>
                                    <td class="td text-xs"><p>{{ ketuaPeriode(period.id) }}</p><p class="mt-1 text-muted">{{ sekretarisPeriode(period.id) }}</p></td>
                                    <td class="td">
                                        <button type="button" class="btn-ghost btn-sm min-h-11" @click="viewMemberships(period.id)">Lihat ({{ jumlahPengurusPeriode(period.id) }})</button>
                                    </td>
                                    <td class="td text-xs">
                                        <button v-if="period.suratPengesahan" type="button" class="btn-ghost btn-sm min-h-11" @click="unduhSuratPengesahan(period)">Unduh berkas</button>
                                        <span v-else class="text-muted">Belum ada berkas</span>
                                        <p v-if="period.skNomor && period.skNomor !== '—'" class="mt-1 font-mono text-[10px] text-muted" title="Nomor SK pada fixture lama">{{ period.skNomor }}</p>
                                    </td>
                                    <td class="td"><StatusBadge :status="statusPeriode(period)" /></td>
                                    <td class="td">
                                        <div class="flex items-center justify-end gap-1">
                                            <button v-if="!period.isActive" class="btn-secondary btn-sm min-h-11" @click="activatingPeriod = period">Aktifkan</button>
                                            <button class="icon-btn-sm h-11 w-11" :aria-label="`Ubah periode ${labelPeriode(period)}`" title="Ubah periode" @click="openPeriod(period)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                            <button class="icon-btn-sm h-11 w-11 hover:text-danger disabled:opacity-40" :aria-label="`Hapus periode ${labelPeriode(period)}`" :title="jumlahPengurusPeriode(period.id) ? 'Masih ada keanggotaan' : 'Hapus periode'" :disabled="jumlahPengurusPeriode(period.id) > 0" @click="deletingPeriod = period"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else class="mt-4" icon="ph-calendar-blank" title="Belum ada periode" description="Tambahkan masa khidmat/bakti pertama untuk pimpinan ini." />
                </div>

                <div v-show="tab === 'keanggotaan'" id="panel-keanggotaan" role="tabpanel" aria-labelledby="tab-keanggotaan" tabindex="0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold">Keanggotaan · {{ labelPeriode(viewedPeriod) }}</h2>
                            <p class="mt-1 text-xs text-muted">Menampilkan anggota dan pengurus dari periode yang dilihat saja.</p>
                        </div>
                        <div v-if="viewedPeriod" class="flex flex-wrap gap-2">
                            <button v-if="selectedIds.length && moveOptions.length" class="btn-secondary min-h-11" @click="moveError = ''; moving = true"><i class="ph-light ph-arrows-left-right" aria-hidden="true"></i> Pindah Periode ({{ selectedIds.length }})</button>
                            <button class="btn-primary min-h-11" @click="openMembership()"><i class="ph-light ph-plus" aria-hidden="true"></i> Tambah Keanggotaan</button>
                        </div>
                    </div>

                    <div v-if="positions.length" class="mt-4 overflow-x-auto">
                        <table class="tbl min-w-[760px]">
                            <caption class="sr-only">Keanggotaan pada periode {{ labelPeriode(viewedPeriod) }}</caption>
                            <thead class="bg-elevated/70">
                                <tr>
                                    <th scope="col" class="th w-12"><input v-model="allSelected" type="checkbox" class="h-4 w-4 rounded border-line text-brand" aria-label="Pilih semua keanggotaan yang dapat dipindahkan" :disabled="!selectable.length" /></th>
                                    <th scope="col" class="th">Anggota</th>
                                    <th scope="col" class="th">Jabatan</th>
                                    <th scope="col" class="th">Status</th>
                                    <th scope="col" class="th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in positions" :key="row.id">
                                    <td class="td">
                                        <input v-if="row.anggota" v-model="selectedIds" :value="row.id" type="checkbox" class="h-4 w-4 rounded border-line text-brand" :aria-label="`Pilih ${row.namaTampil}`" />
                                    </td>
                                    <td class="td">
                                        <Link v-if="row.anggota" :href="`/dashboard/anggota/${row.anggotaId}`" class="flex items-center gap-2.5">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-soft font-mono text-[10px] font-bold text-brand">{{ initials(row.namaTampil) }}</span>
                                            <span><span class="block text-sm font-semibold hover:text-brand">{{ row.namaTampil }}</span><span class="block text-[11px] text-muted">{{ niaAnggota(row.anggotaId) ?? 'Belum ada NIA' }}</span></span>
                                        </Link>
                                        <template v-else><p class="text-sm font-semibold">{{ row.namaTampil }}</p><p class="text-[11px] text-muted">Riwayat tanpa akun · baca saja</p></template>
                                    </td>
                                    <td class="td"><span class="badge bg-brand-soft text-brand">{{ row.role?.nama ?? '—' }}</span></td>
                                    <td class="td"><StatusBadge :status="labelStatusKeanggotaan(row.status)" /></td>
                                    <td class="td">
                                        <div v-if="row.anggota" class="flex items-center justify-end gap-1">
                                            <button v-if="['SUBMITTED', 'INVITED'].includes(row.status)" class="btn-secondary btn-sm min-h-11" @click="statusAction = { action: 'approve', row }">Setujui</button>
                                            <button v-else-if="row.status === 'OK'" class="btn-ghost btn-sm min-h-11" @click="statusAction = { action: 'submit', row }">Kembalikan ke pengajuan</button>
                                            <button class="icon-btn-sm h-11 w-11" :aria-label="`Ubah jabatan ${row.namaTampil}`" title="Ubah jabatan" @click="openMembership(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                            <button class="icon-btn-sm h-11 w-11 hover:text-danger" :aria-label="`Lepas ${row.namaTampil}`" title="Lepas keanggotaan" @click="deletingMembership = row"><i class="ph-light ph-user-minus" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else class="mt-4" icon="ph-users-three" title="Belum ada keanggotaan" :description="viewedPeriod ? 'Belum ada anggota atau pengurus pada periode ini.' : 'Buat periode sebelum menambahkan keanggotaan.'" />
                </div>

                <div v-show="tab === 'pengkaderan'" id="panel-pengkaderan" role="tabpanel" aria-labelledby="tab-pengkaderan" tabindex="0">
                    <PimpinanPengkaderan :pimpinan-id="item.id" />
                </div>
            </div>
        </div>

        <KeanggotaanFormModal
            :open="membershipModal"
            :item="editingMembership"
            :pimpinan-id="item.id"
            :periode-id="viewedPeriodId"
            @close="membershipModal = false; editingMembership = null"
            @saved="onMembershipSaved"
        />
        <MasaKhidmatFormModal
            :open="periodModal"
            :label="periodLabel"
            :item="editingPeriod"
            :pimpinan-id="item.id"
            @close="periodModal = false; editingPeriod = null"
            @saved="onPeriodSaved"
        />
        <MovePeriodeModal
            :open="moving"
            :count="selectedIds.length"
            :options="moveOptions"
            :source-label="labelPeriode(viewedPeriod)"
            :error="moveError"
            @close="moving = false; moveError = ''"
            @confirm="moveMemberships"
        />
        <ConfirmModal
            :open="!!activatingPeriod"
            title="Aktifkan periode?"
            subtitle="Ini aksi terpisah dari melihat periode."
            confirm-label="Aktifkan"
            :danger="false"
            :message="`Aktifkan ${labelPeriode(activatingPeriod)}? Periode aktif sebelumnya dinonaktifkan dan keanggotaan aktif pada periode yang lebih lama menjadi alumni.`"
            @close="activatingPeriod = null"
            @confirm="confirmActivatePeriod"
        />
        <ConfirmModal
            :open="!!statusAction"
            :title="statusAction?.action === 'approve' ? 'Setujui keanggotaan?' : 'Kembalikan ke pengajuan?'"
            subtitle="Status hanya berlaku untuk keanggotaan pada periode ini."
            :confirm-label="statusAction?.action === 'approve' ? 'Setujui' : 'Kembalikan'"
            :danger="false"
            :message="statusAction?.action === 'approve' ? `Setujui ${statusAction?.row.namaTampil ?? ''}? Jika periodenya lebih lama dari periode aktif, statusnya menjadi Alumni.` : `Kembalikan keanggotaan ${statusAction?.row.namaTampil ?? ''} ke Menunggu Konfirmasi?`"
            @close="statusAction = null"
            @confirm="confirmStatus"
        />
        <ConfirmModal
            :open="!!deletingMembership"
            title="Lepas Keanggotaan"
            confirm-label="Lepas"
            :message="`Lepas ${deletingMembership?.namaTampil ?? ''} dari periode ${labelPeriode(viewedPeriod)}? Biodata anggota tidak dihapus.`"
            @close="deletingMembership = null"
            @confirm="confirmDetach"
        />
        <ConfirmModal
            :open="!!deletingPeriod"
            title="Hapus Periode"
            :message="`Hapus periode ${labelPeriode(deletingPeriod)}? Periode hanya dapat dihapus jika tidak memiliki keanggotaan.`"
            @close="deletingPeriod = null"
            @confirm="confirmDeletePeriod"
        />
    </div>

    <div v-else class="card mt-4 p-6">
        <EmptyState icon="ph-identification-card" title="Pimpinan tidak ditemukan" description="Data pimpinan mungkin sudah dihapus." />
        <div class="mt-4 text-center"><Link href="/dashboard/pimpinan" class="btn-primary">Kembali ke daftar pimpinan</Link></div>
    </div>
</template>
</template>
