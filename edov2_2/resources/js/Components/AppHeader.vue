<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SearchPalette from './SearchPalette.vue';
import ThemeToggle from './ThemeToggle.vue';
import NotificationMenu from './NotificationMenu.vue';
import UserMenu from './UserMenu.vue';
import { ARSIP_SURAT, JENIS_SURAT_PATH, NOMOR_SERTIFIKAT_PATH, PENGATURAN_PERSURATAN_PATH, PENGATURAN_SERTIFIKAT_PATH, PERSURATAN_PATH, TEMPLATE_SURAT_PATH } from '@/utils/persuratan';

import { BAGIAN_PRIBADI } from '@/utils/pribadi';

const props = defineProps({
    sidebarOpen: { type: Boolean, default: false },
    pribadi: { type: Boolean, default: false },
});

defineEmits(['toggle-sidebar']);

const page = usePage();

const titles = {
    '/dashboard': 'Ringkasan Organisasi',
    [ARSIP_SURAT.masuk.href]: ARSIP_SURAT.masuk.label,
    [ARSIP_SURAT.keluar.href]: ARSIP_SURAT.keluar.label,
    [TEMPLATE_SURAT_PATH]: 'Template Surat',
    [NOMOR_SERTIFIKAT_PATH]: 'Nomor Sertifikat',
    [PENGATURAN_SERTIFIKAT_PATH]: 'Pengaturan Nomor Sertifikat',
    [PENGATURAN_PERSURATAN_PATH]: 'Pengaturan Persuratan',
    '/dashboard/persuratan/tulis': 'Tulis Surat',
    '/dashboard/anggota': 'Data Anggota',
    ...Object.fromEntries(Object.values(BAGIAN_PRIBADI).map(({ href, label }) => [href, label])),
    '/dashboard/pimpinan': 'Manajemen Pimpinan',
    '/dashboard/kaderisasi': 'Kaderisasi',
    '/dashboard/kaderisasi/pengaturan': 'Pengaturan Pengkaderan',
    '/dashboard/impersonate': 'Impersonate',
    '/dashboard/sinkronisasi': 'Sinkronisasi SISTA & Sirekan',
    '/dashboard/kta': 'Kartu Tanda Anggota',
    '/dashboard/jenis-jabatan': 'Jenis Jabatan',
    [JENIS_SURAT_PATH]: 'Jenis Surat',
    '/dashboard/alamat': 'Alamat',
};

const currentPath = computed(() => (page.url || '/').split(/[?#]/, 1)[0]);
const hasContext = computed(() => Boolean(page.props.context?.active_organizational_unit_id));
const pageTitle = computed(() => {
    if (currentPath.value === '/dashboard') {
        if (!props.pribadi) return hasContext.value ? 'Ringkasan Organisasi' : 'Pilih Pimpinan';

        return page.props.hasMemberProfile ? 'Beranda Pribadi' : 'Pilih Pimpinan';
    }
    if (currentPath.value === PERSURATAN_PATH) return (ARSIP_SURAT[page.props.jenis] ?? ARSIP_SURAT.masuk).label;
    if (titles[currentPath.value]) return titles[currentPath.value];
    if (currentPath.value.startsWith('/dashboard/pimpinan/')) return 'Detail Pimpinan';
    if (currentPath.value.startsWith('/dashboard/anggota/')) return 'Detail Anggota';
    if (currentPath.value.startsWith('/dashboard/kaderisasi/')) return 'Detail Kaderisasi';

    return 'EDO v2';
});
</script>

<template>
    <header class="sticky top-0 z-30 px-3 pt-3 sm:px-5 lg:px-6">
        <div
            class="flex h-16 items-center gap-2 rounded-full border border-line/70 bg-surface/75 px-2.5 shadow-[0_20px_44px_-30px_rgba(15,23,42,0.45)] backdrop-blur-2xl sm:gap-3 sm:px-3.5"
        >
            <button
                class="icon-btn shrink-0 lg:hidden"
                aria-label="Buka menu navigasi"
                :aria-expanded="sidebarOpen"
                aria-controls="sidebar"
                @click="$emit('toggle-sidebar')"
            >
                <i class="ph-light ph-list text-lg" aria-hidden="true"></i>
            </button>

            <div class="hidden min-w-0 md:block">
                <p class="truncate text-[11px] text-muted">EDO v2 · {{ pribadi ? 'Ruang Pribadi' : 'Ruang Pimpinan' }}</p>
                <h1 class="truncate text-sm font-bold">{{ pageTitle }}</h1>
            </div>

            <SearchPalette v-if="!pribadi" />
            <div v-else class="flex-1" aria-hidden="true"></div>

            <ThemeToggle />

            <NotificationMenu v-if="!pribadi" />

            <UserMenu :pribadi="pribadi" />
        </div>
    </header>
</template>
