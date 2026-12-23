<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { batalkanSplashAktif, mulaiSplashRuang } from '@/utils/navigationSplash';
import { formatNumber } from '@/utils/format';
import { DATA_SAYA } from '@/utils/pribadi';
import { ARSIP_SURAT, JENIS_SURAT_PATH, NOMOR_SERTIFIKAT_PATH, PENGATURAN_PERSURATAN_PATH, PENGATURAN_SERTIFIKAT_PATH, PENGESAHAN_PATH, PERSURATAN_PATH, TEMPLATE_SURAT_PATH } from '@/utils/persuratan';

defineProps({
    open: { type: Boolean, default: false },
    pribadi: { type: Boolean, default: false },
});

defineEmits(['close']);

const page = usePage();
const hasProfile = computed(() => Boolean(page.props.hasMemberProfile));
const logo = '/images/edo.png';
const currentPath = computed(() => (page.url || '/').split(/[?#]/, 1)[0]);
const konteks = computed(() => page.props.context ?? null);
const konteksAktif = computed(() => (konteks.value?.units ?? []).find((unit) => unit.id === konteks.value?.active_organizational_unit_id) ?? null);
const hasContext = computed(() => Boolean(konteks.value?.active_organizational_unit_id));
const navCounts = computed(() => page.props.navCounts ?? {});
const pendingSurat = computed(() => Number(navCounts.value.drafts ?? 0));
const totalAnggota = computed(() => Number(navCounts.value.members ?? 0));
const totalPimpinanAgregat = computed(() => Number(navCounts.value.units ?? 0));
function switchMode() {
    mulaiSplashRuang('PERSONAL');

    router.post('/sh3d0w/mode', { mode: 'PERSONAL' }, {
        showProgress: false,
        onError: () => batalkanSplashAktif(),
        onHttpException: () => batalkanSplashAktif(),
        onNetworkError: () => batalkanSplashAktif(),
    });
}

const subjudul = computed(() => (
    konteksAktif.value?.name
    ?? (hasContext.value ? 'Ruang Pimpinan' : 'Pilih Pimpinan')
));

const suratLinks = [
    ARSIP_SURAT.masuk,
    ARSIP_SURAT.keluar,
    { href: PENGESAHAN_PATH, label: 'Pengesahan', icon: 'ph-seal-check' },
    { href: TEMPLATE_SURAT_PATH, label: 'Template Surat', icon: 'ph-files' },
    { href: NOMOR_SERTIFIKAT_PATH, label: 'Nomor Sertifikat', icon: 'ph-certificate' },
];
const persuratanExpanded = ref(true);
const activeSuratHref = computed(() => {
    if (currentPath.value === PERSURATAN_PATH) return (ARSIP_SURAT[page.props.jenis] ?? ARSIP_SURAT.masuk).href;
    if (currentPath.value === PENGATURAN_SERTIFIKAT_PATH) return NOMOR_SERTIFIKAT_PATH;
    if (currentPath.value === PENGESAHAN_PATH || currentPath.value.startsWith(`${PENGESAHAN_PATH}/`) || currentPath.value.startsWith(`${PERSURATAN_PATH}/pengajuan`)) return PENGESAHAN_PATH;
    return currentPath.value;
});
watch(activeSuratHref, (href) => {
    if (suratLinks.some((link) => link.href === href)) persuratanExpanded.value = true;
});

const links = [
    { href: '/sh3d0w/anggota', label: 'Data Anggota', icon: 'ph-users-three', route: 'anggota' },
    { href: '/sh3d0w/pimpinan', label: 'Manajemen Pimpinan', icon: 'ph-identification-card', route: 'pimpinan' },
    { href: '/sh3d0w/kaderisasi', label: 'Kaderisasi', icon: 'ph-graduation-cap', route: 'kaderisasi' },
];

const masterLinks = [
    { href: '/sh3d0w/jenis-jabatan', label: 'Jenis Jabatan', icon: 'ph-list-dashes' },
    { href: JENIS_SURAT_PATH, label: 'Jenis Surat', icon: 'ph-tag' },
    { href: PENGATURAN_PERSURATAN_PATH, label: 'Pengaturan Persuratan', icon: 'ph-sliders-horizontal' },
    { href: '/sh3d0w/alamat', label: 'Alamat', icon: 'ph-tree-structure' },
];

const serviceLinks = [
    { href: '/sh3d0w/sinkronisasi', label: 'Sinkronisasi', icon: 'ph-arrows-clockwise' },
    { href: '/sh3d0w/kta', label: 'Kartu Anggota', icon: 'ph-identification-badge' },
];

function isActive(href) {
    if (href === '/sh3d0w') return currentPath.value === href;
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}
</script>

<template>
    <aside id="sidebar" :class="[
        'fixed inset-y-0 left-0 z-50 flex w-[16.5rem] -translate-x-full flex-col overflow-hidden border-r border-line/70 transition-transform duration-500 ease-[cubic-bezier(0.32,0.72,0,1)] lg:inset-y-3 lg:left-3 lg:rounded-[1.75rem] lg:border lg:shadow-[0_36px_80px_-48px_rgba(15,23,42,0.6)] lg:translate-x-0',
        pribadi ? 'bg-surface/90 backdrop-blur-2xl' : 'sidebar-pimpinan',
        open ? 'translate-x-0' : '',
    ]" aria-label="Navigasi samping">
        <div class="flex items-center gap-3 px-5 py-5">
            <div class="shrink-0" :class="{ 'grid size-10 place-items-center rounded-xl bg-white': !pribadi }">
                <img :src="logo" alt="" class="w-auto" :class="pribadi ? 'h-10' : 'h-8'" />
            </div>
            <div class="min-w-0">
                <p class="text-[15px] font-extrabold leading-none tracking-tight text-ink">
                    EDO<span class="ml-0.5 align-super text-[9px] font-bold text-brand">v2</span>
                </p>
                <p class="mt-1 truncate text-[10px] text-muted">{{ pribadi ? 'Ruang Pribadi' : subjudul }}</p>
            </div>
            <button class="icon-btn-sm ml-auto lg:hidden" aria-label="Tutup menu" @click="$emit('close')">
                <i class="ph-light ph-x text-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="px-3 pb-2">
            <button v-if="!pribadi" type="button" class="nav-link w-full cursor-pointer border border-line/70 bg-elevated/50 text-left"
                @click="switchMode(); $emit('close')">
                <i class="ph-light ph-user-circle text-lg" aria-hidden="true"></i>
                <span>Buka Ruang Pribadi</span>
                <i class="ph-light ph-arrow-up-right ml-auto text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <nav v-if="pribadi" class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi pribadi">
            <p class="px-3 pb-2 pt-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Utama</p>
            <Link href="/me" :class="['nav-link', { 'is-active': currentPath === '/me' }]"
                :aria-current="currentPath === '/me' ? 'page' : undefined" @click="$emit('close')">
                <i class="ph-light ph-house text-lg" aria-hidden="true"></i> Beranda Pribadi
            </Link>
            <template v-if="hasProfile">
                <p class="px-3 pb-2 pt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Data Saya</p>
                <Link v-for="link in DATA_SAYA" :key="link.href" :href="link.href"
                    :class="['nav-link', { 'is-active': isActive(link.href) }]"
                    :aria-current="isActive(link.href) ? 'page' : undefined" @click="$emit('close')">
                    <i :class="['ph-light text-lg', link.icon]" aria-hidden="true"></i> {{ link.label }}
                </Link>
            </template>
        </nav>
        <nav v-else class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Navigasi pimpinan">
            <p class="px-3 pb-2 pt-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                Utama
            </p>
            <Link href="/sh3d0w" :class="['nav-link', { 'is-active': isActive('/sh3d0w') }]"
                :aria-current="isActive('/sh3d0w') ? 'page' : undefined" @click="$emit('close')">
                <i class="ph-light ph-squares-four text-lg" aria-hidden="true"></i>
                <span>Ringkasan</span>
            </Link>

            <p class="px-3 pb-2 pt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                Manajemen
            </p>
            <button type="button"
                :class="['nav-link w-full cursor-pointer text-left', { 'text-brand': isActive(PERSURATAN_PATH) && !isActive(PENGATURAN_PERSURATAN_PATH) }]"
                :aria-expanded="persuratanExpanded" aria-controls="sidebar-persuratan"
                @click="persuratanExpanded = !persuratanExpanded">
                <i class="ph-light ph-envelope-simple text-lg" aria-hidden="true"></i>
                <span>Persuratan</span>
                <span class="ml-auto rounded-md bg-elevated px-1.5 py-0.5 font-mono text-[10px] font-bold text-muted"
                    :aria-label="`${pendingSurat} surat menunggu`">{{ pendingSurat }}</span>
                <i :class="['ph-light ph-caret-down text-sm transition-transform', { '-rotate-90': !persuratanExpanded }]"
                    aria-hidden="true"></i>
            </button>
            <ul id="sidebar-persuratan" v-show="persuratanExpanded"
                class="mb-1 ml-5 space-y-0.5 border-l border-line pl-2">
                <li v-for="link in suratLinks" :key="link.href">
                    <Link :href="link.href"
                        :class="['nav-link min-h-10 gap-2 text-xs', { 'is-active': activeSuratHref === link.href }]"
                        :aria-current="activeSuratHref === link.href ? 'page' : undefined" @click="$emit('close')">
                        <i :class="['ph-light text-base', link.icon]" aria-hidden="true"></i>
                        <span>{{ link.label }}</span>
                    </Link>
                </li>
            </ul>
            <Link v-for="link in links" :key="link.href" :href="link.href"
                :class="['nav-link', { 'is-active': isActive(link.href) }]"
                :aria-current="isActive(link.href) ? 'page' : undefined" @click="$emit('close')">
                <i :class="['ph-light text-lg', link.icon]" aria-hidden="true"></i>
                <span>{{ link.label }}</span>
                <span v-if="link.route === 'anggota'"
                    class="ml-auto rounded-md bg-elevated px-1.5 py-0.5 font-mono text-[10px] font-bold text-muted">
                    {{ formatNumber(totalAnggota) }}
                </span>
                <span v-else-if="link.route === 'pimpinan'"
                    class="ml-auto rounded-md bg-elevated px-1.5 py-0.5 font-mono text-[10px] font-bold text-muted">
                    {{ formatNumber(totalPimpinanAgregat) }}
                </span>
            </Link>

            <p class="px-3 pb-2 pt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                Data Master
            </p>
            <Link v-for="link in masterLinks" :key="link.href" :href="link.href"
                :class="['nav-link', { 'is-active': isActive(link.href) }]"
                :aria-current="isActive(link.href) ? 'page' : undefined" @click="$emit('close')">
                <i :class="['ph-light text-lg', link.icon]" aria-hidden="true"></i>
                <span>{{ link.label }}</span>
            </Link>

            <p class="px-3 pb-2 pt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                Layanan
            </p>
            <Link v-for="link in serviceLinks" :key="link.href" :href="link.href"
                :class="['nav-link', { 'is-active': isActive(link.href) }]"
                :aria-current="isActive(link.href) ? 'page' : undefined" @click="$emit('close')">
                <i :class="['ph-light text-lg', link.icon]" aria-hidden="true"></i>
                <span>{{ link.label }}</span>
            </Link>
            <a href="https://wiki.pelajartrenggalek.or.id" target="_blank" rel="noopener noreferrer" class="nav-link"
                @click="$emit('close')">
                <i class="ph-light ph-book-open text-lg" aria-hidden="true"></i>
                <span>EDOPedia</span>
                <i class="ph-light ph-arrow-up-right ml-auto text-sm" aria-hidden="true"></i>
            </a>
        </nav>
    </aside>
</template>
