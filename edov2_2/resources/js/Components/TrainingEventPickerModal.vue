<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import BaseModal from './BaseModal.vue';
import CertificateUploadField from './CertificateUploadField.vue';
import KaderisasiEventForm from './KaderisasiEventForm.vue';
import { showToast } from '@/composables/useToast';
import { formatDate } from '@/utils/format';

const props = defineProps({
    open: { type: Boolean, default: false },
    units: { type: Array, default: () => [] },
    basePath: { type: String, default: '/me/pengkaderan' },
});

const emit = defineEmits(['close', 'added']);

const SEARCH_URL = computed(() => `${props.basePath}/search`);
const mode = ref('search');
const query = ref('');
const items = ref([]);
const loading = ref(false);
const errorMessage = ref('');
const createError = ref('');
const certificateError = ref('');
const creating = ref(false);
const saving = ref(false);
const selected = ref(null);
const certificate = ref(null);

let timer = null;
let controller = null;

const hasQuery = computed(() => query.value.trim() !== '');
const title = computed(() => (mode.value === 'create' ? 'Tambahkan Kegiatan Pengkaderan' : 'Tambahkan Pengkaderan'));
const subtitle = computed(() => {
    if (mode.value === 'create') return 'Isi data kegiatan baru, lalu simpan ke riwayat pengkaderan Anda.';
    if (mode.value === 'confirm') return 'Tambahkan file sertifikat jika ada, lalu simpan ke riwayat pengkaderan Anda.';
    return 'Cari kegiatan berdasarkan nama, pimpinan penyelenggara, tempat, atau tahun.';
});

watch(certificate, () => {
    certificateError.value = '';
});

function reset() {
    window.clearTimeout(timer);
    controller?.abort();
    controller = null;
    mode.value = 'search';
    query.value = '';
    items.value = [];
    loading.value = false;
    errorMessage.value = '';
    createError.value = '';
    certificateError.value = '';
    creating.value = false;
    saving.value = false;
    selected.value = null;
    certificate.value = null;
}

async function search(term) {
    const keyword = term.trim();

    if (keyword === '') {
        controller?.abort();
        controller = null;
        items.value = [];
        loading.value = false;
        errorMessage.value = '';
        return;
    }

    controller?.abort();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    errorMessage.value = '';

    try {
        const params = new URLSearchParams({ q: keyword });
        const response = await fetch(`${SEARCH_URL.value}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: current.signal,
        });

        if (!response.ok) throw new Error('Search failed');

        const data = await response.json();

        if (controller === current) {
            items.value = data.items ?? [];
        }
    } catch (error) {
        if (error.name !== 'AbortError' && controller === current) {
            items.value = [];
            errorMessage.value = 'Pencarian gagal dimuat.';
        }
    } finally {
        if (controller === current) {
            loading.value = false;
        }
    }
}

function queueSearch() {
    window.clearTimeout(timer);
    const term = query.value.trim();

    controller?.abort();
    controller = null;
    items.value = [];
    errorMessage.value = '';

    if (term === '') {
        loading.value = false;
        return;
    }

    loading.value = true;
    timer = window.setTimeout(() => search(term), 220);
}

function selectExisting(item) {
    if (item.remaining === 0) return;

    selected.value = item;
    certificate.value = null;
    certificateError.value = '';
    errorMessage.value = '';
    mode.value = 'confirm';
}

function openCreate() {
    createError.value = '';
    certificateError.value = '';
    certificate.value = null;
    mode.value = 'create';
}

function backToSearch() {
    createError.value = '';
    certificateError.value = '';
    certificate.value = null;
    mode.value = 'search';
}

function backFromConfirm() {
    errorMessage.value = '';
    certificateError.value = '';
    certificate.value = null;
    selected.value = null;
    mode.value = 'search';
}

function submitExisting() {
    if (saving.value || !selected.value) return;

    saving.value = true;
    errorMessage.value = '';
    certificateError.value = '';

    const payload = certificate.value ? { certificate: certificate.value } : {};

    router.post(`${props.basePath}/${selected.value.id}/daftar`, payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showToast('Kegiatan pengkaderan ditambahkan.');
            emit('added');
        },
        onError: (errors) => {
            certificateError.value = errors.certificate ?? '';
            errorMessage.value = errors.event
                ?? Object.entries(errors).find(([key]) => key !== 'certificate')?.[1]
                ?? '';
        },
        onFinish: () => {
            saving.value = false;
        },
    });
}

function createEvent(payload) {
    if (creating.value) return;

    creating.value = true;
    createError.value = '';
    certificateError.value = '';

    const body = { ...payload };

    if (certificate.value) {
        body.certificate = certificate.value;
    }

    router.post(props.basePath, body, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showToast('Kegiatan pengkaderan ditambahkan.');
            emit('added');
        },
        onError: (errors) => {
            certificateError.value = errors.certificate ?? '';
            createError.value = errors.event
                ?? errors.name
                ?? errors.training_type_code
                ?? errors.organizer_ids
                ?? errors.start_date
                ?? errors.location
                ?? errors.external_organizer_name
                ?? Object.entries(errors).find(([key]) => key !== 'certificate')?.[1]
                ?? '';
        },
        onFinish: () => {
            creating.value = false;
        },
    });
}

watch(
    () => props.open,
    () => reset(),
    { immediate: true },
);

onBeforeUnmount(reset);
</script>

<template>
    <BaseModal :open="open" :title="title" :subtitle="subtitle" size="xl" @close="$emit('close')">
        <ol class="flex flex-wrap items-center gap-2 border-b border-line bg-elevated/30 px-5 py-3 text-[11px] font-semibold" aria-label="Langkah menambahkan pengkaderan">
            <li class="flex items-center gap-2" :aria-current="mode === 'search' ? 'step' : undefined">
                <span
                    :class="[
                        'grid h-6 w-6 place-items-center rounded-full text-[11px] transition',
                        mode === 'search' ? 'bg-brand text-brand-fg' : 'bg-brand-soft text-brand',
                    ]"
                    aria-hidden="true"
                >
                    {{ mode === 'search' ? '1' : '✓' }}
                </span>
                <span :class="mode === 'search' ? 'text-ink' : 'text-muted'">Cari Kegiatan</span>
            </li>
            <li aria-hidden="true" class="h-px min-w-6 flex-1 bg-line"></li>
            <li class="flex items-center gap-2" :aria-current="mode !== 'search' ? 'step' : undefined">
                <span
                    :class="[
                        'grid h-6 w-6 place-items-center rounded-full text-[11px] transition',
                        mode !== 'search' ? 'bg-brand text-brand-fg' : 'bg-surface text-muted ring-1 ring-line',
                    ]"
                    aria-hidden="true"
                >2</span>
                <span :class="mode !== 'search' ? 'text-ink' : 'text-muted'">Data &amp; Sertifikat</span>
            </li>
        </ol>

        <div v-if="mode === 'search'" class="p-5">
            <div class="relative">
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input
                    v-model="query"
                    type="search"
                    data-autofocus
                    class="input min-h-12 pl-10"
                    placeholder="Cari nama kegiatan, pimpinan, tempat, atau tahun…"
                    aria-label="Cari kegiatan pengkaderan"
                    @input="queueSearch"
                />
            </div>
            <p class="mt-1.5 text-[11px] text-muted">
                Contoh: {{ 'MAKESTA' }}, {{ 'PC IPNU' }}, {{ 'SMKN 1' }}, atau {{ '2026' }}.
            </p>

            <p v-if="errorMessage" role="alert" class="mt-3 rounded-xl border border-danger/30 bg-danger-soft px-3 py-2 text-xs font-medium text-danger">
                {{ errorMessage }}
            </p>

            <div class="mt-4 max-h-[min(24rem,50dvh)] space-y-2 overflow-y-auto pr-1">
                <p v-if="loading" role="status" class="flex items-center justify-center gap-2 rounded-xl border border-line bg-elevated/40 px-4 py-8 text-xs text-muted">
                    <i class="ph-light ph-circle-notch animate-spin text-base" aria-hidden="true"></i> Mencari kegiatan…
                </p>

                <template v-else-if="items.length">
                    <button
                        v-for="item in items"
                        :key="item.id"
                        type="button"
                        class="flex w-full cursor-pointer flex-col gap-2 rounded-xl border border-line/70 bg-surface p-4 text-left transition hover:border-brand/40 hover:bg-elevated/40 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="item.remaining === 0"
                        @click="selectExisting(item)"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="badge bg-elevated text-muted">{{ item.code ?? 'Kegiatan' }}</span>
                            <span v-if="item.remaining !== null" class="text-[11px] text-muted">{{ item.remaining }} slot</span>
                        </span>
                        <span class="block text-sm font-semibold text-ink">{{ item.name ?? item.code ?? 'Kegiatan kaderisasi' }}</span>
                        <span class="block text-[11px] text-muted">
                            {{ item.start_date ? formatDate(item.start_date) : 'Jadwal menyusul' }}
                            · {{ item.location || 'Lokasi menyusul' }}
                        </span>
                        <span class="block text-[11px] text-muted">Penyelenggara: {{ item.organizer }}</span>
                        <span class="btn-primary mt-1 min-h-10 w-full justify-center pointer-events-none">
                            {{ item.remaining === 0 ? 'Kuota penuh' : 'Tambahkan' }}
                        </span>
                    </button>
                </template>

                <div v-else-if="!errorMessage" class="rounded-xl border border-dashed border-line bg-elevated/30 px-4 py-8 text-center">
                    <template v-if="hasQuery">
                        <p class="text-sm font-semibold">Kegiatan tidak ditemukan</p>
                        <p class="mt-1 text-xs text-muted">Tidak ada hasil untuk “{{ query.trim() }}”.</p>
                    </template>
                    <template v-else>
                        <p class="text-sm font-semibold">Mulai mencari kegiatan</p>
                        <p class="mt-1 text-xs text-muted">Ketik nama kegiatan, pimpinan, tempat, atau tahun untuk melihat hasil.</p>
                    </template>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-muted">Ingin menambahkan kegiatan yang belum ada?</p>
                <button type="button" class="btn-secondary min-h-11" @click="openCreate">
                    <i class="ph-light ph-plus" aria-hidden="true"></i> Tambahkan Kegiatan Baru
                </button>
            </div>
        </div>

        <div v-else-if="mode === 'confirm'" class="p-5">
            <button type="button" class="btn-ghost btn-sm mb-3 min-h-10" @click="backFromConfirm">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Kembali ke pencarian
            </button>

            <p v-if="errorMessage" role="alert" class="mb-3 rounded-xl border border-danger/30 bg-danger-soft px-3 py-2 text-xs font-medium text-danger">
                {{ errorMessage }}
            </p>

            <div v-if="selected" class="rounded-2xl border border-line/70 bg-elevated/30 p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="badge bg-brand-soft text-brand">{{ selected.code ?? 'Kegiatan' }}</span>
                    <span v-if="selected.remaining !== null" class="text-[11px] text-muted">{{ selected.remaining }} slot</span>
                </div>
                <h3 class="mt-2 text-base font-bold">{{ selected.name ?? selected.code ?? 'Kegiatan kaderisasi' }}</h3>
                <p class="mt-1 text-xs text-muted">
                    {{ selected.start_date ? formatDate(selected.start_date) : 'Jadwal menyusul' }}
                    · {{ selected.location || 'Lokasi menyusul' }}
                </p>
                <p class="mt-0.5 text-xs text-muted">Penyelenggara: {{ selected.organizer }}</p>
            </div>

            <CertificateUploadField v-model="certificate" :error="certificateError" class="mt-4" />

            <div class="mt-4 flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" :disabled="saving" @click="backFromConfirm">Batal</button>
                <button type="button" class="btn-primary min-h-11" :disabled="saving" @click="submitExisting">
                    <i class="ph-light ph-plus" aria-hidden="true"></i>
                    {{ saving ? 'Menambahkan…' : 'Tambahkan' }}
                </button>
            </div>
        </div>

        <div v-else class="p-5">
            <button type="button" class="btn-ghost btn-sm mb-3 min-h-10" @click="backToSearch">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Kembali ke pencarian
            </button>
            <p v-if="creating" role="status" class="mb-3 flex items-center gap-2 rounded-xl border border-line bg-elevated/40 px-3 py-2 text-xs text-muted">
                <i class="ph-light ph-circle-notch animate-spin" aria-hidden="true"></i> Menyimpan kegiatan…
            </p>
            <KaderisasiEventForm
                :units="units"
                submit-label="Tambahkan"
                :submit-error="createError"
                :show-registration="false"
                @submit="createEvent"
            >
                <template #after-fields>
                    <CertificateUploadField v-model="certificate" :error="certificateError" />
                </template>
            </KaderisasiEventForm>
        </div>
    </BaseModal>
</template>
