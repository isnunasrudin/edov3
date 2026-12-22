import { router } from '@inertiajs/vue3';
import { nextTick, shallowRef } from 'vue';
import { EDITOR_SURAT_BARU_PATH, EDITOR_SURAT_PATH, EDITOR_TEMPLATE_SURAT_PATH, TULIS_DARI_TEMPLATE_PATH, TULIS_TEMPLATE_PUBLIK_PATH } from './persuratan';

const FADE_MS = 260;
const WATCHDOG_MS = 30000;

const profilEditor = (title) => ({ jenis: 'editor', title, label: 'Persuratan EDO', hint: 'Membuka editor…', minimumMs: 3000 });
const profilRuang = (mode) => ({
    jenis: 'ruang',
    mode,
    label: mode === 'PERSONAL' ? 'EDO v2 · Ruang Pribadi' : 'EDO v2 · Ruang Pimpinan',
    title: mode === 'PERSONAL' ? 'Membuka Ruang Pribadi' : 'Membuka Ruang Pimpinan',
    hint: mode === 'PERSONAL' ? 'Menyiapkan data pribadi…' : 'Menyiapkan konteks pimpinan…',
    minimumMs: 900,
});
const EDITOR = new Map([
    [EDITOR_SURAT_PATH, profilEditor('Editor Surat')],
    [EDITOR_SURAT_BARU_PATH, profilEditor('Editor Surat Baru')],
    [EDITOR_TEMPLATE_SURAT_PATH, profilEditor('Editor Template Surat')],
    [TULIS_DARI_TEMPLATE_PATH, profilEditor('Surat dari Template')],
    [TULIS_TEMPLATE_PUBLIK_PATH, profilEditor('Surat dari Template')],
]);
const aktif = shallowRef(null);

function jalurLokal(href) {
    if (!href || typeof window === 'undefined') return null;
    const url = new URL(href, window.location.href);
    return url.origin === window.location.origin ? url.pathname.replace(/\/+$/, '') || '/' : null;
}

function profilKunjungan(asal, tujuan) {
    if (!tujuan || asal === tujuan) return null;
    // Perpindahan ruang memakai mode sesi, jadi splash-nya dimulai eksplisit
    // dari tombol/pilihan peran, bukan dari URL tujuan.
    return EDITOR.get(tujuan) ?? null;
}

function cocokTujuan(ticket, path) {
    if (ticket.profil.jenis === 'ruang') return ticket.path === path;

    return ticket.profil.jenis === 'editor' && EDITOR.get(path) === ticket.profil;
}

function mulaiSplash(profil, path) {
    if (!profil || typeof document === 'undefined') return null;
    const element = document.getElementById('edo-navigation-splash');
    if (!element) return null;
    const sebelumnya = aktif.value;
    if (sebelumnya?.path === path && sebelumnya.profil === profil && !sebelumnya.siap) return sebelumnya;
    batalkanSplash(sebelumnya);

    const bawaan = !element.hidden && element.dataset.state === 'loading' && element.dataset.path === path;
    const waktuBawaan = bawaan ? Number(element.dataset.startedAt) : NaN;
    const startedAt = Number.isFinite(waktuBawaan) ? waktuBawaan : performance.now();
    for (const bagian of ['label', 'title', 'hint']) {
        element.querySelector(`[data-splash-${bagian}]`).textContent = profil[bagian];
    }
    element.dataset.path = path;
    element.dataset.state = 'loading';
    element.setAttribute('data-managed', '');
    element.hidden = false;

    const ticket = { profil, path, element, startedAt, siap: false, berangkat: false, visitId: null };
    aktif.value = ticket;
    // Jangan menutup halaman selamanya jika respons atau modul tujuan gagal dimuat.
    ticket.watchdog = setTimeout(() => batalkanSplash(ticket), Math.max(0, WATCHDOG_MS - (performance.now() - startedAt)));
    return ticket;
}

function batalkanSplash(ticket) {
    if (!ticket || aktif.value !== ticket) return;
    clearTimeout(ticket.watchdog);
    clearTimeout(ticket.hold);
    clearTimeout(ticket.fade);
    ticket.element.hidden = true;
    ticket.element.dataset.state = 'idle';
    aktif.value = null;
}

export function mulaiSplashRuang(mode) {
    const ticket = mulaiSplash(profilRuang(mode), mode === 'PERSONAL' ? '/me' : '/sh3d0w');

    if (ticket) ticket.berangkat = true;

    return ticket;
}

export function batalkanSplashAktif() {
    batalkanSplash(aktif.value);
}

export function splashSiap(ticket) {
    if (!ticket || aktif.value !== ticket || ticket.siap) return;
    ticket.siap = true;
    clearTimeout(ticket.watchdog);
    ticket.hold = setTimeout(() => {
        ticket.element.dataset.state = 'closing';
        ticket.fade = setTimeout(() => batalkanSplash(ticket), FADE_MS);
    }, Math.max(0, ticket.profil.minimumMs - (performance.now() - ticket.startedAt)));
}

// Editor menandai kesiapan sendiri, setelah editor dan draf selesai diinisialisasi.
export function ambilSplashEditor(path) {
    return mulaiSplash(EDITOR.get(path), path);
}

function setelahSplashTergambar() {
    // Beri browser satu kesempatan untuk paint sebelum Inertia membuka tujuan.
    return document.hidden ? Promise.resolve() : new Promise((resolve) => {
        requestAnimationFrame(() => requestAnimationFrame(resolve));
    });
}

export async function kunjungiDenganSplash(href) {
    const asal = jalurLokal(window.location.href);
    const path = jalurLokal(href);
    const ticket = mulaiSplash(profilKunjungan(asal, path), path);
    if (!ticket) return router.visit(href);
    if (ticket.berangkat || ticket.visitId) return;
    ticket.berangkat = true;
    await setelahSplashTergambar();
    if (aktif.value !== ticket) return;
    if (jalurLokal(window.location.href) !== asal) return batalkanSplash(ticket);

    const batal = () => batalkanSplash(ticket);
    router.visit(href, {
        showProgress: false,
        onCancel: batal,
        onError: batal,
        onHttpException: batal,
        onNetworkError: batal,
    });
}

export function pasangSplashNavigasi() {
    if (typeof window === 'undefined') return;
    let halamanAktif = jalurLokal(window.location.href);
    ambilSplashEditor(halamanAktif);

    // Tautan dapat menampilkan splash sebelum Inertia menerima atau membatalkan kunjungan.
    router.on('before', (event) => {
        const ticket = aktif.value;
        const { visit } = event.detail;
        if (!ticket?.berangkat || ticket.visitId || visit.prefetch || visit.async || ticket.path !== jalurLokal(visit.url)) return;
        queueMicrotask(() => {
            if (event.defaultPrevented) batalkanSplash(ticket);
            else if (aktif.value === ticket) ticket.visitId ??= visit.id;
        });
    });

    router.on('start', ({ detail: { visit } }) => {
        if (visit.prefetch || visit.async || visit.preserveUrl) return;
        const berjalan = aktif.value;
        if (berjalan?.profil.jenis === 'ruang' && berjalan.berangkat) {
            berjalan.visitId ??= visit.id;

            return;
        }
        const asal = jalurLokal(window.location.href);
        const path = jalurLokal(visit.url);
        if (path === asal) return; // ganti tab/filter/hash tidak membuka splash.
        const profil = profilKunjungan(asal, path);
        if (!profil) return batalkanSplash(aktif.value);
        const ticket = mulaiSplash(profil, path);
        if (ticket) ticket.visitId = visit.id;
    });

    function halamanTampil(href, dariRiwayat = false) {
        const path = jalurLokal(href);
        const asal = halamanAktif;
        halamanAktif = path;
        let ticket = aktif.value;
        if (path !== asal && (!ticket || !cocokTujuan(ticket, path))) {
            batalkanSplash(ticket);
            const profil = dariRiwayat ? profilKunjungan(asal, path) : null;
            ticket = profil?.jenis === 'ruang' ? mulaiSplash(profil, path) : null;
        }
        if (ticket?.profil.jenis === 'ruang' && cocokTujuan(ticket, path)) nextTick(() => splashSiap(ticket));
    }

    router.on('navigate', ({ detail: { page, type } }) => halamanTampil(page.url, type === 'history'));
    router.on('finish', ({ detail: { visit } }) => {
        if (visit.prefetch || visit.async || visit.preserveUrl) return;
        const ticket = aktif.value;
        const href = window.location.href;
        if (ticket?.visitId && ticket.visitId === visit.id && (!visit.completed || !cocokTujuan(ticket, jalurLokal(href)))) {
            batalkanSplash(ticket);
        }
        if (visit.completed) halamanTampil(href); // Inertia tidak selalu memancarkan navigate untuk replace.
    });
}
