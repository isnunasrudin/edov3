<script setup>
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import { kontakAnggota } from '@/stores/dashboard';
import { KANAL_KONTAK, MENIT_VERIFIKASI } from '@/utils/kontakAnggota';

const props = defineProps({
    tiket: { type: Object, default: null },
    verify: { type: Function, default: null },
});
const emit = defineEmits(['close', 'ulang', 'verified']);
const status = ref('menunggu');
const error = ref('');
const hasilAksi = ref(null);
const kode = ref('');
const inputKode = ref(null);
const kodeId = useId();
const kontakHasil = ref('');
const kanal = computed(() => KANAL_KONTAK[props.tiket?.jenis]);
const viaEmail = computed(() => props.tiket?.jenis === 'email');
let pengiriman;
let kedaluwarsa;

function bersihkanTimer() {
    clearTimeout(pengiriman);
    clearTimeout(kedaluwarsa);
}

watch(() => props.tiket, (tiket, sebelumnya) => {
    bersihkanTimer();
    if (!props.verify) {
        kontakAnggota.batalkan(sebelumnya);
    }
    status.value = 'menunggu';
    error.value = '';
    kode.value = '';
    kontakHasil.value = '';
    if (tiket) {
        if (tiket.jenis === 'email') nextTick(() => inputKode.value?.focus());
        kedaluwarsa = setTimeout(() => {
            if (tiket !== props.tiket) return;
            clearTimeout(pengiriman);
            if (!props.verify) {
                kontakAnggota.batalkan(tiket);
            }
            status.value = 'gagal';
            error.value = tiket.jenis === 'email' ? 'Kode OTP sudah kedaluwarsa. Kirim ulang kode.' : 'Pesan sudah kedaluwarsa. Buat pesan baru untuk melanjutkan.';
            nextTick(() => hasilAksi.value?.focus());
        }, Math.max(0, tiket.kedaluwarsaPada - Date.now()));
    }
}, { immediate: true });

function periksa(proses) {
    const tiket = props.tiket;
    if (!tiket || status.value !== 'menunggu') return;
    status.value = 'memeriksa';
    error.value = '';
    pengiriman = setTimeout(() => {
        if (tiket !== props.tiket) return;
        const hasil = proses(tiket);
        if (hasil.cobaLagi) {
            status.value = 'menunggu';
            error.value = hasil.error;
            nextTick(() => {
                inputKode.value?.focus();
                inputKode.value?.select();
            });
            return;
        }
        clearTimeout(kedaluwarsa);
        if (hasil.error) {
            if (!props.verify) {
                kontakAnggota.batalkan(tiket);
            }
            status.value = 'gagal';
            error.value = hasil.error;
        } else {
            status.value = 'terverifikasi';
            kontakHasil.value = hasil.kontak.nilai;
            emit('verified', tiket.jenis, hasil.kontak);
        }
        nextTick(() => hasilAksi.value?.focus());
    }, 700);
}

function periksaOtp() {
    if (status.value !== 'menunggu') return;
    if (!/^\d{6}$/.test(kode.value)) {
        error.value = 'Masukkan enam digit kode OTP.';
        inputKode.value?.focus();
        return;
    }
    const otp = kode.value;
    periksa(props.verify
        ? (tiket) => props.verify(tiket, otp)
        : (tiket) => kontakAnggota.periksaOtpEmail(tiket, otp));
}

function kirimDemo() {
    periksa(props.verify
        ? (tiket) => props.verify(tiket)
        : kontakAnggota.kirimPesanWhatsAppDemo);
}

onBeforeUnmount(() => {
    bersihkanTimer();
    if (!props.verify) {
        kontakAnggota.batalkan(props.tiket);
    }
});
</script>

<template>
    <BaseModal :open="!!tiket" :title="`Verifikasi ${kanal?.label ?? 'kontak'}`" size="lg"
        :subtitle="viaEmail ? 'Masukkan kode OTP dari email demo.' : 'Kirim pesan. Nomor akan diambil dari pengirimnya.'" @close="$emit('close')">
        <div v-if="tiket" class="space-y-4 p-5">
            <div class="flex items-start gap-2 rounded-xl bg-brand-soft p-3 text-xs text-brand">
                <i class="ph-light ph-info mt-0.5 text-base" aria-hidden="true"></i>
                <p><strong>Simulasi demo.</strong> Tidak ada email atau pesan WhatsApp sungguhan yang dikirim.</p>
            </div>
            <template v-if="viaEmail && status !== 'terverifikasi'">
                <p class="text-xs leading-relaxed text-muted">OTP demo dikirim ke <strong class="[overflow-wrap:anywhere]">{{ tiket.email }}</strong>. Kode berlaku {{ MENIT_VERIFIKASI }} menit.</p>
                <details v-if="status !== 'gagal'" :key="tiket.kode" class="rounded-xl border border-line bg-elevated/60 p-3 text-xs">
                    <summary class="cursor-pointer font-semibold text-brand">Lihat Kotak Masuk Demo</summary>
                    <p class="mt-2 text-muted">Dari {{ kanal.pengirimDemo }} · Kode verifikasi EDO</p>
                    <p class="mt-1 font-mono text-base font-bold tracking-wider select-all">{{ tiket.kode }}</p>
                </details>
                <div v-if="status !== 'gagal'">
                    <label :for="kodeId" class="label">Kode OTP (6 digit)</label>
                    <input :id="kodeId" ref="inputKode" v-model.trim="kode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        class="input min-h-11 font-mono" data-autofocus :disabled="status === 'memeriksa'" :aria-invalid="!!error"
                        :aria-describedby="error ? `${kodeId}-error` : undefined" @input="error = ''" @keydown.enter.prevent="periksaOtp" />
                </div>
            </template>
            <template v-else-if="status !== 'terverifikasi'">
                <div class="space-y-3 rounded-xl border border-line bg-elevated/60 p-4">
                    <p class="text-xs text-muted">Tujuan: <strong class="text-ink">{{ tiket.tujuan }}</strong></p>
                    <div class="border-t border-line pt-3">
                        <p class="text-xs font-semibold">Pesan yang disiapkan sistem</p>
                        <p class="mt-2 rounded-lg bg-surface px-3 py-2 font-mono text-xs select-all">{{ tiket.pesan }}</p>
                    </div>
                </div>
                <p v-if="status === 'menunggu'" class="text-xs leading-relaxed text-muted">Klik <strong>Kirim Pesan Demo</strong> tanpa mengubah isinya. Sistem akan memakai nomor pengirim demo otomatis. Pesan berlaku {{ MENIT_VERIFIKASI }} menit.</p>
            </template>
            <p v-if="error" :id="`${kodeId}-error`" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
            <p v-else role="status" class="flex items-center gap-2 text-xs font-semibold" :class="status === 'terverifikasi' ? 'text-success' : 'text-muted'">
                <i :class="['ph-light text-base', status === 'terverifikasi' ? 'ph-seal-check' : 'ph-hourglass']" aria-hidden="true"></i>
                <span v-if="status === 'terverifikasi'" class="[overflow-wrap:anywhere]">{{ kontakHasil }} terverifikasi (demo).</span>
                <span v-else-if="status === 'memeriksa'">{{ viaEmail ? 'Sistem memeriksa kode OTP…' : 'Sistem menerima pesan dan membaca nomor pengirim…' }}</span>
                <span v-else>{{ viaEmail ? 'Menunggu kode OTP.' : 'Menunggu pesan masuk.' }}</span>
            </p>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <button v-if="status !== 'terverifikasi'" type="button" class="btn-secondary min-h-11" @click="$emit('close')">Batal</button>
                <button v-if="status === 'terverifikasi'" ref="hasilAksi" type="button" class="btn-primary min-h-11" @click="$emit('close')">Selesai</button>
                <button v-else-if="status === 'gagal'" ref="hasilAksi" type="button" class="btn-primary min-h-11" @click="$emit('ulang', tiket.jenis)">{{ viaEmail ? 'Kirim Ulang OTP' : 'Buat Pesan Baru' }}</button>
                <template v-else-if="viaEmail">
                    <button type="button" class="btn-ghost btn-sm min-h-11" :disabled="status === 'memeriksa'" @click="$emit('ulang', tiket.jenis)">Kirim Ulang OTP</button>
                    <button type="button" class="btn-primary min-h-11" :disabled="status === 'memeriksa'" @click="periksaOtp">{{ status === 'memeriksa' ? 'Memeriksa…' : 'Verifikasi OTP' }}</button>
                </template>
                <button v-else type="button" class="btn-primary min-h-11" :disabled="status === 'memeriksa'" @click="kirimDemo">
                    <i class="ph-light ph-paper-plane-tilt" aria-hidden="true"></i>
                    {{ status === 'memeriksa' ? 'Memeriksa…' : 'Kirim Pesan Demo' }}
                </button>
            </div>
        </div>
    </BaseModal>
</template>
