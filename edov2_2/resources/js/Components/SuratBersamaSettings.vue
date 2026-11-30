<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { persuratan } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { TEMPLATE_SURAT_BERSAMA, TOKEN_SURAT_BERSAMA, formatNomorSuratBersama, validasiTemplateNomor } from '@/utils/nomorSurat';

const penomoran = persuratan.penomoran;
const katalog = computed(() => penomoran.daftarKode().filter((row) => row.banom === 'BERSAMA'));
const pilihan = ref('');
const jenis = computed(() => katalog.value.find((row) => row.id === pilihan.value) ?? katalog.value[0] ?? null);
const template = ref('');
const input = ref(null);
const error = ref('');
watch(() => jenis.value?.id, (id) => {
    template.value = id ? penomoran.formatBersama(id) : '';
    error.value = '';
}, { immediate: true });
const masalah = computed(() => validasiTemplateNomor(template.value.trim(), null, 'bersama'));
const contoh = computed(() => !jenis.value || masalah.value ? [] : [
    { label: 'Nomor urut sama', urutIppnu: 1 }, { label: 'Nomor urut berbeda', urutIppnu: 2 },
].map(({ label, urutIppnu }) => ({
    label,
    nomor: formatNomorSuratBersama(template.value.trim(), {
        ipnu: { urut: 1, digit: penomoran.aturanBanom('IPNU').digit, urutanKepengurusan: 7 },
        ippnu: { urut: urutIppnu, digit: penomoran.aturanBanom('IPPNU').digit, urutanKepengurusan: 8 },
        kode: jenis.value.kode, tingkat: 'PC', tanggal: '2026-09-01',
    }),
})));

const labelToken = (key) => `{${key}}`;

function sisipkan(key) {
    const marker = labelToken(key);
    const start = input.value?.selectionStart ?? template.value.length;
    const end = input.value?.selectionEnd ?? start;
    const next = `${template.value.slice(0, start)}${marker}${template.value.slice(end)}`;
    if (next.length > 160) return;
    template.value = next;
    error.value = '';
    nextTick(() => {
        input.value?.focus();
        input.value?.setSelectionRange(start + marker.length, start + marker.length);
    });
}

function submit() {
    if (!jenis.value) return;
    const result = penomoran.simpanFormatBersama(jenis.value.id, template.value);
    error.value = result.error ?? '';
    if (result.saved) {
        template.value = penomoran.formatBersama(jenis.value.id);
        showToast(`Format ${jenis.value.kode} disimpan.`);
    }
}
</script>

<template>
    <form v-if="jenis" class="space-y-5 p-4 sm:p-5" novalidate @submit.prevent="submit">
        <div class="grid items-start gap-5 xl:grid-cols-2">
            <div class="min-w-0 space-y-4">
                <div class="sm:max-w-xs">
                    <label for="kode-surat-bersama" class="label">Jenis surat bersama</label>
                    <select id="kode-surat-bersama" :value="jenis.id" class="select" @change="pilihan = $event.target.value">
                        <option v-for="row in katalog" :key="row.id" :value="row.id">{{ row.kode }} — {{ row.nama }}{{ row.aktif ? '' : ' (nonaktif)' }}</option>
                    </select>
                </div>
                <div>
                    <label for="format-surat-bersama" class="label">Format nomor</label>
                    <textarea id="format-surat-bersama" ref="input" v-model="template" rows="2" maxlength="160" class="input h-auto py-2 font-mono"
                        :aria-invalid="!!(error || masalah)" aria-describedby="petunjuk-format-bersama" @input="error = ''"></textarea>
                    <p id="petunjuk-format-bersama" class="mt-1 text-xs" :class="error || masalah ? 'text-danger' : 'text-muted'">{{ error || masalah || 'Pilih komponen untuk menyisipkannya pada posisi kursor.' }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button v-for="(label, key) in TOKEN_SURAT_BERSAMA" :key="key" type="button" class="chip font-mono" :title="label" @click="sisipkan(key)">{{ labelToken(key) }}</button>
                    </div>
                </div>
                <button type="button" class="btn-ghost btn-sm" @click="template = TEMPLATE_SURAT_BERSAMA; error = ''">Kembalikan format awal</button>
            </div>
            <aside class="min-w-0 rounded-2xl border border-line bg-elevated/40 p-4">
                <h3 class="text-sm font-bold">Pratinjau IPNU → IPPNU</h3>
                <p class="mt-1 text-xs text-muted">Contoh: kepengurusan VII dan VIII, September 2026. Seri, reset, dan digit mengikuti aturan tiap penerbit.</p>
                <dl v-if="contoh.length" class="mt-3 space-y-2">
                    <div v-for="row in contoh" :key="row.label" class="rounded-xl border border-line bg-surface p-3">
                        <dt class="text-xs text-muted">{{ row.label }}</dt>
                        <dd class="mt-1 break-all font-mono text-sm font-semibold text-brand">{{ row.nomor }}</dd>
                    </div>
                </dl>
                <p v-else class="mt-3 text-xs text-muted">Perbaiki format untuk melihat contoh.</p>
            </aside>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <p class="text-xs text-muted">Format disimpan untuk {{ jenis.kode }}. Arsip lama tidak berubah.</p>
            <button type="submit" class="btn-primary min-h-10">Simpan Format</button>
        </div>
    </form>
    <p v-else class="p-5 text-sm text-muted">Tambahkan kode di Data Master → Jenis Surat dengan lingkup Bersama.</p>
</template>
