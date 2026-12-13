<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { TOKEN_NOMOR, TOKEN_SERTIFIKAT, TEMPLATE_SERTIFIKAT_DEFAULT, formatNomorSurat, templateNomorDefault, validasiTemplateNomor } from '@/utils/nomorSurat';

const props = defineProps({
    banom: { type: String, required: true },
    dokumen: { type: String, default: 'surat' },
    // Aturan dari server; null berarti komponen memakai store prototipe.
    rule: { type: Object, default: null },
    canManage: { type: Boolean, default: true },
    submitError: { type: String, default: '' },
});
const emit = defineEmits(['submit']);
const serverMode = computed(() => props.rule !== null);
const sertifikat = props.dokumen === 'sertifikat';
const penomoran = sertifikat ? persuratan.penomoranSertifikat : persuratan.penomoran;
const tokenTersedia = sertifikat ? TOKEN_SERTIFIKAT : TOKEN_NOMOR;
const formatAwal = sertifikat ? TEMPLATE_SERTIFIKAT_DEFAULT : templateNomorDefault(props.banom);
const contoh = sertifikat ? [
    { label: 'MAKESTA di A', kegiatan: 'MAKESTA', idKegiatan: 'EVT-1', urut: 1 },
    { label: 'MAKESTA di B', kegiatan: 'MAKESTA', idKegiatan: 'EVT-2', urut: 2 },
    { label: 'MAKESTA di C', kegiatan: 'MAKESTA', idKegiatan: 'EVT-3', urut: 3 },
    { label: 'LAKMUD di C', kegiatan: 'LAKMUD', idKegiatan: 'EVT-4', urut: 1 },
] : ['A', 'B', 'SK'].map((kode) => ({ label: `Kode ${kode}`, kode }));
function formFromRule(rule) {
    return {
        template: rule?.number_format ?? formatAwal,
        reset: rule?.reset_policy === 'TERM' ? 'periode' : 'tahun',
        digit: rule?.minimum_digits ?? 3,
        urutan: rule?.sequence_scope === 'CATEGORY' ? 'kelompok' : (rule?.sequence_scope === 'INDEX_CODE' ? 'kode' : 'gabungan'),
    };
}

const form = reactive(serverMode.value ? formFromRule(props.rule) : { ...penomoran.aturanBanom(props.banom) });
const input = ref(null);
const error = ref('');

watch(() => props.rule, (rule) => {
    if (serverMode.value && rule) Object.assign(form, formFromRule(rule));
});
const masalahFormat = computed(() => validasiTemplateNomor(form.template.trim(), form.reset, props.dokumen));
const token = (key) => `{${key}}`;
const preview = computed(() => masalahFormat.value ? [] : contoh.map((row, i) => ({
    label: row.label,
    nomor: formatNomorSurat({ template: form.template.trim(), digit: form.digit >= 1 && form.digit <= 6 ? form.digit : 3 }, {
        ...row,
        urut: sertifikat ? row.urut : form.urutan === 'gabungan' ? i + 1 : form.urutan === 'kelompok' && i === 1 ? 2 : 1,
        tingkat: 'PC', urutanKepengurusan: 20, banom: props.banom, tanggal: '2026-08-14',
    }),
})));

function sisipkan(key) {
    const marker = token(key);
    const start = input.value?.selectionStart ?? form.template.length;
    const end = input.value?.selectionEnd ?? start;
    const next = `${form.template.slice(0, start)}${marker}${form.template.slice(end)}`;
    if (next.length > 160) return;
    form.template = next;
    nextTick(() => {
        input.value?.focus();
        input.value?.setSelectionRange(start + marker.length, start + marker.length);
    });
}

function submit() {
    if (!props.canManage) return;

    if (serverMode.value) {
        error.value = masalahFormat.value;

        if (masalahFormat.value) return;

        emit('submit', {
            number_format: form.template.trim(),
            reset_policy: form.reset === 'periode' ? 'TERM' : 'YEAR',
            minimum_digits: Number(form.digit),
            ...(sertifikat ? {} : {
                sequence_scope: form.urutan === 'kelompok' ? 'CATEGORY' : (form.urutan === 'kode' ? 'INDEX_CODE' : 'COMBINED'),
            }),
        });

        return;
    }

    const result = penomoran.simpanAturan(props.banom, form);
    error.value = result.error ?? '';
    if (!result.saved) return;
    Object.assign(form, penomoran.aturanBanom(props.banom));
    showToast(`Aturan penomoran ${props.banom} disimpan.`);
}
</script>

<template>
    <form class="space-y-5 p-4 sm:p-5" novalidate @submit.prevent="submit" @input="error = ''">
        <p v-if="submitError || error" role="alert" class="rounded-xl border border-danger/30 bg-danger-soft p-3 text-xs text-danger">{{ submitError || error }}</p>
        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <div class="min-w-0 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold">Struktur nomor {{ banom }}</h3>
                        <p class="mt-1 text-xs text-muted">Atur urutan komponen dan pemisah, misalnya tanda garis miring.</p>
                    </div>
                    <button type="button" class="btn-ghost btn-sm" :disabled="!canManage" @click="form.template = formatAwal; error = ''">Kembalikan format awal</button>
                </div>
                <div>
                    <label for="template-nomor-surat" class="label">Format nomor {{ dokumen }}</label>
                    <textarea id="template-nomor-surat" ref="input" v-model="form.template" rows="2" maxlength="160" required :disabled="!canManage" class="input h-auto py-2 font-mono"
                        :aria-invalid="!!masalahFormat" aria-describedby="petunjuk-template"></textarea>
                    <p id="petunjuk-template" class="mt-1 text-xs" :class="masalahFormat ? 'text-danger' : 'text-muted'">{{ masalahFormat || 'Pilih komponen untuk menyisipkannya di posisi kursor.' }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5" aria-label="Komponen format nomor">
                        <button v-for="(label, key) in tokenTersedia" :key="key" type="button" :disabled="!canManage" class="chip font-mono" :title="label"
                            :aria-label="`Sisipkan ${token(key)}: ${label}`" @click="sisipkan(key)">{{ token(key) }}</button>
                    </div>
                    <p v-if="form.template.includes('{periode}')" class="mt-2 text-xs text-muted"><code>{periode}</code> memakai urutan kepengurusan {{ sertifikat ? `PC ${banom} Trenggalek` : 'penerbit' }} dari Detail Pimpinan → Periode. Contoh: ke-20 ditulis <code>XX</code>.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-if="sertifikat">
                        <p class="label">Seri nomor urut</p>
                        <p class="rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm font-medium">Per jenis pengkaderan</p>
                    </div>
                    <div v-else>
                        <label for="mode-urut-surat" class="label">Nomor urut</label>
                        <select id="mode-urut-surat" v-model="form.urutan" class="select">
                            <option value="gabungan">Gabungan — lintas semua kode</option>
                            <option value="kelompok">Per kelompok — Umum, Khusus, dan Bersama terpisah</option>
                            <option value="kode">Per kode indeks — A, B, SK, dst. terpisah</option>
                        </select>
                    </div>
                    <div>
                        <label for="mode-reset-surat" class="label">Mulai kembali dari 1</label>
                        <select id="mode-reset-surat" v-model="form.reset" class="select" :disabled="!canManage">
                            <option value="tahun">Setiap tahun kalender</option>
                            <option value="periode">Setiap masa khidmat/bakti</option>
                        </select>
                    </div>
                    <div>
                        <label for="digit-nomor-surat" class="label">Digit minimum nomor urut</label>
                        <select id="digit-nomor-surat" v-model="form.digit" class="select font-mono" :disabled="!canManage">
                            <option v-for="digit in 6" :key="digit" :value="digit">{{ String(1).padStart(digit, '0') }} · {{ digit }} digit</option>
                        </select>
                    </div>
                </div>
            </div>
            <aside class="min-w-0 rounded-2xl border border-line bg-elevated/40 p-4" aria-label="Pratinjau penomoran">
                <h3 class="text-sm font-bold">{{ sertifikat ? 'Pratinjau nomor peserta' : 'Pratinjau urutan A, B, lalu SK' }}</h3>
                <p class="mt-1 text-xs text-muted">Contoh untuk satu penerbit, kepengurusan ke-20, tanggal 14 Agustus 2026, tanpa riwayat nomor.</p>
                <dl v-if="preview.length" class="mt-3 space-y-2">
                    <div v-for="row in preview" :key="row.label" class="rounded-xl border border-line bg-surface p-3">
                        <dt class="text-xs font-semibold text-muted">{{ row.label }}</dt>
                        <dd class="mt-1 break-all font-mono text-sm font-semibold text-brand">{{ row.nomor }}</dd>
                    </div>
                </dl>
                <p v-else class="mt-3 text-xs text-muted">Perbaiki format untuk melihat contoh nomor.</p>
                <p v-if="sertifikat" class="mt-3 text-xs leading-relaxed text-muted">Nomor berlanjut antar kegiatan dan penyelenggara yang jenisnya sama. MAKESTA dan LAKMUD punya seri masing-masing, begitu pula IPNU dan IPPNU. Reset mengikuti tanggal terbit.</p>
                <p v-else class="mt-3 text-xs leading-relaxed text-muted">Cakupan reset ditentukan dari tanggal surat. Hitungan memakai nomor otomatis yang sudah tercatat, bukan nomor manual atau arsip contoh. Untuk Surat Bersama, alokasi penerbit ini mengikuti aturan seri dan reset di sini.</p>
            </aside>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <p class="text-xs text-muted">Perubahan berlaku untuk nomor berikutnya. Nomor yang sudah tercatat tidak ditulis ulang.</p>
            <button type="submit" class="btn-primary min-h-10" :disabled="!canManage"><i class="ph-light ph-check" aria-hidden="true"></i> Simpan Aturan</button>
        </div>
    </form>
</template>
