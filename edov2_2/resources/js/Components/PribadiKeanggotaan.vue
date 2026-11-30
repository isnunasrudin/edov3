<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import KeanggotaanFormModal from './KeanggotaanFormModal.vue';
import StatusBadge from './StatusBadge.vue';
import { dashboard, detachJabatan, jenisJabatanById, periodeById, pimpinanById } from '@/stores/dashboard';
import { pilihanJabatanSaya } from '@/stores/sessionDemo';
import { showToast } from '@/composables/useToast';
import { labelStatusKeanggotaan, rentangPeriode } from '@/utils/pimpinan';
import { PRIBADI_PATH } from '@/utils/pribadi';

const props = defineProps({ anggotaId: { type: String, required: true } });
const mengajukan = ref(false);
const membatalkan = ref(null);
const rows = computed(() => dashboard.jabatan.filter((row) => row.anggotaId === props.anggotaId).map((row) => ({
    ...row, pimpinan: pimpinanById(row.pimpinanId), periode: periodeById(row.periodeId), role: jenisJabatanById(row.roleId),
})).sort((a, b) => (b.periode?.mulai ?? '').localeCompare(a.periode?.mulai ?? '')));

function tarikPengajuan() {
    const row = dashboard.jabatan.find((item) => item.id === membatalkan.value?.id && item.anggotaId === props.anggotaId && item.status === 'SUBMITTED');
    const berhasil = row && detachJabatan(row.id);
    membatalkan.value = null;
    showToast(berhasil ? 'Pengajuan keanggotaan ditarik.' : 'Pengajuan tidak lagi bisa ditarik.', berhasil ? 'success' : 'error');
}
</script>

<template>
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">Pengajuan baru menunggu konfirmasi Pimpinan. Jabatan dan status yang sudah tercatat tidak diedit dari ruang pribadi.</p>
            <div class="flex flex-wrap gap-2">
                <Link v-if="pilihanJabatanSaya.length" :href="`${PRIBADI_PATH}#konteks-pimpinan`" class="btn-secondary btn-sm min-h-10">Gunakan Jabatan Aktif</Link>
                <button type="button" class="btn-primary btn-sm min-h-10" @click="mengajukan = true"><i class="ph-light ph-plus" aria-hidden="true"></i> Ajukan Keanggotaan</button>
            </div>
        </div>
        <ul v-if="rows.length" class="space-y-2">
            <li v-for="row in rows" :key="row.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-3">
                <div>
                    <p class="text-sm font-semibold">{{ row.pimpinan?.nama ?? 'Pimpinan tidak tersedia' }}</p>
                    <p class="mt-1 text-xs text-muted">{{ row.role?.nama ?? '—' }} · {{ rentangPeriode(row.periode) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge :status="labelStatusKeanggotaan(row.status)" />
                    <button v-if="row.status === 'SUBMITTED'" type="button" class="btn-ghost btn-sm min-h-10" @click="membatalkan = row">Tarik Pengajuan</button>
                </div>
            </li>
        </ul>
        <EmptyState v-else icon="ph-users-three" title="Belum ada keanggotaan" description="Gunakan Ajukan Keanggotaan untuk mengirim pengajuan demo ke Pimpinan." />
    </section>

    <KeanggotaanFormModal :open="mengajukan" :anggota-id="anggotaId" mandiri @close="mengajukan = false"
        @saved="showToast('Pengajuan dicatat. Menunggu konfirmasi Pimpinan.')" />
    <ConfirmModal :open="!!membatalkan" title="Tarik pengajuan keanggotaan?" :message="`Pengajuan ke ${membatalkan?.pimpinan?.nama ?? 'Pimpinan'} akan ditarik.`"
        confirm-label="Tarik pengajuan" @close="membatalkan = null" @confirm="tarikPengajuan" />
</template>
