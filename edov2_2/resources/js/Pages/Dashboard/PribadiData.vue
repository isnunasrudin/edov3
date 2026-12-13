<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AnggotaBiodataForm from '@/Components/AnggotaBiodataForm.vue';
import AnggotaKontak from '@/Components/AnggotaKontak.vue';
import AnggotaPendidikan from '@/Components/AnggotaPendidikan.vue';
import AnggotaPengkaderan from '@/Components/AnggotaPengkaderan.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import PribadiRingkasan from '@/Components/PribadiRingkasan.vue';
import PribadiKeanggotaan from '@/Components/PribadiKeanggotaan.vue';
import AnggotaProfilServer from '@/Components/AnggotaProfilServer.vue';
import PribadiBerandaServer from '@/Components/PribadiBerandaServer.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { anggotaSaya } from '@/stores/sessionDemo';
import { kaderisasi, ringkasanAnggota } from '@/stores/dashboard';
import { usePageQuery } from '@/composables/usePageQuery';
import { BAGIAN_PRIBADI, PRIBADI_PATH } from '@/utils/pribadi';
import { formatDate } from '@/utils/format';
import { judulKegiatan, labelStatusPeserta, registrationOpen } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const props = defineProps({
    bagian: { type: String, required: true },
    member: { type: Object, default: null },
    nia: { type: String, default: null },
    card: { type: Object, default: null },
    trainings: { type: Array, default: () => [] },
    profile: { type: Object, default: null },
});
const profileSections = ['profil', 'pendidikan', 'keanggotaan'];
const profileMode = computed(() => props.profile !== null && profileSections.includes(props.bagian));
const serverMode = computed(() => props.member !== null);
const serverMember = computed(() => (props.member === null ? null : {
    nama: props.member.name,
    nia: props.nia,
    banom: props.member.banom,
    kecamatan: null,
}));
const halaman = computed(() => BAGIAN_PRIBADI[props.bagian]);
const { query, replaceQuery } = usePageQuery();
const registrationId = computed(() => props.bagian === 'pengkaderan' ? query.value.get('t') : null);
const loginHref = computed(() => registrationId.value === null ? '/login' : `/login?t=${encodeURIComponent(registrationId.value)}`);
const info = computed(() => anggotaSaya.value ? ringkasanAnggota(anggotaSaya.value) : null);
const kegiatanTerbuka = computed(() => {
    if (!anggotaSaya.value || props.bagian !== 'pengkaderan') return [];
    const milikSaya = new Set(kaderisasi.riwayatAnggota(anggotaSaya.value.id).map((row) => row.programId));
    return kaderisasi.events.filter((row) => registrationOpen(row) && !milikSaya.has(row.id))
        .sort((a, b) => a.tanggal.localeCompare(b.tanggal))
        .map((row) => ({ value: row.id, label: judulKegiatan(row), description: `${formatDate(row.tanggal)} · ${kaderisasi.labelPelaksana(row)}` }));
});
</script>

<template>
    <Head :title="`${halaman.label} · EDO v2`" />
    <PageHeader eyebrow="Pribadi" :title="halaman.label" :description="halaman.description" :icon="halaman.icon">
        <template #actions>
            <Link v-if="bagian !== 'beranda'" :href="PRIBADI_PATH" class="btn-secondary btn-sm min-h-10">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Beranda Pribadi
            </Link>
        </template>
    </PageHeader>

    <PribadiBerandaServer v-if="profile && bagian === 'beranda'" :profile="profile" />
    <AnggotaProfilServer v-else-if="profileMode" :key="`profile-${bagian}`" class="mt-6" :profile="profile" />
    <div v-else-if="anggotaSaya || serverMode" :key="serverMode ? `server-${bagian}` : anggotaSaya.id">
        <PribadiRingkasan v-if="bagian === 'beranda'" :anggota="anggotaSaya" />
        <div v-else class="card mt-6 p-4 sm:p-6">
            <template v-if="bagian === 'profil'">
                <AnggotaKontak :anggota-id="anggotaSaya.id" mandiri />
                <AnggotaBiodataForm :item="anggotaSaya" class="mt-6 border-t border-line pt-6" />
            </template>
            <AnggotaPendidikan v-else-if="bagian === 'pendidikan'" :anggota-id="anggotaSaya.id" />
            <PribadiKeanggotaan v-else-if="bagian === 'keanggotaan'" :anggota-id="anggotaSaya.id" />

            <template v-else-if="bagian === 'pengkaderan'">
                <div v-if="serverMode" class="space-y-3">
                    <p class="text-xs text-muted">Riwayat pendaftaran kegiatan dan sertifikat dari database.</p>
                    <div v-if="trainings.length" class="overflow-x-auto">
                        <table class="tbl min-w-[640px]">
                            <caption class="sr-only">Riwayat pengkaderan akun</caption>
                            <thead class="bg-elevated/70">
                                <tr><th scope="col" class="th">Kegiatan</th><th scope="col" class="th">Tanggal</th><th scope="col" class="th">Status</th><th scope="col" class="th">Sertifikat</th></tr>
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

                <template v-if="!serverMode">
                    <div class="mb-5 rounded-xl border border-line bg-elevated/50 p-3 sm:p-4">
                        <SearchSelect v-if="kegiatanTerbuka.length" id="pribadi-kegiatan-terbuka" :model-value="null" label="Pendaftaran Kegiatan Terbuka"
                            :options="kegiatanTerbuka" :clearable="false" placeholder="Pilih kegiatan untuk mendaftar" search-placeholder="Cari kegiatan atau pelaksana…"
                            @update:model-value="replaceQuery({ t: $event })" />
                        <p v-else class="text-xs text-muted">Tidak ada kegiatan terbuka lain yang bisa Anda daftari saat ini.</p>
                    </div>
                    <AnggotaPengkaderan :anggota-id="anggotaSaya.id" is-self :registration-id="registrationId" @dismiss="replaceQuery({ t: null })" />
                </template>
            </template>

            <template v-else-if="bagian === 'kta'">
                <template v-if="serverMode">
                    <template v-if="nia">
                        <p class="mb-4 text-xs text-muted">Pratinjau dari NIA server. Kartu versi {{ card?.version ?? 'belum terbit' }}<span v-if="card"> · {{ card.verification_code }}</span>.</p>
                        <KtaPreview class="max-w-lg" :member="serverMember" />
                    </template>
                    <EmptyState v-else icon="ph-identification-badge" title="Belum memiliki NIA" description="Hubungi pengurus untuk menerbitkan Nomor Induk Anggota." />
                </template>
                <template v-else>
                    <template v-if="info.nia">
                        <p class="mb-4 text-xs text-muted">Kartu berikut adalah pratinjau. Pengajuan dan penerbitan resmi belum tersedia dalam demo ini.</p>
                        <KtaPreview class="max-w-lg" :member="{ ...anggotaSaya, ...info }" />
                    </template>
                    <EmptyState v-else icon="ph-identification-badge" title="Belum memiliki NIA" description="Pratinjau kartu tersedia setelah akun Anda memiliki Nomor Induk Anggota." />
                </template>
            </template>
        </div>
    </div>
    <div v-else class="card mt-6 pb-6 text-center">
        <EmptyState icon="ph-user-circle" title="Belum ada akun demo aktif" description="Masuk atau buat akun demo untuk membuka data pribadi Anda." />
        <Link :href="loginHref" class="btn-primary">Masuk Demo</Link>
    </div>
</template>
