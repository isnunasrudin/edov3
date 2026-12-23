<script setup>
import { reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import VerifikasiKontakModal from './VerifikasiKontakModal.vue';
import { showToast } from '@/composables/useToast';
import { KANAL_KONTAK, MENIT_VERIFIKASI, normalisasiKontak } from '@/utils/kontakAnggota';

const props = defineProps({
    profile: { type: Object, required: true },
    endpoint: { type: String, required: true },
});

const drafts = reactive({
    email: props.profile.contacts?.email ?? '',
    whatsapp: props.profile.contacts?.whatsapp ?? '',
});
const errors = ref({});
const tiket = ref(null);
const saving = ref(null);

function inputType(jenis) {
    return KANAL_KONTAK[jenis]?.tipeInput ?? (jenis === 'email' ? 'email' : 'tel');
}

function inputAutocomplete(jenis) {
    return KANAL_KONTAK[jenis]?.autocomplete ?? (jenis === 'email' ? 'email' : 'tel');
}

function inputPlaceholder(jenis) {
    return KANAL_KONTAK[jenis]?.contoh ?? '08xxxxxxxxxx';
}

function normalizedDraft(jenis) {
    const raw = String(drafts[jenis] ?? '').trim();

    if (raw === '') return '';

    return normalisasiKontak(jenis, raw);
}

function hasChanges(jenis) {
    const saved = String(props.profile.contacts?.[jenis] ?? '');
    const draft = normalizedDraft(jenis);

    if (draft === null) {
        return String(drafts[jenis] ?? '').trim() !== saved;
    }

    return draft !== saved;
}

function validationError(jenis) {
    return KANAL_KONTAK[jenis]?.error
        ?? (jenis === 'email' ? 'Masukkan alamat email yang valid.' : 'Masukkan nomor WhatsApp yang valid.');
}

function makeTicket(jenis, value) {
    const expires = Date.now() + MENIT_VERIFIKASI * 60_000;

    if (jenis === 'email') {
        return {
            jenis,
            email: value,
            kode: String(100000 + Math.floor(Math.random() * 900000)),
            expires,
            kedaluwarsaPada: expires,
        };
    }

    const kode = Math.random().toString(36).slice(2, 8).toUpperCase().padStart(6, '0');

    return {
        jenis,
        tujuan: value,
        pesan: `EDO VERIFIKASI ${kode}`,
        nilai: value,
        expires,
        kedaluwarsaPada: expires,
    };
}

function verifyTicket(ticket, code = null) {
    if (ticket.jenis === 'email') {
        if (String(code ?? '') !== ticket.kode) {
            return {
                error: 'Kode OTP salah. Cek Kotak Masuk Demo dan coba lagi.',
                cobaLagi: true,
            };
        }

        return { kontak: { nilai: ticket.email } };
    }

    return { kontak: { nilai: ticket.tujuan } };
}

function patchContact(jenis, value, verified = false) {
    if (saving.value !== null) return;

    saving.value = jenis;
    errors.value[jenis] = '';

    const payload = { [jenis]: value };

    if (verified) {
        payload.verified = true;
    }

    router.patch(props.endpoint, payload, {
        preserveScroll: true,
        onSuccess: () => {
            const normalized = value === '' ? '' : (normalisasiKontak(jenis, value) ?? value);
            drafts[jenis] = normalized;
            tiket.value = null;
            const label = KANAL_KONTAK[jenis]?.label ?? 'Kontak';
            showToast(value === '' ? `${label} dihapus.` : `${label} terverifikasi dan disimpan.`);
        },
        onError: (serverErrors) => {
            errors.value[jenis] = serverErrors[jenis] ?? 'Kontak gagal disimpan.';
            tiket.value = null;
        },
        onFinish: () => {
            saving.value = null;
        },
    });
}

function mulaiVerifikasi(jenis) {
    const kanal = KANAL_KONTAK[jenis];

    if (!kanal) return;

    const raw = String(drafts[jenis] ?? '').trim();
    errors.value[jenis] = '';

    if (raw === '') {
        if (props.profile.contacts?.[jenis]) {
            patchContact(jenis, '');
        } else {
            errors.value[jenis] = `${kanal.label} wajib diisi.`;
        }

        return;
    }

    const normalized = normalisasiKontak(jenis, raw);

    if (!normalized) {
        errors.value[jenis] = validationError(jenis);
        return;
    }

    if (props.profile.is_self) {
        patchContact(jenis, normalized, true);
        return;
    }

    tiket.value = makeTicket(jenis, normalized);
}

function onVerified(jenis, hasil) {
    patchContact(jenis, hasil?.nilai ?? drafts[jenis], true);
}

function closeVerification() {
    tiket.value = null;
}
</script>

<template>
    <div class="p-5">
        <div class="mb-4 flex items-center gap-2.5">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                <i class="ph-light ph-address-book text-lg" aria-hidden="true"></i>
            </span>
            <div>
                <h3 class="text-sm font-bold">Kontak &amp; Verifikasi</h3>
                <p class="mt-0.5 text-xs text-muted">Setiap kredensial disimpan setelah diverifikasi melalui modal.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <div v-for="(kanal, jenis) in KANAL_KONTAK" :key="jenis" class="min-w-0 rounded-xl border border-line bg-elevated/40 p-3 sm:p-4">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label :for="`kontak-${jenis}`" class="flex items-center gap-1.5 text-xs font-semibold">
                        <i :class="['ph-light text-base text-brand', kanal.icon]" aria-hidden="true"></i>{{ kanal.label }}
                    </label>
                    <span class="badge" :class="profile.contacts?.[jenis] ? 'bg-success-soft text-success' : 'bg-elevated text-muted'">
                        {{ profile.contacts?.[jenis] ? 'Tersimpan' : 'Belum diisi' }}
                    </span>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        :id="`kontak-${jenis}`"
                        v-model="drafts[jenis]"
                        :type="inputType(jenis)"
                        :autocomplete="inputAutocomplete(jenis)"
                        :placeholder="inputPlaceholder(jenis)"
                        maxlength="254"
                        class="input min-h-11 min-w-0 flex-1"
                        :aria-invalid="!!errors[jenis]"
                        :aria-describedby="errors[jenis] ? `kontak-${jenis}-error` : `kontak-${jenis}-hint`"
                        @input="delete errors[jenis]"
                        @keydown.enter.prevent="mulaiVerifikasi(jenis)"
                    />
                    <button
                        type="button"
                        class="btn-primary btn-sm min-h-11 shrink-0"
                        :disabled="saving === jenis || !hasChanges(jenis)"
                        @click="mulaiVerifikasi(jenis)"
                    >
                        <i class="ph-light ph-floppy-disk" aria-hidden="true"></i>
                        {{ saving === jenis ? 'Menyimpan…' : 'Simpan' }}
                    </button>
                </div>

                <p :id="`kontak-${jenis}-hint`" class="mt-1.5 text-[11px] text-muted">
                    {{ jenis === 'email' ? (profile.is_self ? 'Klik Simpan untuk langsung menyimpan email.' : 'Klik Simpan untuk verifikasi OTP email.') : (profile.is_self ? 'Klik Simpan untuk langsung menyimpan nomor WhatsApp.' : 'Klik Simpan untuk verifikasi melalui pesan WhatsApp demo.') }}
                </p>
                <p v-if="errors[jenis]" :id="`kontak-${jenis}-error`" role="alert" class="mt-1.5 text-xs text-danger">
                    {{ errors[jenis] }}
                </p>
            </div>
        </div>

        <VerifikasiKontakModal
            :tiket="tiket"
            :verify="verifyTicket"
            @close="closeVerification"
            @ulang="mulaiVerifikasi"
            @verified="onVerified"
        />
    </div>
</template>
