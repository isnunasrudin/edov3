<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import AnggotaProfilServer from '@/Components/AnggotaProfilServer.vue';
import PribadiBerandaServer from '@/Components/PribadiBerandaServer.vue';
import KonteksPimpinan from '@/Components/KonteksPimpinan.vue';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';
import { formatDate } from '@/utils/format';
import { labelStatusPeserta } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    bagian: { type: String, required: true },
    profile: { type: Object, default: null },
    member: { type: Object, default: null },
    nia: { type: String, default: null },
    card: { type: Object, default: null },
    trainings: { type: Array, default: () => [] },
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
const serverMember = computed(() => (props.profile === null ? null : {
    nama: props.profile.name,
    nia: props.profile.nia,
    banom: props.profile.banom,
    kecamatan: null,
}));
</script>

<template>
    <Head :title="`${judulHalaman} · EDO v2`" />
    <PageHeader eyebrow="Pribadi" :title="judulHalaman" :description="deskripsiHalaman" :icon="halaman.icon">
        <template #actions>
            <Link v-if="bagian !== 'beranda'" href="/dashboard" class="btn-secondary btn-sm min-h-10">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Beranda Pribadi
            </Link>
        </template>
    </PageHeader>

    <template v-if="profile">
        <PribadiBerandaServer v-if="bagian === 'beranda'" :profile="profile" />
        <AnggotaProfilServer v-else-if="profileSections.includes(bagian)" :key="`profile-${bagian}`" class="mt-6" :profile="profile" />

        <div v-else-if="bagian === 'kta'" class="card mt-6 p-4 sm:p-6">
            <template v-if="profile.nia">
                <p class="mb-4 text-xs text-muted">Pratinjau dari NIA server. Kartu versi {{ card?.version ?? 'belum terbit' }}<span v-if="card"> · {{ card.verification_code }}</span>.</p>
                <KtaPreview class="max-w-lg" :member="serverMember" />
            </template>
            <EmptyState v-else icon="ph-identification-badge" title="Belum memiliki NIA" description="Hubungi pengurus untuk menerbitkan Nomor Induk Anggota." />
        </div>

        <div v-else-if="bagian === 'pengkaderan'" class="card mt-6 p-4 sm:p-6">
            <p class="text-xs text-muted">Riwayat pendaftaran kegiatan dan sertifikat dari database.</p>
            <div v-if="trainings.length" class="mt-4 overflow-x-auto">
                <table class="tbl min-w-[640px]">
                    <caption class="sr-only">Riwayat pengkaderan akun</caption>
                    <thead class="bg-elevated/70">
                        <tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Status</th><th class="th">Sertifikat</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="row in trainings" :key="row.id">
                            <td class="td"><p class="text-sm font-semibold">{{ row.event_name ?? row.event }}</p><p class="text-[11px] text-muted">{{ row.location }}</p></td>
                            <td class="td text-xs">{{ formatDate(row.start_date) }}</td>
                            <td class="td text-xs">{{ labelStatusPeserta(row.status) }}</td>
                            <td class="td">
                                <p v-if="row.certificate_number" class="break-all font-mono text-xs font-semibold">{{ row.certificate_number }}</p>
                                <a v-if="row.certificate_file" :href="row.certificate_file.url" class="text-xs font-semibold text-brand underline">Unduh berkas</a>
                                <span v-if="!row.certificate_number && !row.certificate_file" class="text-xs text-muted">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-else icon="ph-graduation-cap" title="Belum ada riwayat pengkaderan" description="Pendaftaran kegiatan yang disetujui akan tampil di sini." />
        </div>
    </template>

    <div v-else-if="authUser" class="mt-6 max-w-md">
        <KonteksPimpinan />
    </div>
    <div v-else class="card mt-6 pb-6 text-center">
        <EmptyState icon="ph-user-circle" title="Belum ada akun aktif" description="Masuk atau buat akun untuk membuka data pribadi Anda." />
        <Link href="/login" class="btn-primary">Masuk</Link>
    </div>
</template>
