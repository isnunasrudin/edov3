<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import KonteksPimpinan from '@/Components/KonteksPimpinan.vue';
import StatCard from '@/Components/StatCard.vue';
import BarChart from '@/Components/BarChart.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { downloadCSV } from '@/utils/export';
import { showToast } from '@/composables/useToast';
import { formatDate, formatNumber } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    kpis: { type: Array, default: () => [] },
    pengkaderan: { type: Array, default: () => [] },
    recentLetters: { type: Array, default: () => [] },
    agenda: { type: Array, default: () => [] },
    distribution: { type: Array, default: () => [] },
    totalMembers: { type: Number, default: 0 },
    today: { type: String, default: '' },
});

const agendaTones = { brand: 'bg-brand-soft text-brand', accent: 'bg-accent-soft text-accent', info: 'bg-info-soft text-info' };
const tones = ['brand', 'accent', 'info'];

const agendaRows = computed(() => props.agenda.map((item, index) => {
    const date = new Date(`${item.date}T00:00:00`);

    return {
        ...item,
        day: Number.isNaN(date.getTime()) ? '—' : String(date.getDate()).padStart(2, '0'),
        month: Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString('id-ID', { month: 'short' }),
        tone: tones[index % tones.length],
    };
}));

function exportOverview() {
    downloadCSV('ringkasan-organisasi.csv', [
        ['Metrik', 'Nilai'],
        ...props.kpis.map((row) => [row.label, row.value]),
        ...props.pengkaderan.map((row) => [`Pendaftaran ${row.label}`, row.value]),
    ]);
    showToast('Ringkasan diekspor sebagai CSV.');
}
</script>

<template>
    <Head title="Ringkasan Organisasi · EDO v2" />

    <PageHeader eyebrow="EDO v2 · Dashboard" title="Ringkasan Organisasi" description="Pantau persuratan, keanggotaan, dan kaderisasi PC IPNU & IPPNU Kabupaten Trenggalek dalam satu tampilan." icon="ph-sparkle" glow>
        <template #actions>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-2.5 text-xs font-medium text-muted">
                <i class="ph-light ph-calendar-blank text-base" aria-hidden="true"></i> {{ today }}
            </span>
            <button class="btn-secondary min-h-11" @click="exportOverview"><i class="ph-light ph-download-simple text-base" aria-hidden="true"></i> Ekspor</button>
        </template>
    </PageHeader>

    <div class="mt-4 max-w-md">
        <KonteksPimpinan />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <StatCard v-for="kpi in kpis" :key="kpi.label" :label="kpi.label" :value="formatNumber(kpi.value)" :hint="kpi.hint" :icon="kpi.icon" :tone="kpi.tone" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <BarChart :data="distribution" :total="totalMembers" title="Distribusi Anggota per Kecamatan" subtitle="Kecamatan dengan anggota terbanyak" />

        <article class="card card-lift p-5">
            <h3 class="text-sm font-bold">Pengkaderan Anggota</h3>
            <p class="mt-1 text-xs text-muted">Anggota dengan pendaftaran disetujui</p>
            <dl class="mt-4 divide-y divide-line">
                <div v-for="row in pengkaderan" :key="row.label" class="flex items-center justify-between gap-2 py-2.5 text-xs">
                    <dt class="font-medium">{{ row.label }}</dt>
                    <dd class="font-mono font-semibold tabular-nums">{{ formatNumber(row.value) }}</dd>
                </div>
            </dl>
            <Link href="/dashboard/kaderisasi" class="mt-5 inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline">Lihat detail kaderisasi <i class="ph-light ph-arrow-right" aria-hidden="true"></i></Link>
        </article>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <article class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div><h3 class="text-sm font-bold">Surat Terbaru</h3><p class="text-xs text-muted">5 aktivitas terakhir</p></div>
                <div class="flex flex-wrap justify-end gap-3">
                    <Link href="/dashboard/persuratan?jenis=masuk" class="text-xs font-bold text-brand hover:underline">Surat Masuk</Link>
                    <Link href="/dashboard/persuratan?jenis=keluar" class="text-xs font-bold text-brand hover:underline">Surat Keluar</Link>
                </div>
            </div>
            <ul class="divide-y divide-line">
                <li v-for="surat in recentLetters" :key="surat.id" class="flex items-center gap-3 px-5 py-3.5 hover:bg-elevated/60">
                    <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-full', surat.direction === 'INCOMING' ? 'bg-brand-soft text-brand' : 'bg-info-soft text-info']">
                        <i :class="['ph-light text-lg', surat.direction === 'INCOMING' ? 'ph-tray' : 'ph-paper-plane-tilt']" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <Link :href="`/dashboard/persuratan?jenis=${surat.direction === 'INCOMING' ? 'masuk' : 'keluar'}`" :data="{ q: surat.number }" class="block truncate text-sm font-semibold hover:text-brand hover:underline">{{ surat.subject ?? 'Tanpa perihal' }}</Link>
                        <p class="truncate text-[11px] text-muted"><span class="font-mono">{{ surat.number ?? '—' }}</span></p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="hidden text-[11px] text-muted sm:block">{{ surat.date ? formatDate(surat.date) : '—' }}</span>
                        <StatusBadge :status="surat.direction === 'INCOMING' ? 'Surat Masuk' : 'Surat Keluar'" />
                    </div>
                </li>
                <li v-if="!recentLetters.length" class="px-5 py-6 text-center text-xs text-muted">Belum ada surat di arsip.</li>
            </ul>
        </article>

        <article class="card card-lift p-5">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold">Agenda Mendatang</h3>
                <span class="badge bg-accent-soft text-accent">{{ agendaRows.length }} kegiatan</span>
            </div>
            <ol class="mt-4 space-y-3">
                <li v-for="item in agendaRows" :key="item.id" class="flex gap-3 rounded-xl border border-line p-3">
                    <div :class="['grid h-11 w-11 shrink-0 place-items-center rounded-lg text-center leading-none', agendaTones[item.tone]]">
                        <span class="block font-mono text-sm font-bold">{{ item.day }}</span>
                        <span class="mt-0.5 block text-[9px] font-bold uppercase">{{ item.month }}</span>
                    </div>
                    <div class="min-w-0">
                        <Link :href="`/dashboard/kaderisasi/${item.id}`" class="text-xs font-bold leading-snug hover:text-brand">{{ item.title }}</Link>
                        <p class="mt-0.5 text-[11px] text-muted">{{ item.meta }}</p>
                        <p class="text-[11px] text-muted">{{ formatDate(item.date) }}</p>
                    </div>
                </li>
                <li v-if="!agendaRows.length" class="text-xs text-muted">Belum ada agenda mendatang.</li>
            </ol>
        </article>
    </div>

    <p class="mt-6 text-center text-[11px] text-muted">Data dashboard dihitung dari arsip surat, anggota, dan kegiatan di database.</p>
</template>
