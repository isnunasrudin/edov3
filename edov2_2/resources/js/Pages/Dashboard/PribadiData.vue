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
import SearchSelect from '@/Components/SearchSelect.vue';
import { anggotaSaya } from '@/stores/sessionDemo';
import { kaderisasi, ringkasanAnggota } from '@/stores/dashboard';
import { usePageQuery } from '@/composables/usePageQuery';
import { BAGIAN_PRIBADI, PRIBADI_PATH } from '@/utils/pribadi';
import { formatDate } from '@/utils/format';
import { judulKegiatan, registrationOpen } from '@/utils/kaderisasi';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const props = defineProps({ bagian: { type: String, required: true } });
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

    <div v-if="anggotaSaya" :key="anggotaSaya.id">
        <PribadiRingkasan v-if="bagian === 'beranda'" :anggota="anggotaSaya" />
        <div v-else class="card mt-6 p-4 sm:p-6">
            <template v-if="bagian === 'profil'">
                <AnggotaKontak :anggota-id="anggotaSaya.id" mandiri />
                <AnggotaBiodataForm :item="anggotaSaya" class="mt-6 border-t border-line pt-6" />
            </template>
            <AnggotaPendidikan v-else-if="bagian === 'pendidikan'" :anggota-id="anggotaSaya.id" />
            <PribadiKeanggotaan v-else-if="bagian === 'keanggotaan'" :anggota-id="anggotaSaya.id" />

            <template v-else-if="bagian === 'pengkaderan'">
                <div class="mb-5 rounded-xl border border-line bg-elevated/50 p-3 sm:p-4">
                    <SearchSelect v-if="kegiatanTerbuka.length" id="pribadi-kegiatan-terbuka" :model-value="null" label="Pendaftaran Kegiatan Terbuka"
                        :options="kegiatanTerbuka" :clearable="false" placeholder="Pilih kegiatan untuk mendaftar" search-placeholder="Cari kegiatan atau pelaksana…"
                        @update:model-value="replaceQuery({ t: $event })" />
                    <p v-else class="text-xs text-muted">Tidak ada kegiatan terbuka lain yang bisa Anda daftari saat ini.</p>
                </div>
                <AnggotaPengkaderan :anggota-id="anggotaSaya.id" is-self :registration-id="registrationId" @dismiss="replaceQuery({ t: null })" />
            </template>

            <template v-else-if="bagian === 'kta'">
                <template v-if="info.nia">
                    <p class="mb-4 text-xs text-muted">Kartu berikut adalah pratinjau. Pengajuan dan penerbitan resmi belum tersedia dalam demo ini.</p>
                    <KtaPreview class="max-w-lg" :member="{ ...anggotaSaya, ...info }" />
                </template>
                <EmptyState v-else icon="ph-identification-badge" title="Belum memiliki NIA" description="Pratinjau kartu tersedia setelah akun Anda memiliki Nomor Induk Anggota." />
            </template>
        </div>
    </div>
    <div v-else class="card mt-6 pb-6 text-center">
        <EmptyState icon="ph-user-circle" title="Belum ada akun demo aktif" description="Masuk atau buat akun demo untuk membuka data pribadi Anda." />
        <Link :href="loginHref" class="btn-primary">Masuk Demo</Link>
    </div>
</template>
