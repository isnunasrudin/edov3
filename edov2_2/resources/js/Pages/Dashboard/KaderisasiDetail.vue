<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import DetailTabBar from '@/Components/DetailTabBar.vue';
import KaderisasiEventForm from '@/Components/KaderisasiEventForm.vue';
import KaderisasiLogo from '@/Components/KaderisasiLogo.vue';
import KaderisasiPeserta from '@/Components/KaderisasiPeserta.vue';
import KaderisasiMateriModal from '@/Components/KaderisasiMateriModal.vue';
import KaderisasiNilaiForm from '@/Components/KaderisasiNilaiForm.vue';
import KaderisasiAdministrasiForm from '@/Components/KaderisasiAdministrasiForm.vue';
import KaderisasiEventSettings from '@/Components/KaderisasiEventSettings.vue';
import { useQueryTab } from '@/composables/usePageQuery';
import { kaderisasi, persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { formatLongDate } from '@/utils/format';
import { NOMOR_SERTIFIKAT_PATH } from '@/utils/persuratan';
import { deriveEventStatus, judulKegiatan, labelTipeEvent, registrationLabel, registrationOpen as isRegistrationOpen, tipeEvent } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    id: { type: String, required: true },
});
const id = computed(() => props.id);
const item = computed(() => kaderisasi.programById(id.value));

const tabs = [
    { key: 'kegiatan', label: 'Kegiatan' },
    { key: 'peserta', label: 'Peserta' },
    { key: 'materi', label: 'Materi' },
    { key: 'nilai', label: 'Nilai' },
    { key: 'administrasi', label: 'Administrasi' },
    { key: 'pengaturan', label: 'Pengaturan Event' },
];
const { tab, setTab } = useQueryTab(tabs);

const deleting = ref(false);
const materialModalOpen = ref(false);

watch(id, () => {
    deleting.value = false;
    materialModalOpen.value = false;
});

const title = computed(() => judulKegiatan(item.value));
const pelaksana = computed(() => kaderisasi.labelPelaksana(item.value));
const assignments = computed(() => kaderisasi.daftarMateri(id.value));
const counts = computed(() => ({
    peserta: kaderisasi.jumlahPeserta(id.value),
    materi: assignments.value.length,
    administrasi: kaderisasi.daftarBerkas(id.value).length,
}));
const predicate = computed(() => kaderisasi.statusPredikatEvent(id.value));
const quotas = computed(() => kaderisasi.kuota(id.value));
const isFormal = computed(() => tipeEvent(item.value) === 'formal');
const registrationOpen = computed(() => isRegistrationOpen(item.value));
const alasanHapus = computed(() => kaderisasi.alasanHapusEvent(id.value));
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

                        <template v-if="registrationOpen">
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
                        <Link v-if="alasanHapus" :href="NOMOR_SERTIFIKAT_PATH" :data="{ event: id, ...(hanyaNomorIppnu ? { tab: 'ippnu' } : {}) }" class="btn-secondary min-h-11">
                            <i class="ph-light ph-certificate" aria-hidden="true"></i>
                            Kelola Nomor Sertifikat
                        </Link>
                        <button v-else class="btn-secondary min-h-11 text-danger" @click="deleting = true">
                            <i class="ph-light ph-trash" aria-hidden="true"></i>
                            Hapus Event
                        </button>
                    </div>
                    <p v-if="alasanHapus" class="mb-4 rounded-xl bg-info-soft px-3 py-2 text-xs text-info">{{ alasanHapus }}</p>
                    <KaderisasiEventForm :item="item" />
                </div>

                <!-- Peserta -->
                <div v-show="tab === 'peserta'" id="panel-peserta" role="tabpanel" aria-labelledby="tab-peserta" tabindex="0">
                    <KaderisasiPeserta :program-id="id" />
                </div>

                <div v-show="tab === 'materi'" id="panel-materi" role="tabpanel" aria-labelledby="tab-materi" tabindex="0" class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><h2 class="text-sm font-bold">Materi Kegiatan</h2><p class="mt-1 text-xs text-muted">Penugasan memakai salinan nama dan skema dari katalog.</p></div>
                        <button v-if="isFormal" type="button" class="btn-secondary min-h-11" @click="materialModalOpen = true"><i class="ph-light ph-sliders-horizontal" aria-hidden="true"></i> Atur Materi</button>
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
                        <button v-if="assignments.length && !predicate.locked" type="button" class="btn-secondary min-h-11" @click="copyPredicate">Salin Predikat Global</button>
                    </div>
                    <KaderisasiNilaiForm v-if="assignments.length" :program-id="id" />
                    <EmptyState v-else icon="ph-lock-key" title="Penilaian belum tersedia" :description="isFormal ? 'Tugaskan materi pada tab Materi sebelum mengisi nilai.' : 'Penilaian katalog tersedia untuk pengkaderan formal.'" />
                </div>

                <div v-show="tab === 'administrasi'" id="panel-administrasi" role="tabpanel" aria-labelledby="tab-administrasi" tabindex="0">
                    <KaderisasiAdministrasiForm :program-id="id" />
                </div>

                <div v-show="tab === 'pengaturan'" id="panel-pengaturan" role="tabpanel" aria-labelledby="tab-pengaturan" tabindex="0">
                    <KaderisasiEventSettings :program-id="id" />
                </div>
            </div>
        </div>

        <KaderisasiMateriModal :open="materialModalOpen" :program-id="id" @close="materialModalOpen = false" />

        <ConfirmModal
            :open="deleting"
            title="Hapus event?"
            :message="`Event “${title}” beserta peserta, materi event, nilai, tim, dan berkasnya akan dihapus dari sesi ini. Akun anggota dan pengaturan global tetap tersimpan.`"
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
