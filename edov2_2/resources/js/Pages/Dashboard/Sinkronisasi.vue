<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    providers: { type: Array, default: () => [] },
    batches: { type: Object, required: true },
    configured: { type: Boolean, default: false },
});

const descriptions = {
    SISTA: 'Sistem Informasi Anggota IPNU & IPPNU.',
    Sirekan: 'Sistem rekap keanggotaan Nahdlatul Ulama.',
};

function visit(page = 1) {
    router.get('/dashboard/sinkronisasi', { page: page > 1 ? page : undefined }, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Sinkronisasi · EDO v2" />
    <PageHeader eyebrow="Layanan" title="Sinkronisasi" description="Status integrasi data anggota dan kegiatan dengan SISTA serta Sirekan." icon="ph-cloud-check">
        <template #actions>
            <span class="badge" :class="configured ? 'bg-success-soft text-success' : 'bg-accent-soft text-accent'">{{ configured ? 'Terhubung' : 'Menunggu kredensial API' }}</span>
        </template>
    </PageHeader>

    <div class="mt-6 grid gap-3 sm:grid-cols-2">
        <article v-for="provider in providers" :key="provider.id" class="card p-5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-soft text-brand"><i class="ph-light ph-database text-lg" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="text-sm font-bold">{{ provider.code }}</h2>
                        <p class="text-[11px] text-muted">{{ descriptions[provider.code] ?? 'Penyedia sinkronisasi' }}</p>
                    </div>
                </div>
                <StatusBadge :status="provider.active ? 'Aktif' : 'Non-aktif'" />
            </div>
            <p class="mt-3 text-xs text-muted">{{ configured ? 'Siap melakukan sinkronisasi.' : 'Eksekusi belum tersedia sampai kredensial API dikonfigurasi.' }}</p>
        </article>
        <EmptyState v-if="!providers.length" icon="ph-cloud-check" title="Belum ada provider" description="Tambahkan provider sinkronisasi terlebih dahulu." />
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-line px-4 py-3 sm:px-5">
            <h2 class="text-sm font-bold">Riwayat Sinkronisasi</h2>
            <p class="mt-0.5 text-xs text-muted">Batch yang dijalankan beserta jumlah item.</p>
        </div>
        <div v-if="batches.data.length" class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <caption class="sr-only">Riwayat batch sinkronisasi</caption>
                <thead class="bg-elevated/70">
                    <tr><th class="th">Provider</th><th class="th">Arah</th><th class="th">Status</th><th class="th">Item</th><th class="th">Mulai</th><th class="th">Selesai</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="batch in batches.data" :key="batch.id">
                        <td class="td text-xs font-semibold">{{ batch.provider }}</td>
                        <td class="td text-xs">{{ batch.direction }}</td>
                        <td class="td"><StatusBadge :status="batch.status === 'SUCCESS' ? 'Berhasil' : (batch.status === 'PARTIAL' ? 'Sebagian' : 'Diproses')" /></td>
                        <td class="td text-xs tabular-nums">{{ batch.items }}</td>
                        <td class="td text-xs">{{ batch.started_at ? formatDate(batch.started_at.slice(0, 10)) : '—' }}</td>
                        <td class="td text-xs">{{ batch.finished_at ? formatDate(batch.finished_at.slice(0, 10)) : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-cloud-check" title="Belum ada riwayat" description="Batch sinkronisasi akan tampil setelah API terhubung dan dijalankan." />
        <div class="flex flex-col gap-2 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Menampilkan {{ batches.from ?? 0 }}–{{ batches.to ?? 0 }} dari {{ batches.total }} batch</p>
            <Pagination :page="batches.current_page" :pages="batches.last_page" @update:page="visit" />
        </div>
    </div>

    <p class="mt-4 text-[11px] text-muted"><i class="ph-light ph-info mr-1" aria-hidden="true"></i> Skema sinkronisasi sudah tersedia; eksekusi menunggu kredensial API SISTA/Sirekan.</p>
</template>
