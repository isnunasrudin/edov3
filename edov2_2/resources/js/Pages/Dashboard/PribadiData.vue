<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import AnggotaProfil from '@/Components/AnggotaProfil.vue';
import PribadiBeranda from '@/Components/PribadiBeranda.vue';
import KonteksPimpinan from '@/Components/KonteksPimpinan.vue';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';
import { formatDate } from '@/utils/format';
import { labelStatusPeserta } from '@/utils/kaderisasi';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    bagian: { type: String, required: true },
    profile: { type: Object, default: null },
    openEvents: { type: Array, default: () => [] },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const halaman = computed(() => BAGIAN_PRIBADI[props.bagian]);
const tanpaProfil = computed(() => authUser.value !== null && props.profile === null);
const judulHalaman = computed(() => (tanpaProfil.value ? 'Pilih Pimpinan' : halaman.value.label));
const deskripsiHalaman = computed(() => (
    tanpaProfil.value
        ? 'Pilih pimpinan untuk membuka ruang organisasi.'
        : halaman.value.description
));
const profileSections = ['profil', 'pendidikan', 'keanggotaan'];
const member = computed(() => (props.profile === null ? null : {
    nama: props.profile.name,
    nia: props.profile.nia,
    banom: props.profile.banom,
    domisili: props.profile.address_path ?? props.profile.address,
}));

function daftarKegiatan(event) {
    router.post(`/me/pengkaderan/${event.id}/daftar`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Pendaftaran kegiatan dikirim.'),
        onError: (errors) => showToast(errors.event ?? 'Pendaftaran gagal dikirim.', 'error'),
    });
}

const pendaftaranBatal = ref(null);

function batalkanPendaftaran() {
    const row = pendaftaranBatal.value;
    if (!row) return;
    pendaftaranBatal.value = null;

    router.delete(`/me/pengkaderan/pendaftaran/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Pendaftaran dibatalkan.'),
        onError: (errors) => showToast(errors.event ?? 'Pendaftaran gagal dibatalkan.', 'error'),
    });
}

function ajukanKta() {
    router.post('/me/kta/pengajuan', {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Pengajuan KTA dikirim.'),
        onError: (errors) => showToast(errors.request ?? 'Pengajuan gagal dikirim.', 'error'),
    });
}

const ktaWithdrawal = ref(null);

function batalkanPengajuanKta() {
    const row = ktaWithdrawal.value;
    if (!row) return;
    ktaWithdrawal.value = null;

    router.delete(`/me/kta/pengajuan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Pengajuan KTA dibatalkan.'),
        onError: (errors) => showToast(errors.request ?? 'Pengajuan KTA gagal dibatalkan.', 'error'),
    });
}
</script>

<template>
    <Head :title="`${judulHalaman} · EDO v2`" />
    <PageHeader eyebrow="Pribadi" :title="judulHalaman" :description="deskripsiHalaman" :icon="halaman.icon">
        <template #actions>
            <Link v-if="bagian !== 'beranda'" href="/me" class="btn-secondary btn-sm min-h-10">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Beranda Pribadi
            </Link>
        </template>
    </PageHeader>

    <template v-if="profile">
        <PribadiBeranda v-if="bagian === 'beranda'" :profile="profile" />
        <AnggotaProfil v-else-if="profileSections.includes(bagian)" :key="`profile-${bagian}`" :profile="profile" :section="bagian" class="mt-5" />

        <div v-else-if="bagian === 'kta'" class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div v-if="profile.nia">
                <KtaPreview :member="member" :card="profile.card" />
            </div>
            <EmptyState v-else icon="ph-identification-badge" title="KTA belum tersedia" description="Kartu tanda anggota dapat diterbitkan setelah NIA aktif. Hubungi pengurus jika NIA belum terbit." />

            <aside class="card h-fit p-5">
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">Status kartu</p>
                <dl class="mt-3 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">NIA</dt>
                        <dd class="font-mono font-semibold">{{ profile.nia ?? 'Belum terbit' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Versi kartu</dt>
                        <dd class="font-semibold">{{ profile.card ? `v${profile.card.version}` : 'Belum terbit' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Tanggal terbit</dt>
                        <dd class="font-semibold">{{ profile.card?.issued_at ? formatDate(profile.card.issued_at) : '—' }}</dd>
                    </div>
                </dl>
                <div v-if="profile.card" class="mt-4 rounded-xl bg-elevated/70 p-3">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-muted">Kode verifikasi</p>
                    <p class="mt-1 break-all font-mono text-[11px] font-semibold">{{ profile.card.verification_code }}</p>
                </div>
                <div v-else-if="profile.card_request" class="mt-4 rounded-xl bg-accent-soft/60 p-3">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-accent">Pengajuan KTA</p>
                    <p class="mt-1 text-xs font-semibold">Menunggu konfirmasi pengurus.</p>
                    <button type="button" class="btn-ghost btn-sm mt-2 min-h-10 w-full justify-center text-danger" @click="ktaWithdrawal = profile.card_request">
                        Batalkan Pengajuan
                    </button>
                </div>
                <button v-else-if="profile.nia" type="button" class="btn-primary mt-4 min-h-10 w-full" @click="ajukanKta">
                    <i class="ph-light ph-paper-plane-tilt" aria-hidden="true"></i> Ajukan KTA
                </button>
            </aside>
        </div>

        <template v-else-if="bagian === 'pengkaderan'">
            <div v-if="openEvents.length" class="card mt-5 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold">Kegiatan tersedia</h2>
                        <p class="mt-0.5 text-xs text-muted">Pendaftaran yang sedang dibuka.</p>
                    </div>
                    <span class="badge bg-brand-soft text-brand">{{ openEvents.length }} kegiatan</span>
                </div>
                <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="event in openEvents" :key="event.id" class="flex flex-col rounded-xl border border-line/70 bg-surface p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="badge bg-elevated text-muted">{{ event.code ?? 'Kegiatan' }}</span>
                            <span v-if="event.remaining !== null" class="text-[11px] text-muted">{{ event.remaining }} slot</span>
                        </div>
                        <h3 class="mt-2 text-sm font-semibold">{{ event.name ?? event.code ?? 'Kegiatan kaderisasi' }}</h3>
                        <p class="mt-1 text-[11px] text-muted">{{ event.start_date ? formatDate(event.start_date) : 'Jadwal menyusul' }}</p>
                        <p class="mt-0.5 text-[11px] text-muted">{{ event.location ?? 'Lokasi menyusul' }}</p>
                        <button type="button" class="btn-primary mt-4 min-h-10 w-full" :disabled="event.remaining === 0" @click="daftarKegiatan(event)">
                            <i class="ph-light ph-paper-plane-tilt" aria-hidden="true"></i>
                            {{ event.remaining === 0 ? 'Kuota penuh' : 'Daftar' }}
                        </button>
                    </article>
                </div>
            </div>

            <div class="card mt-4 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold">Riwayat pengkaderan</h2>
                    <p class="mt-0.5 text-xs text-muted">Pendaftaran kegiatan dan sertifikat dari database.</p>
                </div>
                <span class="badge bg-elevated text-muted">{{ profile.trainings.length }} kegiatan</span>
            </div>

            <div v-if="profile.trainings.length" class="overflow-x-auto">
                <table class="tbl min-w-[680px]">
                    <caption class="sr-only">Riwayat pengkaderan akun</caption>
                    <thead class="bg-elevated/70">
                        <tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Status</th><th class="th">Sertifikat</th><th class="th text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="row in profile.trainings" :key="row.id">
                            <td class="td">
                                <p class="text-sm font-semibold">{{ row.event_name ?? row.event }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ row.location ?? 'Lokasi belum diisi' }}</p>
                            </td>
                            <td class="td text-xs">{{ row.start_date ? formatDate(row.start_date) : '—' }}</td>
                            <td class="td text-xs">{{ labelStatusPeserta(row.status) }}</td>
                            <td class="td">
                                <p v-if="row.certificate_number" class="break-all font-mono text-xs font-semibold">{{ row.certificate_number }}</p>
                                <a v-if="row.certificate_file" :href="row.certificate_file.url" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-brand underline">
                                    <i class="ph-light ph-download-simple" aria-hidden="true"></i> Unduh berkas
                                </a>
                                <span v-if="!row.certificate_number && !row.certificate_file" class="text-xs text-muted">—</span>
                            </td>
                            <td class="td text-right">
                                <button v-if="row.can_cancel" type="button" class="btn-ghost btn-sm min-h-10 whitespace-nowrap text-danger" @click="pendaftaranBatal = row">Batalkan Pendaftaran</button>
                                <span v-else class="text-xs text-muted">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-else class="py-10" icon="ph-graduation-cap" title="Belum ada riwayat pengkaderan" description="Pendaftaran kegiatan yang kamu kirim akan tampil di sini." />
            </div>
        </template>
    </template>

    <div v-else-if="authUser" class="mt-6">
        <KonteksPimpinan />
    </div>
    <div v-else class="card mt-6 pb-6 text-center">
        <EmptyState icon="ph-user-circle" title="Belum ada akun aktif" description="Masuk atau buat akun untuk membuka data pribadi Anda." />
        <Link href="/login" class="btn-primary">Masuk</Link>
    </div>

    <ConfirmModal v-if="bagian === 'pengkaderan'" :open="!!pendaftaranBatal" title="Batalkan pendaftaran?"
        subtitle="Pendaftaran akan ditarik dari daftar peserta."
        :message="`Batalkan pendaftaran untuk ${pendaftaranBatal?.event_name ?? pendaftaranBatal?.event ?? 'kegiatan ini'}?`"
        confirm-label="Batalkan Pendaftaran" @close="pendaftaranBatal = null" @confirm="batalkanPendaftaran" />
    <ConfirmModal v-if="bagian === 'kta'" :open="!!ktaWithdrawal" title="Batalkan pengajuan KTA?"
        subtitle="Pengajuan akan ditarik dari antrean pengurus."
        message="Batalkan pengajuan KTA ini?"
        confirm-label="Batalkan Pengajuan" @close="ktaWithdrawal = null" @confirm="batalkanPengajuanKta" />
</template>
