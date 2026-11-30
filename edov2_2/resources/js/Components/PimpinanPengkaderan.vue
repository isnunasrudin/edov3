<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import EmptyState from './EmptyState.vue';
import StatusBadge from './StatusBadge.vue';
import { kaderisasi } from '@/stores/dashboard';
import { formatDate } from '@/utils/format';
import { deriveEventStatus, judulKegiatan, labelTipeEvent } from '@/utils/kaderisasi';

const props = defineProps({ pimpinanId: { type: String, required: true } });
const rows = computed(() => kaderisasi.agendaPimpinan(props.pimpinanId));
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Pengkaderan Pimpinan</h2>
                <p class="mt-1 text-xs text-muted">Event yang menautkan pimpinan ini sebagai penyelenggara, termasuk kegiatan bersama. Daftar tidak dibatasi oleh periode yang sedang dilihat.</p>
            </div>
            <Link href="/dashboard/kaderisasi" class="btn-secondary min-h-11">Daftar Event</Link>
        </div>
        <ul v-if="rows.length" class="divide-y divide-line rounded-xl border border-line">
            <li v-for="row in rows" :key="row.id" class="flex flex-wrap items-center justify-between gap-2 p-4">
                <div>
                    <Link :href="`/dashboard/kaderisasi/${row.id}`" class="text-sm font-semibold hover:text-brand">{{ judulKegiatan(row) }}</Link>
                    <p class="mt-1 text-xs text-muted">{{ formatDate(row.tanggal) }} · {{ labelTipeEvent(row) }} · {{ kaderisasi.jumlahPeserta(row.id) }} pendaftaran</p>
                    <p class="mt-1 text-[11px] text-muted">{{ kaderisasi.labelPelaksana(row) }}</p>
                </div>
                <StatusBadge :status="deriveEventStatus(row)" />
            </li>
        </ul>
        <EmptyState v-else icon="ph-graduation-cap" title="Belum ada kegiatan" description="Event tampil di sini ketika pimpinan ini dipilih sebagai penyelenggara." />
    </div>
</template>
