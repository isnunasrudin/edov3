<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import EmptyState from './EmptyState.vue';
import ConfirmModal from './ConfirmModal.vue';
import StatusBadge from './StatusBadge.vue';
import { kaderisasi, persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { downloadFile } from '@/utils/export';
import { formatDate, formatNumber } from '@/utils/format';
import { judulKegiatan, labelKlasifikasi, labelStatusPeserta, registrationLabel, registrationOpen } from '@/utils/kaderisasi';

const props = defineProps({
    anggotaId: { type: String, required: true },
    isSelf: { type: Boolean, default: false },
    registrationId: { type: String, default: null },
});
const emit = defineEmits(['dismiss']);
const membatalkan = ref(null);
const rows = computed(() => kaderisasi.riwayatAnggota(props.anggotaId).map((row) => ({
    ...row,
    nomor: persuratan.nomorSertifikatPeserta(row.id)?.nomor ?? null,
    nilai: row.status === 'OK' ? kaderisasi.ringkasanNilai(row.programId, row.id) : null,
})));
const target = computed(() => props.registrationId === null ? null : kaderisasi.programById(props.registrationId));
const existing = computed(() => rows.value.find((row) => row.programId === props.registrationId));

function register() {
    if (!props.isSelf || !target.value || existing.value) return;
    const result = kaderisasi.daftarMandiri(target.value.id, props.anggotaId);
    showToast(result.error ?? 'Pendaftaran dikirim dalam sesi demo. Menunggu konfirmasi.', result.error ? 'error' : 'success');
}

function tarikPendaftaran() {
    const target = membatalkan.value;
    membatalkan.value = null;
    if (!props.isSelf || !target) return;
    const row = kaderisasi.daftarPeserta(target.programId).find((item) => item.id === target.id && item.anggotaId === props.anggotaId);
    const berhasil = row?.status === 'SUBMITTED' && kaderisasi.hapusPeserta(target.programId, row.id);
    showToast(berhasil ? 'Pendaftaran pengkaderan ditarik.' : 'Pendaftaran tidak lagi bisa ditarik.', berhasil ? 'success' : 'error');
}

function download(file) {
    if (file) downloadFile(file.name, file, file.type);
}
</script>

<template>
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-bold">Riwayat Pengkaderan</h2>
            <p class="mt-1 text-xs text-muted">Pendaftaran, nilai, dan sertifikat ditautkan ke masing-masing event.</p>
        </div>

        <div v-if="isSelf && registrationId !== null" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-brand-soft/40 p-4">
            <div>
                <p class="text-sm font-semibold">{{ target ? judulKegiatan(target) : 'Event tidak tersedia di sesi ini' }}</p>
                <p v-if="target" class="mt-1 text-xs text-muted">{{ existing ? labelStatusPeserta(existing.status) : registrationLabel(target) }} · {{ formatDate(target.tanggal) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button v-if="target && !existing && registrationOpen(target)" type="button" class="btn-primary min-h-11" @click="register">Daftar Event (Demo)</button>
                <button type="button" class="btn-ghost min-h-11" @click="emit('dismiss')">Tutup</button>
            </div>
        </div>

        <ul v-if="rows.length" class="space-y-2">
            <li v-for="row in rows" :key="row.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-4">
                <div class="min-w-0">
                    <p v-if="isSelf" class="text-sm font-semibold">{{ judulKegiatan(row.program) }}</p>
                    <Link v-else :href="`/dashboard/kaderisasi/${row.programId}?tab=peserta`" class="text-sm font-semibold hover:text-brand">{{ judulKegiatan(row.program) }}</Link>
                    <p class="mt-1 text-xs text-muted">{{ formatDate(row.program.tanggal) }} · {{ kaderisasi.labelPelaksana(row.program) }}</p>
                    <p class="mt-1 text-[11px] text-muted">
                        {{ labelKlasifikasi(row.isExternal) }}<template v-if="row.nilai?.final != null"> · Nilai akhir {{ formatNumber(row.nilai.final) }}<span v-if="row.nilai.predicate"> ({{ row.nilai.predicate }})</span></template>
                    </p>
                    <p v-if="row.nomor" class="mt-1 break-all text-[11px] text-muted">No. sertifikat: <span class="font-mono">{{ row.nomor }}</span></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge :status="labelStatusPeserta(row.status)" />
                    <button v-if="row.certificate" type="button" class="btn-secondary btn-sm min-h-11" :aria-label="`Unduh sertifikat ${row.program.nama}`" @click="download(row.certificate)"><i class="ph-light ph-download-simple" aria-hidden="true"></i> Sertifikat</button>
                    <span v-else class="text-xs text-muted">Belum ada berkas sertifikat</span>
                    <button v-if="isSelf && row.status === 'SUBMITTED' && !kaderisasi.alasanLepasPeserta(row.id)" type="button" class="btn-ghost btn-sm min-h-10" @click="membatalkan = row">Tarik Pendaftaran</button>
                </div>
            </li>
        </ul>
        <EmptyState v-else icon="ph-graduation-cap" title="Belum ada riwayat pengkaderan" description="Kegiatan akan tampil setelah akun ini memiliki pendaftaran." />
        <ConfirmModal v-if="isSelf" :open="!!membatalkan" title="Tarik pendaftaran?" :message="`Pendaftaran ${judulKegiatan(membatalkan?.program)} akan ditarik.`"
            confirm-label="Tarik pendaftaran" @close="membatalkan = null" @confirm="tarikPendaftaran" />
    </div>
</template>
