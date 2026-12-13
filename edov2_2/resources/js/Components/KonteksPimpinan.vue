<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { batalkanSplashAktif, mulaiSplashRuang } from '@/utils/navigationSplash';

const page = usePage();
const konteks = computed(() => page.props.context ?? null);
const units = computed(() => konteks.value?.units ?? []);
const aktif = computed(() => units.value.find((unit) => unit.id === konteks.value?.active_organizational_unit_id) ?? null);
const query = ref('');
const tampilDaftar = ref(!aktif.value);

watch(aktif, (value) => {
    tampilDaftar.value = !value;
});

const filtered = computed(() => {
    const term = query.value.toLowerCase().trim();

    if (!term) return units.value;

    return units.value.filter((unit) => {
        const haystack = [
            unit.name,
            unit.level,
            unit.organization_code,
            ...(unit.role_labels ?? []),
            ...(unit.memberships ?? []).map((membership) => membership.position),
        ].filter(Boolean).join(' ').toLowerCase();

        return haystack.includes(term);
    });
});

function pilih(unit) {
    if (unit.id === aktif.value?.id) return;

    mulaiSplashRuang('ORGANIZATION');

    router.post('/dashboard/konteks', {
        organizational_unit_id: unit.id,
        membership_id: unit.memberships?.[0]?.id ?? null,
    }, {
        preserveScroll: true,
        showProgress: false,
        onError: () => batalkanSplashAktif(),
        onHttpException: () => batalkanSplashAktif(),
        onNetworkError: () => batalkanSplashAktif(),
    });
}

function keluar() {
    mulaiSplashRuang('PERSONAL');

    router.delete('/dashboard/konteks', {
        preserveScroll: true,
        showProgress: false,
        onError: () => batalkanSplashAktif(),
        onHttpException: () => batalkanSplashAktif(),
        onNetworkError: () => batalkanSplashAktif(),
    });
}

function periode(unit) {
    const membership = unit.memberships?.[0];

    if (!membership) return null;

    const years = [membership.start_year, membership.end_year].filter(Boolean);

    return years.length ? years.join('–') : null;
}
</script>

<template>
    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">Peran aktif</p>
                <h2 class="mt-1 text-sm font-bold">Pilih pimpinan</h2>
                <p v-if="aktif" class="mt-1 truncate text-xs text-muted">
                    Sedang di <span class="font-semibold text-ink">{{ aktif.name }}</span>
                </p>
                <p v-else-if="units.length" class="mt-1 text-xs text-muted">
                    Pilih salah satu peran untuk membuka ruang organisasi.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <span class="badge bg-elevated text-muted">{{ units.length }} peran</span>
                <button v-if="aktif" type="button" class="btn-secondary btn-sm min-h-9" @click="keluar">
                    <i class="ph-light ph-sign-out text-base" aria-hidden="true"></i> Keluar dari pimpinan
                </button>
                <button v-if="aktif" type="button" class="btn-secondary btn-sm min-h-9" @click="tampilDaftar = !tampilDaftar">
                    <i class="ph-light ph-arrows-left-right text-base" aria-hidden="true"></i> {{ tampilDaftar ? 'Tutup' : 'Ganti peran' }}
                </button>
            </div>
        </div>

        <div v-if="units.length && tampilDaftar" class="p-3 sm:p-4">
            <div v-if="units.length > 6" class="relative mb-3">
                <label for="konteks-cari" class="sr-only">Cari pimpinan atau peran</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="konteks-cari" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari pimpinan, jabatan, atau peran…" autocomplete="off" />
            </div>

            <ul v-if="filtered.length" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                <li v-for="unit in filtered" :key="unit.id">
                    <button
                        type="button"
                        :class="[
                            'group flex h-full w-full cursor-pointer items-start gap-3 rounded-xl border p-3 text-left transition duration-300',
                            unit.id === aktif?.id
                                ? 'border-brand/40 bg-brand-soft/60'
                                : 'border-line/70 bg-surface hover:border-brand/30 hover:bg-elevated/70',
                        ]"
                        :aria-pressed="unit.id === aktif?.id"
                        @click="pilih(unit)"
                    >
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-elevated font-mono text-[10px] font-bold uppercase text-brand">
                            {{ unit.level }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="line-clamp-2 text-sm font-semibold leading-snug">{{ unit.name }}</span>
                                <span class="badge bg-elevated text-muted">{{ unit.organization_code }}</span>
                            </span>
                            <span class="mt-1 block truncate text-[11px] text-muted">
                                {{ (unit.role_labels ?? []).join(' · ') }}
                            </span>
                            <span v-if="unit.memberships?.[0]?.position || periode(unit)" class="mt-1 block truncate text-[11px] text-muted">
                                <span v-if="unit.memberships?.[0]?.position">{{ unit.memberships[0].position }}</span>
                                <span v-if="periode(unit)"> · {{ periode(unit) }}</span>
                            </span>
                        </span>
                        <span v-if="unit.id === aktif?.id" class="badge shrink-0 bg-brand-soft text-brand">
                            <i class="ph-light ph-check-circle" aria-hidden="true"></i> Aktif
                        </span>
                        <i v-else class="ph-light ph-arrow-right mt-1 shrink-0 text-base text-muted transition group-hover:translate-x-0.5 group-hover:text-brand" aria-hidden="true"></i>
                    </button>
                </li>
            </ul>

            <div v-else class="rounded-xl border border-dashed border-line/70 px-4 py-8 text-center">
                <p class="text-xs font-semibold">Peran tidak ditemukan</p>
                <p class="mt-1 text-[11px] text-muted">Coba kata kunci lain.</p>
            </div>
        </div>

        <div v-else-if="!units.length" class="px-4 py-8 text-center sm:px-5">
            <i class="ph-light ph-buildings text-2xl text-muted" aria-hidden="true"></i>
            <p class="mt-2 text-xs font-semibold">Belum ada peran untuk akun ini</p>
            <p class="mt-1 text-[11px] text-muted">Hubungi Admin Aplikasi untuk mendapat penugasan pada unit organisasi.</p>
        </div>
    </section>
</template>
