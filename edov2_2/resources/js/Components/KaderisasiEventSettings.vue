<script setup>
import { computed, ref, shallowRef, useId } from 'vue';
import SearchSelect from './SearchSelect.vue';
import ImageCropDialog from './ImageCropDialog.vue';
import { anggotaById, dashboard, kaderisasi, niaAnggota } from '@/stores/dashboard';
import { CERTIFICATE_ACCEPT } from '@/stores/kaderisasi';
import { showToast } from '@/composables/useToast';
import { downloadFile } from '@/utils/export';
import { formatNumber } from '@/utils/format';
import { pickImageAttachment } from '@/utils/imageCrop';

const props = defineProps({ programId: { type: String, required: true } });
const prefix = useId();
const field = (key) => `${prefix}-${key}`;

const initialStaff = kaderisasi.daftarTim(props.programId);
const trainerIds = ref(initialStaff.filter((row) => row.role === 'trainer').map((row) => row.anggotaId));
const responsibleId = ref(initialStaff.find((row) => row.role === 'responsible')?.anggotaId ?? null);
const staffError = ref('');
const options = computed(() => dashboard.anggota.map((row) => ({ value: row.id, label: row.nama, description: niaAnggota(row.id) ?? '' })));
const trainerOptions = computed(() => options.value.filter((row) => !trainerIds.value.includes(row.value)));

const payment = computed(() => kaderisasi.pembayaranSertifikat(props.programId));
const fee = ref(payment.value?.fee ?? '');
const recipientId = ref(payment.value?.recipientId ?? null);
const receipt = shallowRef(undefined);
const receiptInput = ref(null);
const receiptEditor = ref(null);
const paymentError = ref('');
const shownReceipt = computed(() => receipt.value !== undefined ? receipt.value : kaderisasi.buktiPembayaran(props.programId)?.file ?? null);

function addTrainer(id) {
    if (id && !trainerIds.value.includes(id)) trainerIds.value.push(id);
}

function saveStaff() {
    const result = kaderisasi.simpanTim(props.programId, { trainerIds: trainerIds.value, responsibleId: responsibleId.value });
    staffError.value = result.error ?? '';
    if (result.saved) showToast('Tim pengkaderan disimpan.');
}

async function changeReceipt(event) {
    const file = await pickImageAttachment(event.target, receiptEditor.value);
    if (file) receipt.value = file;
}

function removeReceipt() {
    receipt.value = null;
    if (receiptInput.value) {
        receiptInput.value.value = '';
        receiptInput.value.focus();
    }
}

function savePayment() {
    const result = kaderisasi.simpanPembayaranSertifikat(props.programId, { fee: fee.value, recipientId: recipientId.value, receipt: receipt.value });
    paymentError.value = result.error ?? '';
    if (!result.saved) return;
    receipt.value = undefined;
    if (receiptInput.value) receiptInput.value.value = '';
    showToast('Pengaturan pembayaran sertifikat disimpan di sesi demo.');
}

function downloadReceipt() {
    if (shownReceipt.value) downloadFile(shownReceipt.value.name, shownReceipt.value, shownReceipt.value.type);
}
</script>

<template>
    <div class="space-y-5">
        <div>
            <h2 class="text-sm font-bold">Pengaturan Event</h2>
            <p class="mt-1 text-xs text-muted">Tim dan pembayaran hanya berlaku untuk event ini. Penugasan tidak memberikan hak akses di prototipe.</p>
        </div>
        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="saveStaff">
            <div>
                <h3 class="text-sm font-semibold">Tim Pengkaderan</h3>
                <p class="mt-1 text-xs text-muted">Pilih beberapa instruktur/pelatih dan paling banyak satu penanggung jawab.</p>
            </div>
            <div v-if="staffError" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ staffError }}</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <SearchSelect :id="field('trainer')" :model-value="null" label="Instruktur / Pelatih" :options="trainerOptions" :clearable="false" placeholder="Tambahkan instruktur/pelatih" @update:model-value="addTrainer" />
                    <ul v-if="trainerIds.length" class="mt-2 space-y-2" aria-label="Instruktur dan pelatih terpilih">
                        <li v-for="id in trainerIds" :key="id" class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface pl-3 text-xs">
                            {{ anggotaById(id)?.nama ?? 'Akun tidak ditemukan' }}
                            <button type="button" class="icon-btn-sm h-11 w-11 shrink-0" :aria-label="`Lepas ${anggotaById(id)?.nama ?? 'instruktur'}`" @click="trainerIds = trainerIds.filter((key) => key !== id)"><i class="ph-light ph-x" aria-hidden="true"></i></button>
                        </li>
                    </ul>
                </div>
                <SearchSelect :id="field('responsible')" v-model="responsibleId" label="Penanggung Jawab" :options="options" placeholder="Pilih penanggung jawab" />
            </div>
            <div class="flex justify-end"><button type="submit" class="btn-primary min-h-11">Simpan Tim</button></div>
        </form>

        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="savePayment">
            <div>
                <h3 class="text-sm font-semibold">Pembayaran Sertifikat</h3>
                <p class="mt-1 text-xs text-muted">Atur biaya, akun penerima, dan bukti jika ada. Form ini tidak memproses pembayaran.</p>
                <p v-if="payment" class="mt-2 text-xs font-semibold">Tersimpan: Rp{{ formatNumber(payment.fee) }} · {{ anggotaById(payment.recipientId)?.nama }}</p>
            </div>
            <div v-if="paymentError" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ paymentError }}</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label :for="field('fee')" class="label">Biaya sertifikat (Rp) <span class="text-danger">*</span></label>
                    <input :id="field('fee')" v-model.number="fee" required type="number" min="0" step="1" class="input min-h-11" :aria-describedby="field('fee-note')" />
                    <p :id="field('fee-note')" class="mt-1 text-[11px] text-muted">Isi 0 bila gratis.</p>
                </div>
                <SearchSelect :id="field('recipient')" v-model="recipientId" label="Penerima pembayaran" required :options="options" placeholder="Pilih akun penerima" />
            </div>
            <div>
                <label :for="field('receipt')" class="label">Bukti pembayaran (opsional)</label>
                <input :id="field('receipt')" ref="receiptInput" type="file" class="input min-h-11 py-2 text-xs" :accept="CERTIFICATE_ACCEPT.join(',')" :aria-describedby="field('receipt-note')" @change="changeReceipt" />
                <p :id="field('receipt-note')" class="mt-1 text-[11px] text-muted">PDF, JPG, PNG, atau WebP · maks. 10 MB. Gambar bisa diedit atau dibiarkan asli.</p>
                <ImageCropDialog ref="receiptEditor" title="Atur Gambar Bukti Pembayaran" :max-output-mb="10" :max-dimension="2400" allow-original />
                <div v-if="shownReceipt" class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="break-all font-semibold">{{ shownReceipt.name }}</span>
                    <button v-if="receipt === undefined" type="button" class="btn-ghost btn-sm min-h-11" @click="downloadReceipt">Unduh</button>
                    <button type="button" class="btn-ghost btn-sm min-h-11 text-danger" @click="removeReceipt">Lepas bukti</button>
                </div>
                <p v-else-if="receipt === null" class="mt-2 text-xs text-muted">Bukti akan dilepas ketika pengaturan disimpan.</p>
            </div>
            <div class="flex justify-end"><button type="submit" class="btn-primary min-h-11">Simpan Pembayaran</button></div>
        </form>
    </div>
</template>
