<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import OrgBadge from './OrgBadge.vue';
import KonteksPimpinan from './KonteksPimpinan.vue';
import { initials } from '@/utils/format';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';

const props = defineProps({ profile: { type: Object, required: true } });

const completion = computed(() => props.profile.completion ?? { percentage: 0, filled: 0, total: 0, missing: [] });
const fieldLabels = {
    name: 'Nama',
    gender: 'Jenis kelamin',
    birth_place: 'Tempat lahir',
    birth_date: 'Tanggal lahir',
    joined_year: 'Tahun masuk',
    address: 'Domisili',
    occupation: 'Pekerjaan',
    hobbies: 'Hobi',
    marital_status: 'Status pernikahan',
    national_id: 'NIK',
    email: 'Email',
    telepon: 'Telepon',
    whatsapp: 'WhatsApp',
    education: 'Pendidikan',
};
const missingLabels = computed(() => (completion.value.missing ?? [])
    .map((key) => fieldLabels[key] ?? key)
    .slice(0, 4));

const links = computed(() => [
    { ...BAGIAN_PRIBADI.profil, value: 'Lengkapi data', unit: 'biodata & kontak' },
    { ...BAGIAN_PRIBADI.pendidikan, value: props.profile.education.length, unit: 'riwayat pendidikan' },
    { ...BAGIAN_PRIBADI.pengkaderan, value: props.profile.trainings.length, unit: 'pendaftaran kegiatan' },
    { ...BAGIAN_PRIBADI.keanggotaan, value: props.profile.memberships.length, unit: 'rekam keanggotaan' },
    { ...BAGIAN_PRIBADI.kta, value: props.profile.nia ? (props.profile.card ? `Kartu v${props.profile.card.version}` : 'NIA siap') : 'Belum ada NIA', unit: 'KTA digital' },
]);
</script>

<template>
    <div id="konteks-pimpinan" class="mt-6 space-y-5">
        <section class="card cover-gradient overflow-hidden p-5 text-white sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-lg font-bold ring-1 ring-white/15" aria-hidden="true">
                            <img v-if="profile.photo_url" :src="profile.photo_url" alt="" class="h-full w-full object-cover" />
                            <template v-else>{{ initials(profile.name) }}</template>
                        </span>
                    <div class="min-w-0">
                        <p class="text-xs text-white/70">Akun saya</p>
                        <h2 class="mt-0.5 break-words text-xl font-semibold sm:text-2xl">{{ profile.name }}</h2>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-white/80">
                            <OrgBadge v-if="profile.banom" :org="profile.banom" />
                            <span>{{ profile.nia ? `NIA ${profile.nia}` : 'Belum memiliki NIA' }}</span>
                            <span v-if="profile.address_path || profile.address">· {{ profile.address_path ?? profile.address }}</span>
                        </div>
                    </div>
                </div>
                <Link :href="BAGIAN_PRIBADI.profil.href" class="btn-secondary btn-sm min-h-10"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Lengkapi Profil</Link>
            </div>

            <div class="mt-5 rounded-2xl border border-white/15 bg-white/10 p-3.5">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-white/65">Kelengkapan profil</p>
                        <p class="mt-1 text-[11px] text-white/75">{{ completion.filled }} dari {{ completion.total }} bagian terisi</p>
                    </div>
                    <p class="text-2xl font-semibold tabular-nums">{{ completion.percentage }}%</p>
                </div>
                <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" :aria-valuenow="completion.percentage" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil">
                    <div class="h-full rounded-full bg-white transition-[width] duration-500" :style="{ width: `${completion.percentage}%` }"></div>
                </div>
                <p v-if="missingLabels.length" class="mt-2 text-[10px] text-white/65">Belum diisi: {{ missingLabels.join(', ') }}</p>
                <p v-else class="mt-2 text-[10px] text-white/65">Profil sudah lengkap.</p>
            </div>
        </section>

        <KonteksPimpinan />

        <section>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-bold">Akses cepat</h2>
                <span class="text-[11px] text-muted">Data pribadi dari server</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Link v-for="link in links" :key="link.href" :href="link.href" class="card card-lift flex items-center justify-between gap-3 p-4 hover:border-brand/40">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-muted">{{ link.label }}</p>
                        <p class="mt-1 truncate text-lg font-semibold">{{ link.value }}</p>
                        <p class="text-[11px] text-muted">{{ link.unit }}</p>
                    </div>
                    <i class="ph-light ph-caret-right text-lg text-muted" aria-hidden="true"></i>
                </Link>
            </div>
        </section>
    </div>
</template>
