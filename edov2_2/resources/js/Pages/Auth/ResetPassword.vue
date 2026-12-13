<script setup>
import { computed, nextTick, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import AuthBrandHeader from '@/Components/AuthBrandHeader.vue';
import PasswordField from '@/Components/PasswordField.vue';
import { showToast } from '@/composables/useToast';

defineOptions({ layout: AuthLayout, inheritAttrs: false });

const props = defineProps({
    token: { type: String, default: null },
    email: { type: String, default: '' },
});

const resetMode = computed(() => !!props.token);

const form = reactive({ identifier: '', password: '', passwordConfirmation: '' });
const errors = reactive({ identifier: '', password: '', passwordConfirmation: '', reset: '' });
const loading = ref(false);
const sent = ref(false);
const input = ref(null);
const passwordInput = ref(null);

function validIdentifier(value) {
    const term = value.trim();

    if (!term) return false;

    if (term.includes('@')) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(term);
    }

    const digits = term.replace(/\D/g, '');
    return digits.length >= 9 && digits.length <= 15;
}

async function submitRequest() {
    errors.identifier = !form.identifier.trim()
        ? 'Email / No. WhatsApp wajib diisi.'
        : !validIdentifier(form.identifier)
          ? 'Masukkan email atau nomor WhatsApp yang valid.'
          : '';

    if (errors.identifier) {
        await nextTick();
        input.value?.focus();
        return;
    }

    loading.value = true;

    router.post('/forgot-password', { identifier: form.identifier }, {
        onSuccess: () => {
            sent.value = true;
            showToast('Jika email terdaftar, tautan reset sudah dibuat.', 'info');
        },
        onError: (serverErrors) => {
            errors.identifier = serverErrors.identifier ?? '';
            showToast('Periksa kembali isian Anda.', 'error');
            nextTick(() => input.value?.focus());
        },
        onFinish: () => {
            loading.value = false;
        },
    });
}

async function submitReset() {
    errors.password = !form.password
        ? 'Kata sandi baru wajib diisi.'
        : form.password.length < 8
          ? 'Kata sandi minimal 8 karakter.'
          : '';
    errors.passwordConfirmation = form.password !== form.passwordConfirmation
        ? 'Konfirmasi kata sandi tidak cocok.'
        : '';

    if (errors.password || errors.passwordConfirmation) {
        await nextTick();
        passwordInput.value?.focus();
        return;
    }

    loading.value = true;

    router.post('/reset-password', {
        token: props.token,
        email: props.email,
        password: form.password,
        password_confirmation: form.passwordConfirmation,
    }, {
        onError: (serverErrors) => {
            errors.reset = serverErrors.email ?? serverErrors.password ?? 'Tautan tidak valid atau sudah kedaluwarsa.';
            showToast('Gagal memperbarui kata sandi.', 'error');
        },
        onFinish: () => {
            loading.value = false;
        },
    });
}

function submit() {
    return resetMode.value ? submitReset() : submitRequest();
}
</script>

<template>
    <Head title="Lupa Sandi · EDO v2" />

    <div class="flex min-h-dvh flex-col">
        <AuthBrandHeader />

        <div class="flex flex-1 items-center justify-center px-4 pb-10 pt-2 sm:px-6">
            <div class="w-full max-w-md">
                <div class="text-center">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80">
                        <i class="ph-light ph-lock-key" aria-hidden="true"></i>
                        Pemulihan akun
                    </span>
                    <h1 class="mt-4 text-3xl font-semibold tracking-[-0.04em] text-white sm:text-4xl">
                        {{ resetMode ? 'Sandi baru' : 'Lupa kata sandi?' }}
                    </h1>
                    <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-white/60">
                        {{ resetMode
                            ? `Buat kata sandi baru untuk ${email || 'akun Anda'}.`
                            : 'Masukkan email atau nomor WhatsApp yang terdaftar.' }}
                    </p>
                </div>

                <div class="card mt-7 p-6 text-ink sm:p-8">
                    <div v-if="resetMode">
                        <div class="mb-5 flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-2xl bg-brand-soft text-brand">
                                <i class="ph-light ph-key text-base" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="text-sm font-bold">Tetapkan kata sandi</p>
                                <p class="text-[11px] text-muted">Minimal 8 karakter.</p>
                            </div>
                        </div>

                        <form class="space-y-4" novalidate @submit.prevent="submit">
                            <PasswordField
                                id="reset-new-password"
                                ref="passwordInput"
                                v-model="form.password"
                                label="Kata sandi baru"
                                placeholder="Buat kata sandi baru"
                                autocomplete="new-password"
                                :error="errors.password"
                            />

                            <PasswordField
                                id="reset-confirm-password"
                                v-model="form.passwordConfirmation"
                                label="Ulangi kata sandi"
                                placeholder="Ulangi kata sandi baru"
                                autocomplete="new-password"
                                :error="errors.passwordConfirmation"
                            />

                            <p v-if="errors.reset" class="text-[11px] font-medium text-danger">{{ errors.reset }}</p>

                            <button type="submit" class="btn-primary group h-11 w-full" :disabled="loading">
                                <template v-if="loading">
                                    <i class="ph-light ph-circle-notch animate-spin text-base" aria-hidden="true"></i>
                                    <span>Menyimpan…</span>
                                </template>
                                <template v-else>
                                    <span>Simpan kata sandi</span>
                                    <span class="btn-trail" aria-hidden="true">
                                        <i class="ph-light ph-check text-sm"></i>
                                    </span>
                                </template>
                            </button>
                        </form>
                    </div>

                    <div v-else-if="!sent">
                        <div class="mb-5 flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-2xl bg-brand-soft text-brand">
                                <i class="ph-light ph-lock-key text-base" aria-hidden="true"></i>
                            </span>
                            <div>
                                <p class="text-sm font-bold">Reset kata sandi</p>
                                <p class="text-[11px] text-muted">Kami akan mengirim tautan pemulihan.</p>
                            </div>
                        </div>

                        <form class="space-y-4" novalidate @submit.prevent="submit">
                            <div>
                                <label for="reset-identifier" class="label">
                                    Email / No. WhatsApp <span class="text-danger">*</span>
                                </label>
                                <div class="relative">
                                    <i class="ph-light ph-user pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                                    <input
                                        id="reset-identifier"
                                        ref="input"
                                        v-model="form.identifier"
                                        type="text"
                                        inputmode="email"
                                        autocomplete="username"
                                        autocapitalize="none"
                                        class="input h-11 pl-10"
                                        placeholder="Alamat Email / No. WhatsApp"
                                        :aria-invalid="!!errors.identifier"
                                        :aria-describedby="errors.identifier ? 'reset-error' : undefined"
                                        :class="errors.identifier ? 'border-danger focus:border-danger focus:ring-danger/20' : ''"
                                    />
                                </div>
                                <p v-if="errors.identifier" id="reset-error" class="mt-1 text-[11px] font-medium text-danger">{{ errors.identifier }}</p>
                            </div>

                            <button type="submit" class="btn-primary group h-11 w-full" :disabled="loading">
                                <template v-if="loading">
                                    <i class="ph-light ph-circle-notch animate-spin text-base" aria-hidden="true"></i>
                                    <span>Memproses…</span>
                                </template>
                                <template v-else>
                                    <span>Kirim tautan reset</span>
                                    <span class="btn-trail" aria-hidden="true">
                                        <i class="ph-light ph-arrow-right text-sm"></i>
                                    </span>
                                </template>
                            </button>
                        </form>
                    </div>

                    <div v-else class="text-center">
                        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-success-soft text-success">
                            <i class="ph-light ph-check-circle text-2xl" aria-hidden="true"></i>
                        </span>
                        <h2 class="mt-4 text-lg font-bold">Tautan reset dibuat</h2>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            Jika <span class="font-semibold text-ink">{{ form.identifier }}</span> terdaftar,
                            tautan pemulihan berlaku 60 menit. Periksa kotak masuk email Anda.
                        </p>
                        <Link href="/login" class="btn-primary mt-5 h-11 w-full">
                            Kembali ke halaman masuk
                        </Link>
                    </div>

                    <p class="mt-5 text-center text-xs">
                        <Link href="/login" class="inline-flex min-h-6 items-center gap-1 font-semibold text-brand hover:underline">
                            <i class="ph-light ph-arrow-left text-sm" aria-hidden="true"></i>
                            Kembali ke masuk
                        </Link>
                    </p>

                    <p class="mt-4 flex items-start gap-2 rounded-xl bg-elevated p-3 text-[11px] leading-relaxed text-muted">
                        <i class="ph-light ph-info mt-0.5 text-base" aria-hidden="true"></i>
                        Reset lewat WhatsApp belum tersedia. Gunakan email terdaftar.
                    </p>
                </div>

                <p class="mt-6 text-center text-[10px] leading-relaxed text-white/60">
                    Butuh bantuan? Hubungi Sekretariat PC IPNU &amp; IPPNU Trenggalek.<br />
                    © 2026 EDO v2
                </p>
            </div>
        </div>
    </div>
</template>
