<script setup>
import { computed, nextTick, reactive, ref, useId, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import { showToast } from '@/composables/useToast';
import { persuratan } from '@/stores/dashboard';
import { formatDate, todayISO } from '@/utils/format';
import { judulKegiatan } from '@/utils/kaderisasi';

const props = defineProps({
    program: { type: Object, default: null },
    target: { type: Object, default: null },
    banom: { type: String, required: true },
});
const emit = defineEmits(['close', 'saved']);
const prefix = useId();
const field = (key) => `${prefix}-${key}`;
const form = reactive({});
const errors = ref({});
const errorSummary = ref(null);
const otomatis = computed(() => !props.target?.penomoran && form.modeNomor === 'otomatis');
const pratinjau = computed(() => otomatis.value && props.program && props.target
    ? persuratan.penomoranSertifikat.rencana({ banom: props.banom, programId: props.program.id, tanggalTerbit: form.tanggalTerbit })
    : null);

watch(() => props.target, (target) => {
    if (!target) return;
    Object.assign(form, {
        nomor: target.penomoran?.nomor ?? '',
        modeNomor: target.penomoran ? 'manual' : 'otomatis',
        tanggalTerbit: target.penomoran?.tanggalTerbit ?? todayISO(),
    });
    errors.value = {};
}, { immediate: true });

async function submit() {
    if (!props.target || !props.program) return;
    const result = persuratan.simpanNomorSertifikat({
        ...form, banom: props.banom, programId: props.program.id, pesertaId: props.target.entry.id,
    });
    errors.value = result.errors ?? {};
    if (!result.sertifikat) {
        await nextTick();
        (document.getElementById(field(Object.keys(errors.value)[0])) ?? errorSummary.value)?.focus();
        return;
    }
    showToast(props.target.penomoran ? 'Nomor sertifikat peserta diperbarui.' : 'Nomor sertifikat peserta berhasil dicatat.');
    emit('saved', result.sertifikat);
}
</script>

<template>
    <BaseModal :open="!!target" :title="`${target?.penomoran ? 'Ubah' : 'Catat'} Nomor Sertifikat ${banom}`"
        subtitle="Simulasi penomoran. Pencatatan ini tidak menerbitkan dokumen sertifikat." @close="$emit('close')">
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit" @input="errors = {}">
            <p v-if="Object.keys(errors).length" ref="errorSummary" role="alert" tabindex="-1" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">
                {{ errors.form ?? 'Periksa isian yang ditandai. Nomor belum tersimpan.' }}
            </p>
            <div class="rounded-xl border border-line bg-elevated/40 p-3">
                <p class="text-[11px] text-muted">Peserta</p>
                <p class="mt-0.5 break-words text-sm font-semibold">{{ target?.anggota?.nama ?? 'Akun tidak ditemukan' }}</p>
                <p v-if="program" class="mt-1 break-words text-xs text-muted">{{ judulKegiatan(program) }} · {{ formatDate(program.tanggal) }}</p>
            </div>
            <div v-if="!target?.penomoran">
                <label :for="field('modeNomor')" class="label">Cara pencatatan nomor</label>
                <select :id="field('modeNomor')" v-model="form.modeNomor" class="select">
                    <option value="otomatis">Nomor otomatis sesuai pengaturan</option>
                    <option value="manual">Masukkan nomor yang sudah ada</option>
                </select>
            </div>
            <div>
                <label :for="field('tanggalTerbit')" class="label">Tanggal terbit <span class="text-danger">*</span></label>
                <input :id="field('tanggalTerbit')" v-model="form.tanggalTerbit" type="date" class="input" required data-autofocus
                    :aria-invalid="!!errors.tanggalTerbit" :aria-describedby="errors.tanggalTerbit ? field('tanggal-error') : undefined" />
                <p v-if="errors.tanggalTerbit" :id="field('tanggal-error')" class="mt-1 text-xs text-danger">{{ errors.tanggalTerbit }}</p>
            </div>
            <div v-if="otomatis" :id="field('nomor')" tabindex="-1" class="rounded-xl border border-line bg-elevated/40 p-3" aria-live="polite">
                <p class="text-xs font-semibold">Pratinjau nomor sertifikat</p>
                <p v-if="pratinjau?.nomor" class="mt-1 break-all font-mono text-sm font-semibold text-brand">{{ pratinjau.nomor }}</p>
                <p v-else class="mt-1 text-xs text-danger">{{ pratinjau?.error ?? errors.nomor }}</p>
                <p class="mt-1 text-xs text-muted">Nomor baru dialokasikan saat berhasil disimpan.</p>
            </div>
            <div v-else>
                <label :for="field('nomor')" class="label">Nomor sertifikat <span class="text-danger">*</span></label>
                <input :id="field('nomor')" v-model="form.nomor" class="input font-mono" required maxlength="160"
                    :aria-invalid="!!errors.nomor" :aria-describedby="errors.nomor ? field('nomor-error') : undefined" />
                <p v-if="errors.nomor" :id="field('nomor-error')" class="mt-1 text-xs text-danger">{{ errors.nomor }}</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary">Simpan Nomor</button>
            </div>
        </form>
    </BaseModal>
</template>
