<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { kunjungiDenganSplash } from '@/utils/navigationSplash';
import { showToast } from '@/composables/useToast';
import { anggotaSaya, jabatanSaya, keluarDemo } from '@/stores/sessionDemo';
import { initials } from '@/utils/format';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';

const props = defineProps({ pribadi: { type: Boolean, default: false } });

const page = usePage();
const open = ref(false);
const root = ref(null);

const authUser = computed(() => page.props.auth?.user ?? null);
const konteks = computed(() => page.props.context ?? null);
const pimpinanAktif = computed(() => (konteks.value?.units ?? []).find((unit) => unit.id === konteks.value?.active_organizational_unit_id) ?? null);
const nama = computed(() => authUser.value?.name ?? anggotaSaya.value?.nama ?? 'Tamu');
const shortName = computed(() => nama.value.split(/\s+/).slice(0, 2).join(' '));

const actions = computed(() => [
    { icon: 'ph-house', label: 'Beranda publik', route: '/' },
    { icon: 'ph-user', label: 'Profil Saya', route: BAGIAN_PRIBADI.profil.href },
    ...(props.pribadi
        ? [{ icon: 'ph-buildings', label: 'Ruang Pimpinan', mode: 'ORGANIZATION' }]
        : [{ icon: 'ph-user-circle', label: 'Ruang Pribadi', mode: 'PERSONAL' }]),
    ...(authUser.value
        ? [{ icon: 'ph-sign-out', label: 'Keluar', logout: true, danger: true }]
        : [{ icon: 'ph-sign-in', label: 'Masuk', route: '/login' }]),
]);

function run(action) {
    open.value = false;

    if (action.logout) {
        keluarDemo();
        showToast('Sesi diakhiri.', 'info');
        router.post('/logout');
        return;
    }

    if (action.danger) {
        keluarDemo();
        showToast('Anda keluar dari sesi demo.', 'info');
    }

    if (action.mode) {
        router.post('/dashboard/mode', { mode: action.mode });

        return;
    }

    kunjungiDenganSplash(action.route);
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        open.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') open.value = false;
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative shrink-0">
        <button
            class="flex cursor-pointer items-center gap-2 rounded-full border border-line/70 bg-surface py-1.5 pl-1.5 pr-2 transition duration-500 hover:bg-elevated"
            :aria-label="`Menu akun: ${shortName}`"
            :aria-expanded="open"
            aria-controls="user-menu"
            @click="open = !open"
        >
            <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-soft font-mono text-[10px] font-bold text-brand">
                {{ authUser ? initials(authUser.name) : 'ED' }}
            </span>
            <span class="hidden min-w-0 text-left sm:block">
                <span class="block max-w-32 truncate text-xs font-bold leading-tight">{{ shortName }}</span>
                <span class="block max-w-32 truncate text-[10px] text-muted">
                    {{ pribadi ? 'Ruang Pribadi' : pimpinanAktif?.name ?? jabatanSaya?.pimpinan.nama ?? 'Ruang Pimpinan' }}
                </span>
            </span>
            <i class="ph-light ph-caret-down hidden text-xs text-muted sm:block" aria-hidden="true"></i>
        </button>

        <div
            v-if="open"
            id="user-menu"
            class="absolute right-0 top-12 z-50 w-56 overflow-hidden rounded-2xl border border-line/70 bg-surface p-1.5 shadow-[0_30px_70px_-34px_rgba(15,23,42,0.5)]"
        >
            <div class="border-b border-line px-3 py-2.5">
                <p class="break-words text-sm font-bold">{{ nama }}</p>
                <p class="text-[11px] text-muted">
                    {{ authUser ? (authUser.email ?? 'Akun terverifikasi') : 'Belum masuk' }}
                </p>
            </div>
            <button
                v-for="action in actions"
                :key="action.label"
                :class="[
                    'mt-1 flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-elevated',
                    action.danger ? 'text-danger hover:bg-danger-soft' : '',
                ]"
                @click="run(action)"
            >
                <i :class="['ph-light text-base', action.icon]" aria-hidden="true"></i>
                {{ action.label }}
            </button>
        </div>
    </div>
</template>
