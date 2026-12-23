<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { showToast } from '@/composables/useToast';
import { formatDate } from '@/utils/format';

defineOptions({ layout: AppLayout });

const props = defineProps({
    unit: { type: Object, required: true },
    periods: { type: Array, default: () => [] },
    backUrl: { type: String, required: true },
});

const step = ref(1);
const selectedPeriodId = ref('');
const selectedKind = ref('');
const busy = ref(false);
const deleteTarget = ref(null);
const deleteBusy = ref(false);
const steps = ['Pilih Periode', 'Pilih Jalur', 'Konfirmasi'];
const selectedPeriod = computed(() => props.periods.find((period) => period.id === selectedPeriodId.value) ?? null);
const selectedChoice = computed(() => selectedPeriod.value?.choices.find((choice) => choice.kind === selectedKind.value) ?? null);
const canContinueFromStepTwo = computed(() => Boolean(selectedChoice.value));

watch(selectedPeriodId, () => {
    const choices = selectedPeriod.value?.choices ?? [];
    selectedKind.value = choices.length === 1 ? choices[0].kind : '';
});

function deleteDraft() {
    const target = deleteTarget.value;
    if (!target || deleteBusy.value) return;
    deleteBusy.value = true;
    router.delete(target.delete_url, {
        onSuccess: () => showToast('Draf pengajuan dihapus.'),
        onError: (errors) => showToast(errors.application ?? 'Draf pengajuan gagal dihapus.', 'error'),
        onFinish: () => { deleteBusy.value = false; deleteTarget.value = null; },
    });
}

function periodLabel(period) {
    const range = `${formatDate(period.start)} – ${formatDate(period.end)}`;

    return period.term_number ? `${range} · Kepengurusan ke-${period.term_number}` : range;
}

function submit() {
    if (!selectedPeriod.value || !selectedChoice.value || busy.value) return;
    busy.value = true;
    router.post(selectedPeriod.value.action_url, { kind: selectedChoice.value.kind }, {
        onError: (errors) => {
            busy.value = false;
            showToast(Object.values(errors).flat()[0] ?? 'Pengajuan tidak dapat dimulai.', 'error');
        },
        onFinish: () => { busy.value = false; },
    });
}
</script>

<template>
    <Head title="Buat Pengajuan · Pengesahan" />
    <PageHeader eyebrow="Persuratan" title="Buat Pengajuan" icon="ph-path"
        :description="`Wizard pengajuan rekomendasi dan pengesahan untuk ${unit.name}.`">
        <template #actions>
            <Link :href="backUrl" class="btn-secondary min-h-11">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Kembali
            </Link>
        </template>
    </PageHeader>

    <section class="card mt-6 max-w-4xl overflow-hidden" aria-label="Wizard pengajuan">
        <ol class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-elevated/40 px-4 py-3 text-xs sm:px-6" aria-label="Langkah wizard">
            <li v-for="(label, index) in steps" :key="label" class="flex items-center gap-2"
                :class="step === index + 1 ? 'font-bold text-brand' : (step > index + 1 ? 'font-medium text-ink' : 'text-muted')">
                <span class="grid size-6 place-items-center rounded-full border text-[11px]"
                    :class="step === index + 1 ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">{{ index + 1 }}</span>
                <span>{{ label }}</span>
                <span v-if="index < steps.length - 1" class="text-muted" aria-hidden="true">›</span>
            </li>
        </ol>

        <div v-if="!periods.length" class="p-5 text-sm text-muted sm:p-6">
            Belum ada periode yang dapat diajukan untuk {{ unit.name }}.
        </div>

        <div v-else class="p-4 sm:p-6">
            <template v-if="step === 1">
                <h2 class="text-sm font-bold">Pilih Periode</h2>
                <p class="mt-1 text-xs text-muted">Pilih periode kepengurusan {{ unit.name }} yang akan diajukan.</p>
                <fieldset class="mt-4 divide-y divide-line border-y border-line">
                    <legend class="sr-only">Periode kepengurusan</legend>
                    <label v-for="period in periods" :key="period.id" class="flex cursor-pointer items-start gap-3 py-3">
                        <input v-model="selectedPeriodId" class="mt-0.5 size-4" type="radio" name="wizard-period" :value="period.id" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ periodLabel(period) }}</span>
                            <span v-if="period.existing" class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                Pengajuan saat ini: {{ period.existing.kind_label }}
                                <StatusBadge :status="period.existing.status_label" />
                            </span>
                            <span v-else class="mt-1 block text-xs text-muted">Belum ada pengajuan</span>
                        </span>
                        <StatusBadge :status="period.active ? 'Aktif' : 'Berakhir'" />
                    </label>
                </fieldset>
                <div class="mt-5 flex justify-end">
                    <button type="button" class="btn-primary min-h-11" :disabled="!selectedPeriod" @click="step = 2">Lanjut</button>
                </div>
            </template>

            <template v-else-if="step === 2 && selectedPeriod">
                <h2 class="text-sm font-bold">Pilih Jalur Pengajuan</h2>
                <p class="mt-1 text-xs text-muted">{{ periodLabel(selectedPeriod) }}</p>

                <div v-if="selectedPeriod.existing" class="mt-4 rounded-xl bg-elevated p-3 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span>Pengajuan saat ini:</span>
                        <span class="font-semibold">{{ selectedPeriod.existing.kind_label }}</span>
                        <StatusBadge :status="selectedPeriod.existing.status_label" />
                    </div>
                    <p v-if="selectedPeriod.recommendation_number" class="mt-1 font-mono text-xs text-muted">
                        Rekomendasi Pengesahan PAC: {{ selectedPeriod.recommendation_number }}
                    </p>
                </div>

                <fieldset v-if="selectedPeriod.choices.length" class="mt-4 space-y-3">
                    <legend class="sr-only">Jalur pengajuan</legend>
                    <label v-for="choice in selectedPeriod.choices" :key="choice.kind"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition"
                        :class="selectedKind === choice.kind ? 'border-brand bg-brand-soft/40' : 'border-line hover:bg-elevated/60'">
                        <input v-model="selectedKind" class="mt-0.5 size-4" type="radio" name="wizard-choice" :value="choice.kind" />
                        <span>
                            <span class="block text-sm font-semibold">{{ choice.label }}</span>
                            <span class="mt-0.5 block text-xs text-muted">{{ choice.description }}</span>
                        </span>
                    </label>
                </fieldset>

                <div v-else-if="selectedPeriod.existing" class="mt-4 space-y-3">
                    <p class="text-sm text-muted">Pengajuan ini sudah ada. Lanjutkan dari halaman pengajuan yang sama.</p>
                    <div class="flex flex-wrap gap-2">
                        <Link :href="selectedPeriod.existing.detail_url" class="btn-primary min-h-11">
                            {{ ['DRAFT', 'REVISION'].includes(selectedPeriod.existing.status) ? 'Lanjutkan Pengajuan' : 'Lihat Pengajuan' }}
                        </Link>
                        <button v-if="selectedPeriod.existing.can_delete" type="button"
                            class="btn-secondary min-h-11 hover:text-danger" :disabled="deleteBusy"
                            @click="deleteTarget = selectedPeriod.existing">Hapus Draf</button>
                    </div>
                </div>
                <p v-else class="mt-4 text-sm text-muted">Belum ada jalur pengajuan yang tersedia untuk periode ini.</p>

                <div class="mt-5 flex flex-wrap justify-between gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" @click="step = 1">Kembali</button>
                    <button v-if="selectedPeriod.choices.length" type="button" class="btn-primary min-h-11"
                        :disabled="!canContinueFromStepTwo" @click="step = 3">Lanjut</button>
                </div>
            </template>

            <template v-else-if="step === 3 && selectedPeriod">
                <h2 class="text-sm font-bold">Konfirmasi Pengajuan</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="label">Pimpinan</dt><dd>{{ unit.name }}</dd></div>
                    <div><dt class="label">Periode</dt><dd>{{ periodLabel(selectedPeriod) }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="label">Jalur</dt>
                        <dd class="font-semibold">{{ selectedChoice?.label }}</dd>
                        <dd class="mt-1 text-xs text-muted">{{ selectedChoice?.description }}</dd>
                    </div>
                    <div v-if="selectedPeriod.recommendation_number" class="sm:col-span-2">
                        <dt class="label">Rekomendasi PAC</dt>
                        <dd class="font-mono text-xs">{{ selectedPeriod.recommendation_number }}</dd>
                    </div>
                </dl>
                <div class="mt-5 flex flex-wrap justify-between gap-2 border-t border-line pt-4">
                    <button type="button" class="btn-secondary min-h-11" :disabled="busy" @click="step = 2">Kembali</button>
                    <button type="button" class="btn-primary min-h-11" :disabled="busy || !selectedChoice" @click="submit">
                        {{ busy ? 'Membuka…' : 'Lanjut Isi Formulir' }}
                    </button>
                </div>
            </template>
        </div>
    </section>

    <ConfirmModal :open="!!deleteTarget" title="Hapus draf pengajuan?"
        message="Draf pengajuan yang belum pernah dikirim akan dihapus permanen."
        confirm-label="Hapus Draf"
        @close="!deleteBusy && (deleteTarget = null)" @confirm="deleteDraft" />
</template>
