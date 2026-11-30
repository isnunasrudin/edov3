<script setup>
import { computed, nextTick, reactive, ref, useId } from 'vue';
import { Link } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import SearchSelect from './SearchSelect.vue';
import StatusBadge from './StatusBadge.vue';
import { anggotaById, dashboard, kaderisasi, persuratan, ringkasanAnggota } from '@/stores/dashboard';
import { CERTIFICATE_ACCEPT } from '@/stores/kaderisasi';
import { showToast } from '@/composables/useToast';
import { downloadFile } from '@/utils/export';
import { initials } from '@/utils/format';
import { pickImageAttachment } from '@/utils/imageCrop';
import { labelKlasifikasi, labelStatusPeserta, STATUS_PESERTA } from '@/utils/kaderisasi';
import { NOMOR_SERTIFIKAT_PATH } from '@/utils/persuratan';

const props = defineProps({ programId: { type: String, required: true } });
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const modalOpen = ref(false);
const editingId = ref(null);
const deleting = ref(null);
const errors = ref({});
const certificateInput = ref(null);
const certificateEditor = ref(null);
const errorSummary = ref(null);
const form = reactive({ anggotaId: null, status: 'SUBMITTED', isExternal: null, certificate: null });

const participants = computed(() => kaderisasi.daftarPeserta(props.programId).map((entry) => {
    const member = anggotaById(entry.anggotaId);
    return {
        entry, member, profile: member ? ringkasanAnggota(member) : null,
        penomoran: persuratan.nomorSertifikatPeserta(entry.id),
        alasanLepas: kaderisasi.alasanLepasPeserta(entry.id),
    };
}));
const options = computed(() => {
    const existing = new Set(participants.value.map(({ entry }) => entry.anggotaId));
    return dashboard.anggota.filter((member) => !existing.has(member.id)).map((member) => {
        const { nia, banom, kecamatan } = ringkasanAnggota(member);
        return { value: member.id, label: member.nama, description: [banom, nia, kecamatan?.nama].filter(Boolean).join(' · ') };
    });
});
const hasScores = computed(() => editingId.value !== null && kaderisasi.pesertaPunyaNilai(editingId.value));
const unclassified = computed(() => kaderisasi.kuota(props.programId).unclassified);

function openForm(entry = null) {
    editingId.value = entry?.id ?? null;
    Object.assign(form, {
        anggotaId: entry?.anggotaId ?? null,
        status: entry?.status ?? 'SUBMITTED',
        isExternal: entry?.isExternal ?? null,
        certificate: entry?.certificate ?? null,
    });
    errors.value = {};
    if (certificateInput.value) certificateInput.value.value = '';
    modalOpen.value = true;
}

async function updateCertificate(event) {
    const file = await pickImageAttachment(event.target, certificateEditor.value);
    if (!file) return;
    form.certificate = file;
    delete errors.value.certificate;
}

function removeCertificate() {
    form.certificate = null;
    if (certificateInput.value) {
        certificateInput.value.value = '';
        certificateInput.value.focus();
    }
}

function downloadCertificate(file) {
    downloadFile(file.name, file, file.type);
}

async function submit() {
    const result = kaderisasi.simpanPeserta(props.programId, form, editingId.value);
    errors.value = result.errors ?? {};
    if (!result.peserta) {
        await nextTick();
        const first = Object.keys(errors.value)[0];
        (document.getElementById(field(first)) ?? errorSummary.value)?.focus();
        return;
    }
    showToast(editingId.value ? 'Pendaftaran berhasil diperbarui.' : 'Peserta ditambahkan dengan status menunggu konfirmasi.', 'success');
    modalOpen.value = false;
}

function confirmDelete() {
    if (!deleting.value) return;
    const id = deleting.value.entry.id;
    const removed = kaderisasi.hapusPeserta(props.programId, id);
    deleting.value = null;
    showToast(removed ? 'Peserta dilepas dari event.' : kaderisasi.alasanLepasPeserta(id) || 'Pendaftaran tidak dapat dihapus.', removed ? 'success' : 'error');
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold">Pendaftaran Peserta</h2>
                <p class="mt-1 text-xs text-muted">{{ participants.length }} pendaftaran tercatat · {{ unclassified }} belum diklasifikasi (selain yang ditolak)</p>
            </div>
            <button type="button" class="btn-secondary min-h-11" :disabled="!options.length" @click="openForm()">
                <i class="ph-light ph-user-plus" aria-hidden="true"></i>
                Tambah Peserta
            </button>
        </div>
        <p v-if="!options.length" class="text-xs text-muted">Tidak ada akun lain yang dapat ditambahkan dari Data Anggota.</p>

        <div v-if="participants.length" class="overflow-x-auto">
            <table class="tbl min-w-[820px]">
                <caption class="sr-only">Pendaftaran, klasifikasi, dan sertifikat peserta kegiatan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Nama</th>
                        <th scope="col" class="th">NIA / Domisili</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th">Klasifikasi</th>
                        <th scope="col" class="th">Sertifikat</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in participants" :key="row.entry.id" class="hover:bg-elevated/60">
                        <td class="td">
                            <Link v-if="row.member" :href="`/dashboard/anggota/${row.entry.anggotaId}`" class="flex items-center gap-2.5 hover:text-brand">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-soft font-mono text-[10px] font-bold text-brand" aria-hidden="true">{{ initials(row.member.nama) }}</span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold">{{ row.member.nama }}</span>
                                    <span class="block text-[11px] text-muted">{{ row.profile?.banom || '—' }}</span>
                                </span>
                            </Link>
                            <span v-else class="text-muted">Akun tidak ditemukan</span>
                        </td>
                        <td class="td">
                            <span class="block font-mono text-xs">{{ row.profile?.nia ?? '—' }}</span>
                            <span class="block text-[11px] text-muted">{{ row.profile?.kecamatan?.nama ?? '—' }}</span>
                        </td>
                        <td class="td"><StatusBadge :status="labelStatusPeserta(row.entry.status)" /></td>
                        <td class="td text-xs">{{ labelKlasifikasi(row.entry.isExternal) }}</td>
                        <td class="td max-w-48">
                            <Link v-if="row.penomoran" :href="NOMOR_SERTIFIKAT_PATH"
                                :data="{ event: programId, ...(row.penomoran.banom === 'IPPNU' ? { tab: 'ippnu' } : {}) }"
                                class="block break-all font-mono text-xs font-semibold text-brand hover:underline">{{ row.penomoran.nomor }}</Link>
                            <button v-if="row.entry.certificate" type="button" class="btn-ghost btn-sm min-h-11" :aria-label="`Unduh sertifikat ${row.member?.nama ?? 'peserta'}`" @click="downloadCertificate(row.entry.certificate)">
                                <i class="ph-light ph-download-simple" aria-hidden="true"></i>
                                Unduh
                            </button>
                            <span v-else-if="!row.penomoran" class="text-xs text-muted">—</span>
                        </td>
                        <td class="td">
                            <div class="flex justify-end gap-1">
                                <button type="button" class="icon-btn-sm h-11 w-11" :aria-label="`Ubah pendaftaran ${row.member?.nama ?? 'peserta'}`" title="Ubah pendaftaran" @click="openForm(row.entry)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="icon-btn-sm h-11 w-11 hover:text-danger disabled:cursor-not-allowed disabled:opacity-50" :aria-label="`Lepas ${row.member?.nama ?? 'peserta'}`" :title="row.alasanLepas || 'Lepas peserta'" :disabled="!!row.alasanLepas" @click="deleting = row">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else icon="ph-users-three" title="Belum ada peserta" description="Tambahkan akun dari Data Anggota untuk membuat pendaftaran." />
        <p v-if="participants.length" class="text-[11px] text-muted">Peserta tidak dapat dilepas selama masih memiliki nilai atau nomor sertifikat.</p>
    </div>

    <BaseModal :open="modalOpen" :title="editingId ? 'Ubah Pendaftaran' : 'Tambah Peserta'" subtitle="Status dan klasifikasi berlaku untuk event ini saja." @close="modalOpen = false">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="Object.keys(errors).length" ref="errorSummary" tabindex="-1" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">
                {{ errors.form ?? 'Periksa data pendaftaran yang ditandai.' }}
            </p>

            <div v-if="editingId" class="rounded-xl border border-line bg-elevated/50 p-3">
                <p class="text-[11px] text-muted">Anggota</p>
                <p class="text-sm font-semibold">{{ anggotaById(form.anggotaId)?.nama ?? 'Akun tidak ditemukan' }}</p>
            </div>
            <SearchSelect v-else :id="field('anggotaId')" v-model="form.anggotaId" label="Anggota" :options="options" :error="errors.anggotaId" required autofocus placeholder="Pilih akun anggota" search-placeholder="Cari nama, NIA, domisili…" />

            <div v-if="editingId" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label :for="field('status')" class="label">Status <span class="text-danger">*</span></label>
                    <select :id="field('status')" v-model="form.status" class="select min-h-11" :aria-invalid="!!errors.status" :aria-describedby="field('status-note')">
                        <option v-for="status in STATUS_PESERTA" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <p :id="field('status-note')" class="mt-1 text-[11px]" :class="errors.status ? 'text-danger' : 'text-muted'">
                        {{ errors.status || (hasScores ? 'Nilai tetap tersimpan dan ditampilkan saat status Disetujui.' : '') }}
                    </p>
                </div>
                <div>
                    <label :for="field('classification')" class="label">Klasifikasi <span v-if="form.status === 'OK'" class="text-danger">*</span></label>
                    <select :id="field('classification')" v-model="form.isExternal" class="select min-h-11" :aria-required="form.status === 'OK'" :aria-invalid="!!errors.classification" :aria-describedby="field('classification-note')">
                        <option :value="null">Belum diklasifikasi</option>
                        <option :value="false">Internal</option>
                        <option :value="true">Eksternal</option>
                    </select>
                    <p :id="field('classification-note')" class="mt-1 text-[11px]" :class="errors.classification ? 'text-danger' : 'text-muted'">
                        {{ errors.classification || 'Wajib untuk menyetujui peserta.' }}
                    </p>
                </div>
            </div>
            <p v-else class="rounded-xl bg-brand-soft p-3 text-xs text-brand">Pendaftaran baru berstatus Menunggu Konfirmasi. Setelah ditambahkan, buka Ubah Pendaftaran untuk memilih klasifikasi dan menyetujui peserta.</p>

            <div>
                <label :for="field('certificate')" class="label">Sertifikat (opsional)</label>
                <input :id="field('certificate')" ref="certificateInput" type="file" class="input min-h-11 py-2 text-xs" :accept="CERTIFICATE_ACCEPT.join(',')" :aria-invalid="!!errors.certificate" :aria-describedby="field('certificate-note')" @change="updateCertificate" />
                <p :id="field('certificate-note')" class="mt-1 text-[11px]" :class="errors.certificate ? 'text-danger' : 'text-muted'">{{ errors.certificate || 'PDF, JPG, PNG, atau WebP · maks. 5 MB. Gambar bisa diedit atau dibiarkan asli.' }}</p>
                <ImageCropDialog ref="certificateEditor" title="Atur Gambar Sertifikat" :max-input-mb="5" :max-output-mb="5" :max-dimension="2400" allow-original />
                <div v-if="form.certificate" class="mt-2 flex items-center justify-between gap-2 rounded-xl border border-line bg-elevated/40 px-3">
                    <span class="break-all text-xs font-semibold">{{ form.certificate.name }}</span>
                    <button type="button" class="btn-ghost btn-sm min-h-11 shrink-0" @click="removeCertificate">Lepas berkas</button>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="modalOpen = false">Batal</button>
                <button type="submit" class="btn-primary min-h-11">{{ editingId ? 'Simpan Pendaftaran' : 'Tambah Peserta' }}</button>
            </div>
        </form>
    </BaseModal>

    <ConfirmModal
        :open="!!deleting"
        title="Lepas peserta?"
        :message="`Pendaftaran ${deleting?.member?.nama ?? 'peserta ini'} dan sertifikatnya akan dilepas dari event. Akun anggota tidak dihapus.`"
        confirm-label="Lepas peserta"
        @close="deleting = null"
        @confirm="confirmDelete"
    />
</template>
