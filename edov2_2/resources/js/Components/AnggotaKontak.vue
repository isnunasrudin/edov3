<script setup>
import { computed, nextTick, ref, shallowRef, useId, watch } from 'vue';
import VerifikasiKontakModal from './VerifikasiKontakModal.vue';
import { kontakAnggota } from '@/stores/dashboard';
import { anggotaSaya } from '@/stores/sessionDemo';
import { showToast } from '@/composables/useToast';
import { KANAL_KONTAK, normalisasiKontak, samarkanKontak } from '@/utils/kontakAnggota';

const props = defineProps({
    anggotaId: { type: String, required: true },
    mandiri: { type: Boolean, default: false },
});

const prefix = `kontak-${useId()}`;
const jenisKontak = Object.keys(KANAL_KONTAK);
const email = ref('');
const errors = ref({});
const tiket = shallowRef(null);
const kontak = computed(() => kontakAnggota.kontak(props.anggotaId));
const bolehUbah = computed(() => props.mandiri && anggotaSaya.value?.id === props.anggotaId);
const dirty = computed(() => normalisasiKontak('email', email.value) !== (kontak.value.email?.nilai ?? ''));
const status = computed(() => Object.fromEntries(jenisKontak.map((jenis) => {
    const tersimpan = kontak.value[jenis];
    const terverifikasi = !!tersimpan?.terverifikasiPada;
    if (bolehUbah.value && jenis === 'email' && dirty.value) return [jenis, { label: 'Belum disimpan', kelas: 'bg-accent-soft text-accent', terverifikasi: false }];
    if (terverifikasi) return [jenis, { label: 'Terverifikasi (demo)', kelas: 'bg-success-soft text-success', terverifikasi }];
    return [jenis, tersimpan
        ? { label: 'Belum terverifikasi', kelas: 'bg-accent-soft text-accent', terverifikasi }
        : { label: 'Belum diisi', kelas: 'bg-elevated text-muted', terverifikasi }];
})));

function muat() {
    email.value = kontak.value.email?.nilai ?? '';
    errors.value = {};
}

function tutupVerifikasi() {
    kontakAnggota.batalkan(tiket.value);
    tiket.value = null;
}

watch(() => props.anggotaId, () => { tutupVerifikasi(); muat(); }, { immediate: true });
watch(bolehUbah, (boleh) => { if (!boleh) tutupVerifikasi(); });

function fokusInput(jenis) {
    nextTick(() => document.getElementById(`${prefix}-${jenis}`)?.focus());
}

function simpan() {
    if (!bolehUbah.value || !dirty.value) return;
    const hasil = kontakAnggota.simpanEmail(props.anggotaId, email.value);
    if (hasil.error) {
        errors.value.email = hasil.error;
        fokusInput('email');
        return;
    }
    muat();
    showToast('Email disimpan untuk sesi demo.');
}

function bukaVerifikasi(jenis) {
    if (!bolehUbah.value) return;
    const hasil = jenis === 'email' ? kontakAnggota.kirimOtpEmailDemo(props.anggotaId, email.value)
        : kontakAnggota.siapkanPesanWhatsApp(props.anggotaId);
    if (hasil.error) {
        tutupVerifikasi();
        errors.value[jenis] = hasil.error;
        fokusInput(jenis);
        return;
    }
    delete errors.value[jenis];
    tiket.value = hasil.tiket;
}

function tutupModal() {
    const jenis = tiket.value?.jenis;
    tutupVerifikasi();
    // Setelah berhasil, fokus kembali ke input email atau tombol WhatsApp.
    if (jenis && status.value[jenis].terverifikasi) fokusInput(jenis);
}

function tandaiTerverifikasi(jenis, hasil) {
    if (jenis === 'email') email.value = hasil.nilai;
    delete errors.value[jenis];
}
</script>

<template>
    <section :aria-labelledby="`${prefix}-judul`" class="space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand"><i class="ph-light ph-address-book text-lg" aria-hidden="true"></i></span>
            <div>
                <h3 :id="`${prefix}-judul`" class="text-sm font-bold">Kontak &amp; Verifikasi</h3>
                <p class="mt-0.5 text-xs text-muted">{{ bolehUbah ? 'Email dan WhatsApp opsional. Nomor WhatsApp diambil dari pesan yang Anda kirim saat verifikasi.' : 'Kontak disamarkan. Anggota dapat memperbarui dan memverifikasinya dari Profil Saya.' }}</p>
            </div>
        </div>
        <form class="space-y-4" novalidate @submit.prevent="simpan">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <div v-for="(kanal, jenis) in KANAL_KONTAK" :key="jenis" class="min-w-0 rounded-xl border border-line bg-elevated/40 p-3 sm:p-4">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <label v-if="bolehUbah && jenis === 'email'" :for="`${prefix}-${jenis}`" class="flex items-center gap-1.5 text-xs font-semibold">
                            <i :class="['ph-light text-base text-brand', kanal.icon]" aria-hidden="true"></i>{{ kanal.label }}
                        </label>
                        <p v-else class="flex items-center gap-1.5 text-xs font-semibold">
                            <i :class="['ph-light text-base text-brand', kanal.icon]" aria-hidden="true"></i>{{ kanal.label }}
                        </p>
                        <span :class="['badge', status[jenis].kelas]" role="status">
                            <i v-if="status[jenis].terverifikasi" class="ph-light ph-seal-check" aria-hidden="true"></i>{{ status[jenis].label }}
                        </span>
                    </div>
                    <div v-if="bolehUbah && jenis === 'email'" class="flex flex-wrap items-center gap-2">
                        <input :id="`${prefix}-email`" v-model="email" :type="kanal.tipeInput" :autocomplete="kanal.autocomplete"
                            maxlength="254" :placeholder="kanal.contoh" class="input min-h-11 min-w-0 flex-1 basis-44"
                            :aria-invalid="!!errors.email" :aria-describedby="errors.email ? `${prefix}-email-error` : undefined" @input="delete errors.email" />
                        <button v-if="!status.email.terverifikasi" type="button" class="btn-secondary btn-sm min-h-11" :disabled="!email.trim()"
                            @click="bukaVerifikasi('email')">Kirim OTP</button>
                    </div>
                    <div v-else-if="bolehUbah" class="flex min-h-11 flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-muted">{{ kontak.whatsapp?.nilai ?? 'Belum ada nomor WhatsApp.' }}</p>
                        <button :id="`${prefix}-whatsapp`" type="button" class="btn-secondary btn-sm min-h-11"
                            :aria-describedby="errors.whatsapp ? `${prefix}-whatsapp-error` : undefined" @click="bukaVerifikasi('whatsapp')">
                            {{ status.whatsapp.terverifikasi ? 'Ganti Nomor' : 'Verifikasi WhatsApp' }}
                        </button>
                    </div>
                    <p v-else class="break-words text-sm text-muted">{{ kontak[jenis] ? samarkanKontak(jenis, kontak[jenis].nilai) : '—' }}</p>
                    <p v-if="errors[jenis]" :id="`${prefix}-${jenis}-error`" class="mt-1.5 text-xs text-danger" role="alert">{{ errors[jenis] }}</p>
                </div>
            </div>
            <div v-if="bolehUbah" class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">Email yang diubah perlu diverifikasi ulang.</p>
                <div class="flex flex-wrap gap-2">
                    <button v-if="dirty" type="button" class="btn-ghost btn-sm min-h-11" @click="muat">Batalkan</button>
                    <button type="submit" class="btn-primary btn-sm min-h-11" :disabled="!dirty"><i class="ph-light ph-floppy-disk" aria-hidden="true"></i> Simpan Email</button>
                </div>
            </div>
        </form>
        <VerifikasiKontakModal v-if="bolehUbah" :tiket="tiket" @close="tutupModal" @ulang="bukaVerifikasi" @verified="tandaiTerverifikasi" />
    </section>
</template>
