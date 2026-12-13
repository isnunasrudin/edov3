<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import OrgBadge from './OrgBadge.vue';
import KonteksPimpinan from './KonteksPimpinan.vue';
import { initials } from '@/utils/format';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';

const props = defineProps({ profile: { type: Object, required: true } });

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
        <div class="max-w-md">
            <KonteksPimpinan />
        </div>
        <section class="card cover-gradient overflow-hidden p-5 text-white sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-lg font-bold ring-1 ring-white/15" aria-hidden="true">{{ initials(profile.name) }}</span>
                    <div class="min-w-0">
                        <p class="text-xs text-white/70">Akun saya</p>
                        <h2 class="mt-0.5 break-words text-xl font-semibold sm:text-2xl">{{ profile.name }}</h2>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-white/80">
                            <OrgBadge v-if="profile.banom" :org="profile.banom" />
                            <span>{{ profile.nia ? `NIA ${profile.nia}` : 'Belum memiliki NIA' }}</span>
                        </div>
                    </div>
                </div>
                <Link :href="BAGIAN_PRIBADI.profil.href" class="btn-secondary btn-sm min-h-10"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Lengkapi Profil</Link>
            </div>
        </section>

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
    </div>
</template>
