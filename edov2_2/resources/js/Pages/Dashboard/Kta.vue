<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import { usePageQuery } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { initials } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const props = defineProps({
    members: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
    myMemberId: { type: String, default: null },
    batches: { type: Array, default: () => [] },
    canManageBatch: { type: Boolean, default: false },
});

const query = ref('');
const org = ref('semua');
const { query: params, replaceQuery } = usePageQuery();

const records = computed(() => props.members.map((item) => ({
    ...item,
    nama: item.name,
    kecamatan: item.kecamatan ? { nama: item.kecamatan } : null,
})));

const filtered = computed(() => {
    const term = query.value.toLowerCase().trim();

    return records.value
        .filter((item) => org.value === 'semua' || item.banom === org.value)
        .filter((item) => !term || `${item.nama} ${item.nia ?? ''} ${item.kecamatan?.nama ?? ''}`.toLowerCase().includes(term));
});

const selected = computed(() => (params.value.has('anggota')
    ? records.value.find((item) => item.id === params.value.get('anggota')) ?? null
    : filtered.value.find((item) => item.nia) ?? filtered.value[0] ?? null));

function issueNia(row) {
    router.post(`/dashboard/anggota/${row.id}/nia`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA diterbitkan.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal diterbitkan.', 'error'),
    });
}

function revokeNia(row) {
    router.delete(`/dashboard/anggota/${row.id}/nia`, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA dicabut. Nomor lama tetap tersimpan sebagai riwayat.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal dicabut.', 'error'),
    });
}

function terbitkanKartu(row) {
    router.post(`/dashboard/kta/${row.id}/kartu`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Kartu anggota diterbitkan.'),
        onError: (errors) => showToast(errors.card ?? 'Kartu gagal diterbitkan.', 'error'),
    });
}

function ajukanKta() {
    router.post('/dashboard/kta/pengajuan', {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Pengajuan KTA dikirim.'),
        onError: (errors) => showToast(errors.request ?? 'Pengajuan gagal dikirim.', 'error'),
    });
}

function prosesPengajuan(row, status) {
    router.patch(`/dashboard/kta/pengajuan/${row.id}`, { status }, {
        preserveScroll: true,
        onSuccess: () => showToast(status === 'APPROVED' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.'),
        onError: (errors) => showToast(errors.status ?? 'Pengajuan gagal diproses.', 'error'),
    });
}

function buatBatch() {
    router.post('/dashboard/kta/batch', {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Batch cetak dibuat.'),
        onError: (errors) => showToast(errors.batch ?? 'Batch gagal dibuat.', 'error'),
    });
}

function tambahKeBatch(batch) {
    if (!selected.value?.card) {
        showToast('Pilih anggota yang sudah punya kartu.', 'error');

        return;
    }

    router.post(`/dashboard/kta/batch/${batch.id}/kartu`, { membership_card_id: selected.value.card.id }, {
        preserveScroll: true,
        onSuccess: () => showToast('Kartu ditambahkan ke batch.'),
        onError: (errors) => showToast(errors.membership_card_id ?? errors.batch ?? 'Kartu gagal ditambahkan.', 'error'),
    });
}

function cetakBatch(batch) {
    router.patch(`/dashboard/kta/batch/${batch.id}/cetak`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Batch ditandai tercetak.'),
        onError: (errors) => showToast(errors.batch ?? 'Batch gagal ditandai.', 'error'),
    });
}

function printKta() {
    window.print();
}

function downloadKta() {
    showToast('Gunakan cetak browser lalu simpan sebagai PDF.', 'info');
}
</script>

<template>
    <Head title="Kartu Tanda Anggota · EDO v2" />

    <PageHeader
        eyebrow="Keanggotaan"
        title="Kartu Tanda Anggota"
        description="KTA digital dengan nomor induk anggota dari PC IPNU & IPPNU Trenggalek."
        icon="ph-identification-badge"
    >
        <template #actions>
            <span class="badge bg-brand-soft text-brand">{{ filtered.length }} anggota</span>
        </template>
    </PageHeader>

    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div v-reveal class="card overflow-hidden">
            <div class="border-b border-line p-4 sm:p-5">
                <h2 class="text-sm font-bold">Pilih anggota</h2>
                <p class="text-xs text-muted">Cari berdasarkan nama, NIA, atau domisili. Anggota tanpa NIA dapat diterbitkan langsung.</p>

                <div class="mt-3 space-y-2">
                    <div class="relative w-full">
                        <label for="kta-search" class="sr-only">Cari anggota</label>
                        <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                        <input id="kta-search" v-model="query" type="search" class="input h-10 pl-9" placeholder="Cari anggota…" autocomplete="off" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="option in ['semua', 'IPNU', 'IPPNU']"
                            :key="option"
                            :class="['chip', { 'is-active': org === option }]"
                            :aria-pressed="org === option"
                            @click="org = option"
                        >
                            {{ option === 'semua' ? 'Semua' : option }}
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="filtered.length" class="max-h-[560px] space-y-2 overflow-y-auto p-3 sm:p-4">
                <button
                    v-for="item in filtered"
                    :key="item.id"
                    :class="[
                        'flex w-full items-center gap-3 rounded-xl border p-3 text-left transition duration-300',
                        selected?.id === item.id ? 'border-brand/40 bg-brand-soft' : 'border-line hover:bg-elevated',
                    ]"
                    :aria-pressed="selected?.id === item.id"
                    @click="replaceQuery({ anggota: item.id })"
                >
                    <span :class="['grid h-9 w-9 shrink-0 place-items-center rounded-full font-mono text-[10px] font-bold', item.banom === 'IPNU' ? 'bg-brand-soft text-brand' : 'bg-info-soft text-info']">
                        {{ initials(item.nama) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ item.nama }}</span>
                        <span class="block truncate text-[11px] text-muted">{{ [item.nia ?? 'Belum ada NIA', item.kecamatan?.nama].filter(Boolean).join(' · ') }}</span>
                    </span>
                    <OrgBadge v-if="item.banom" :org="item.banom" />
                    <i class="ph-light ph-caret-right text-sm text-muted" aria-hidden="true"></i>
                </button>
            </div>
            <EmptyState v-else icon="ph-users" title="Anggota tidak ditemukan" description="Coba kata kunci lain atau filter organisasi." />
        </div>

        <div class="lg:sticky lg:top-24 lg:self-start">
            <KtaPreview v-if="selected?.nia" v-reveal :member="selected" :card="selected.card" />
            <EmptyState v-else class="card" icon="ph-identification-badge" title="Pratinjau tidak tersedia" description="Pilih anggota dengan NIA untuk melihat KTA." />

            <p v-if="selected?.card" class="mt-2 text-[11px] text-muted">Kartu versi {{ selected.card.version }} terbit {{ selected.card.issued_at }} · {{ selected.card.verification_code }}</p>
            <p v-if="selected?.pending_request" class="mt-2 text-[11px] text-accent">Pengajuan KTA sedang menunggu konfirmasi.</p>

            <div v-if="selected" class="mt-3 flex flex-wrap gap-2">
                <button v-if="selected.can_manage && !selected.nia" class="btn-primary h-11 flex-1" @click="issueNia(selected)">
                    <i class="ph-light ph-plus text-base" aria-hidden="true"></i>
                    Terbitkan NIA
                </button>
                <button v-if="selected.can_manage && selected.nia" class="btn-secondary h-11" @click="revokeNia(selected)">
                    <i class="ph-light ph-x-circle text-base" aria-hidden="true"></i>
                    Cabut NIA
                </button>
                <button v-if="selected.can_manage && selected.nia" class="btn-secondary h-11" @click="terbitkanKartu(selected)">
                    <i class="ph-light ph-identification-card text-base" aria-hidden="true"></i>
                    Terbitkan Kartu
                </button>
                <button v-if="selected.is_self && selected.nia && !selected.card && !selected.pending_request" class="btn-primary h-11" @click="ajukanKta">
                    <i class="ph-light ph-paper-plane-tilt text-base" aria-hidden="true"></i>
                    Ajukan KTA
                </button>
                <template v-if="selected.nia">
                    <button class="btn-primary h-11 flex-1" @click="printKta">
                        <i class="ph-light ph-printer text-base" aria-hidden="true"></i>
                        Cetak KTA
                    </button>
                    <button class="btn-secondary h-11" @click="downloadKta">
                        <i class="ph-light ph-download-simple text-base" aria-hidden="true"></i>
                        Unduh
                    </button>
                </template>
            </div>

            <p class="mt-3 text-[11px] leading-relaxed text-muted">
                <i class="ph-light ph-info mr-1" aria-hidden="true"></i>
                Kartu dicetak lewat browser. Versi kartu tersimpan sebagai snapshot data saat terbit.
            </p>
        </div>
    </div>

    <section v-if="canManageBatch" class="card mt-4 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div>
                <h2 class="text-sm font-bold">Batch Cetak</h2>
                <p class="mt-0.5 text-xs text-muted">Kelompokkan kartu terbit ke satu batch cetak.</p>
            </div>
            <button type="button" class="btn-secondary min-h-10" @click="buatBatch"><i class="ph-light ph-plus" aria-hidden="true"></i> Buat Batch</button>
        </div>
        <div v-if="batches.length" class="overflow-x-auto">
            <table class="tbl min-w-[560px]">
                <thead class="bg-elevated/70">
                    <tr><th scope="col" class="th">Kode</th><th scope="col" class="th">Kartu</th><th scope="col" class="th">Status</th><th scope="col" class="th text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="batch in batches" :key="batch.id">
                        <td class="td font-mono text-xs">{{ batch.code }}</td>
                        <td class="td">
                            <p v-if="batch.items.length" class="text-xs">{{ batch.items.map((item) => `${item.slot}. ${item.member_name ?? 'Kartu'}`).join(' · ') }}</p>
                            <span v-else class="text-xs text-muted">Belum ada kartu</span>
                        </td>
                        <td class="td">
                            <span :class="['badge', batch.status === 'PRINTED' ? 'bg-success-soft text-success' : 'border border-line bg-elevated text-muted']">{{ batch.status === 'PRINTED' ? 'Tercetak' : 'Draft' }}</span>
                        </td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button v-if="batch.status === 'DRAFT'" type="button" class="btn-ghost btn-sm min-h-10" @click="tambahKeBatch(batch)">Tambah kartu terpilih</button>
                                <button v-if="batch.status === 'DRAFT' && batch.items.length" type="button" class="btn-ghost btn-sm min-h-10" @click="cetakBatch(batch)">Tandai tercetak</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="p-4 text-xs text-muted">Belum ada batch cetak.</p>
    </section>

    <section v-if="requests.length" class="card mt-4 overflow-hidden">
        <div class="border-b border-line px-4 py-3 sm:px-5">
            <h2 class="text-sm font-bold">Pengajuan KTA menunggu</h2>
            <p class="mt-0.5 text-xs text-muted">Setujui untuk menerbitkan kartu versi baru dari NIA aktif.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[520px]">
                <thead class="bg-elevated/70">
                    <tr><th scope="col" class="th">Anggota</th><th scope="col" class="th">Diajukan</th><th scope="col" class="th text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in requests" :key="row.id">
                        <td class="td text-sm font-semibold">{{ row.member_name }}</td>
                        <td class="td text-xs">{{ row.submitted_at }}</td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button type="button" class="btn-ghost btn-sm min-h-11" @click="prosesPengajuan(row, 'APPROVED')">Setujui</button>
                                <button type="button" class="btn-ghost btn-sm min-h-11 text-danger" @click="prosesPengajuan(row, 'REJECTED')">Tolak</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
