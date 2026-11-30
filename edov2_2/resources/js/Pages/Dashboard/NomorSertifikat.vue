<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import NomorSertifikatFormModal from '@/Components/NomorSertifikatFormModal.vue';
import { useQueryTab } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { anggotaById, kaderisasi, persuratan } from '@/stores/dashboard';
import { formatDate } from '@/utils/format';
import { judulKegiatan, kunciJenisPengkaderan, labelStatusPeserta } from '@/utils/kaderisasi';
import { PENGATURAN_SERTIFIKAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const tabs = [{ key: 'ipnu', label: 'IPNU' }, { key: 'ippnu', label: 'IPPNU' }];
const { tab, query: pageQuery, replaceQuery } = useQueryTab(tabs);
const banom = computed(() => tab.value.toUpperCase());
const query = ref('');
const currentPage = ref(1);
const pageSize = 8;
const editing = ref(null);
const deleting = ref(null);

const kelompok = computed(() => {
    const groups = new Map();
    for (const program of kaderisasi.events) {
        if (!persuratan.banomSertifikatEvent(program.id).includes(banom.value)) continue;
        const jenis = kunciJenisPengkaderan(program.nama);
        if (!jenis) continue;
        if (!groups.has(jenis)) groups.set(jenis, { value: jenis, label: program.nama, program: [] });
        groups.get(jenis).program.push(program);
    }
    return [...groups.values()].sort((a, b) => a.label.localeCompare(b.label, 'id'));
});
const options = computed(() => kelompok.value.map(({ value, label, program }) => ({
    value, label, description: `${program.length} kegiatan · ${judulKegiatan(program[0])}`,
})));
const pilihan = computed(() => {
    const requested = kunciJenisPengkaderan(pageQuery.value.get('jenis'));
    const event = pageQuery.value.get('event');
    return kelompok.value.find((row) => row.value === requested)
        ?? kelompok.value.find((row) => row.program.some((item) => item.id === event))
        ?? kelompok.value[0] ?? null;
});
const jenis = computed(() => pilihan.value?.value ?? null);
const daftar = computed(() => (pilihan.value?.program ?? []).flatMap((program) => {
    const penyelenggara = kaderisasi.labelPelaksana(program);
    return kaderisasi.daftarPeserta(program.id).map((entry) => {
        const penomoran = persuratan.nomorSertifikatPeserta(entry.id);
        return {
            program, penyelenggara, entry, penomoran, anggota: anggotaById(entry.anggotaId),
            padaTab: penomoran?.banom === banom.value,
        };
    });
}).sort((a, b) => (a.anggota?.nama ?? '').localeCompare(b.anggota?.nama ?? '', 'id') || b.program.tanggal.localeCompare(a.program.tanggal)));
const disetujui = computed(() => daftar.value.filter((row) => row.entry.status === 'OK'));
const sudahBernomor = computed(() => disetujui.value.filter((row) => row.penomoran).length);
const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();
    return daftar.value.filter((row) => `${row.anggota?.nama ?? ''} ${row.padaTab ? row.penomoran.nomor : ''} ${row.penyelenggara}`.toLowerCase().includes(term));
});
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / pageSize)));
const offset = computed(() => (currentPage.value - 1) * pageSize);
const rows = computed(() => filtered.value.slice(offset.value, offset.value + pageSize));

watch([tab, jenis], () => {
    query.value = '';
    currentPage.value = 1;
    editing.value = null;
    deleting.value = null;
});
watch(query, () => { currentPage.value = 1; });
watch(pages, (count) => { currentPage.value = Math.min(currentPage.value, count); });

function pilihTab(key) {
    if (key === tab.value) return;
    replaceQuery({ tab: key === 'ipnu' ? null : key, jenis: jenis.value, event: null });
}

function confirmDelete() {
    if (!deleting.value) return;
    const removed = persuratan.hapusNomorSertifikat(deleting.value.entry.id, banom.value);
    deleting.value = null;
    showToast(removed ? 'Nomor dilepas. Pendaftaran peserta tetap tersimpan.' : 'Nomor sertifikat tidak ditemukan.', removed ? 'success' : 'error');
}
</script>

<template>
    <Head title="Nomor Sertifikat · EDO v2" />
    <PageHeader eyebrow="Persuratan" title="Nomor Sertifikat"
        description="Catat satu nomor per peserta untuk kegiatan Pengkaderan yang diselenggarakan PAC, PR, atau PK di bawah Cabang Trenggalek."
        icon="ph-certificate">
        <template #actions>
            <Link :href="PENGATURAN_SERTIFIKAT_PATH" :data="{ banom, ...(jenis ? { jenis } : {}) }" class="btn-secondary min-h-11">
                <i class="ph-light ph-sliders-horizontal text-base" aria-hidden="true"></i> Pengaturan
            </Link>
        </template>
    </PageHeader>

    <div class="card mt-6 overflow-hidden">
        <DetailTabBar :tabs="tabs" :active="tab" label="Banom penerbit nomor sertifikat" @change="pilihTab" />
        <section v-for="item in tabs" :id="`panel-${item.key}`" :key="item.key" v-show="tab === item.key" role="tabpanel" :aria-labelledby="`tab-${item.key}`" tabindex="0">
            <template v-if="tab === item.key">
                <template v-if="pilihan">
                    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
                        <div class="w-full sm:max-w-md">
                            <SearchSelect id="sertifikat-jenis" :model-value="jenis" label="Jenis Pengkaderan" :options="options" :clearable="false"
                                search-placeholder="Cari jenis pengkaderan…" @update:model-value="replaceQuery({ jenis: $event, event: null })" />
                        </div>
                        <Link href="/dashboard/kaderisasi" class="btn-secondary btn-sm min-h-10">
                            <i class="ph-light ph-graduation-cap text-base" aria-hidden="true"></i> Daftar Kegiatan
                        </Link>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
                        <div>
                            <h3 class="text-sm font-bold">Nomor per peserta · {{ pilihan.label }}</h3>
                            <p class="mt-1 text-xs text-muted" aria-live="polite">
                                {{ pilihan.program.length }} kegiatan · {{ daftar.length }} pendaftaran ·
                                <template v-if="disetujui.length"><span class="font-semibold text-ink">{{ sudahBernomor }} dari {{ disetujui.length }}</span> peserta disetujui sudah bernomor</template>
                                <template v-else>Belum ada peserta disetujui</template>
                            </p>
                        </div>
                        <div v-if="daftar.length" class="relative w-full sm:max-w-xs">
                            <label for="filter-nomor-sertifikat" class="sr-only">Cari peserta, nomor sertifikat, atau penyelenggara</label>
                            <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                            <input id="filter-nomor-sertifikat" v-model="query" type="search" class="input pl-9" placeholder="Cari peserta, nomor, atau penyelenggara…" autocomplete="off" />
                        </div>
                    </div>

                    <div v-if="rows.length" class="overflow-x-auto" role="region" aria-label="Tabel nomor sertifikat per peserta" tabindex="0">
                        <table class="tbl w-full min-w-[850px]">
                            <caption class="sr-only">Nomor sertifikat peserta {{ pilihan.label }} · {{ item.label }}</caption>
                            <thead class="bg-elevated/70">
                                <tr>
                                    <th scope="col" class="th">Peserta</th>
                                    <th scope="col" class="th">Penyelenggara / tanggal kegiatan</th>
                                    <th scope="col" class="th">Status pendaftaran</th>
                                    <th scope="col" class="th">Nomor sertifikat</th>
                                    <th scope="col" class="th">Tanggal terbit</th>
                                    <th scope="col" class="th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in rows" :key="row.entry.id" class="hover:bg-elevated/60">
                                    <td class="td max-w-56">
                                        <Link v-if="row.anggota" :href="`/dashboard/anggota/${row.entry.anggotaId}`" class="break-words font-semibold text-brand hover:underline">{{ row.anggota.nama }}</Link>
                                        <span v-else class="text-xs text-muted">Akun tidak ditemukan</span>
                                    </td>
                                    <td class="td max-w-64">
                                        <Link :href="`/dashboard/kaderisasi/${row.program.id}`" :data="{ tab: 'peserta' }" class="break-words text-xs font-semibold text-brand hover:underline">{{ row.penyelenggara }}</Link>
                                        <p class="mt-0.5 whitespace-nowrap text-xs text-muted">{{ formatDate(row.program.tanggal) }}</p>
                                    </td>
                                    <td class="td"><StatusBadge :status="labelStatusPeserta(row.entry.status)" /></td>
                                    <td class="td max-w-56">
                                        <span v-if="row.padaTab" class="break-all font-mono text-xs font-semibold">{{ row.penomoran.nomor }}</span>
                                        <span v-else class="text-xs text-muted">{{ row.penomoran ? `Dicatat di ${row.penomoran.banom}` : 'Belum ada' }}</span>
                                    </td>
                                    <td class="td whitespace-nowrap text-xs text-muted">{{ row.padaTab ? formatDate(row.penomoran.tanggalTerbit) : '—' }}</td>
                                    <td class="td text-right">
                                        <div v-if="row.padaTab" class="flex justify-end gap-1">
                                            <button v-if="!row.penomoran.otomatis" type="button" class="icon-btn-sm" title="Ubah nomor" :aria-label="`Ubah nomor ${row.anggota?.nama ?? 'peserta'}`" @click="editing = row">
                                                <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="icon-btn-sm hover:text-danger" title="Hapus nomor" :aria-label="`Hapus nomor ${row.anggota?.nama ?? 'peserta'}`" @click="deleting = row">
                                                <i class="ph-light ph-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <button v-else-if="row.penomoran" type="button" class="btn-ghost btn-sm min-h-9 whitespace-nowrap" @click="pilihTab(row.penomoran.banom.toLowerCase())">
                                            Buka {{ row.penomoran.banom }}
                                        </button>
                                        <button v-else-if="row.entry.status === 'OK' && row.anggota" type="button" class="btn-secondary btn-sm min-h-9 whitespace-nowrap"
                                            :aria-label="`Catat nomor untuk ${row.anggota.nama}`" @click="editing = row">
                                            <i class="ph-light ph-plus" aria-hidden="true"></i> Catat Nomor
                                        </button>
                                        <span v-else class="text-xs text-muted">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState v-else-if="daftar.length" icon="ph-magnifying-glass" title="Peserta tidak ditemukan" description="Coba ubah kata kunci pencarian." />
                    <EmptyState v-else icon="ph-users-three" title="Belum ada peserta terdaftar" description="Tambahkan peserta pada salah satu kegiatan jenis ini melalui menu Kaderisasi." />
                    <div v-if="daftar.length" class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 py-3 sm:px-5">
                        <p class="text-xs text-muted">Nomor baru dapat dicatat setelah pendaftaran disetujui.</p>
                        <Pagination v-model:page="currentPage" :pages="pages" />
                    </div>
                </template>
                <div v-else class="text-center">
                    <EmptyState class="pb-4" icon="ph-graduation-cap" :title="`Belum ada kegiatan yang memenuhi syarat untuk ${item.label}`"
                        description="Tautkan kegiatan ke PAC, PR, atau PK di bawah Cabang Trenggalek pada menu Kaderisasi." />
                    <Link href="/dashboard/kaderisasi" class="btn-secondary btn-sm mb-8 min-h-10">
                        <i class="ph-light ph-arrow-up-right text-base" aria-hidden="true"></i> Buka Kaderisasi
                    </Link>
                </div>
            </template>
        </section>
    </div>

    <NomorSertifikatFormModal :program="editing?.program ?? null" :target="editing" :banom="banom" @close="editing = null" @saved="editing = null" />
    <ConfirmModal :open="!!deleting" title="Hapus nomor sertifikat?"
        :message="`Nomor “${deleting?.penomoran?.nomor ?? ''}” untuk ${deleting?.anggota?.nama ?? 'peserta ini'} akan dihapus. Peserta dan berkas sertifikatnya tetap tersimpan.${deleting?.penomoran?.otomatis ? ' Nomor otomatis ini tidak akan digunakan ulang.' : ''}`"
        confirm-label="Hapus nomor" @close="deleting = null" @confirm="confirmDelete" />
</template>
