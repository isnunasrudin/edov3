<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import LevelBadge from '@/Components/LevelBadge.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    units: { type: Array, default: () => [] },
});

const query = ref('');
const org = ref('semua');
const selected = ref(null);
const active = ref(null);

const filtered = computed(() => {
    const term = query.value.toLowerCase().trim();

    return props.units
        .filter((item) => org.value === 'semua' || item.org === org.value)
        .filter((item) => !term || `${item.name} ${item.region ?? ''} ${item.ketua ?? ''}`.toLowerCase().includes(term));
});

function confirmImpersonate() {
    if (!selected.value) return;
    active.value = selected.value;
    selected.value = null;
    showToast(`Mode impersonate: ${active.value.name}.`, 'success');
}

function exitImpersonate() {
    active.value = null;
    showToast('Kembali ke akun Anda.', 'info');
}
</script>

<template>
    <Head title="Impersonate · EDO v2" />
    <PageHeader eyebrow="Layanan" title="Impersonate" description="Gunakan akun Anda untuk mewakili pimpinan Anda." icon="ph-user-switch">
        <template #actions><span class="badge bg-brand-soft text-brand">{{ filtered.length }} pimpinan</span></template>
    </PageHeader>

    <div v-if="active" class="card mt-6 border-brand/30 bg-brand-soft/50 p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-surface text-brand"><i class="ph-light ph-user-switch text-xl" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <p class="text-sm font-bold">Anda mewakili {{ active.name }}</p>
                <p class="mt-0.5 text-xs text-muted">Simulasi tampilan. Hak akses tetap mengikuti akun Anda.</p>
            </div>
            <button class="btn-secondary btn-sm sm:ml-auto" @click="exitImpersonate">Keluar dari impersonate</button>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-line px-4 py-3 sm:flex-row sm:items-center sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="impersonate-search" class="sr-only">Cari pimpinan</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="impersonate-search" v-model="query" type="search" class="input h-9 pl-9" placeholder="Cari nama pimpinan atau wilayah…" autocomplete="off" />
            </div>
            <select v-model="org" class="select h-9 w-full sm:w-32" aria-label="Filter banom"><option value="semua">Semua banom</option><option value="IPNU">IPNU</option><option value="IPPNU">IPPNU</option></select>
        </div>
        <div v-if="filtered.length" class="grid gap-2 p-3 sm:grid-cols-2 sm:p-4">
            <button v-for="unit in filtered" :key="unit.id" type="button" class="flex items-center gap-3 rounded-xl border border-line p-3 text-left transition hover:bg-elevated" @click="selected = unit">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-soft text-brand"><i class="ph-light ph-buildings" aria-hidden="true"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold">{{ unit.name }}</span>
                    <span class="block truncate text-[11px] text-muted">{{ unit.region ?? '—' }}{{ unit.ketua ? ` · Ketua ${unit.ketua}` : '' }}</span>
                </span>
                <LevelBadge :level="unit.level" />
                <OrgBadge :org="unit.org" />
            </button>
        </div>
        <EmptyState v-else icon="ph-user-switch" title="Pimpinan tidak ditemukan" description="Coba ubah kata kunci atau filter banom." />
    </div>

    <BaseModal :open="!!selected" title="Wakili pimpinan?" subtitle="Mode simulasi untuk melihat tampilan dari pimpinan terpilih." @close="selected = null">
        <div class="space-y-4 p-5">
            <p class="text-sm">Anda akan mewakili <b>{{ selected?.name }}</b>.</p>
            <p class="text-xs text-muted">Hak akses dan data tetap mengikuti akun Anda; tidak ada perubahan sesi login.</p>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="selected = null">Batal</button>
                <button type="button" class="btn-primary min-h-11" @click="confirmImpersonate">Mulai</button>
            </div>
        </div>
    </BaseModal>
</template>
