<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import EditorLayout from '@/Layouts/EditorLayout.vue';
import SuratEditorV2 from '@/Components/SuratEditorV2.vue';
import NavigationSplashLink from '@/Components/NavigationSplashLink.vue';
import { showToast } from '@/composables/useToast';
import { ambilSplashEditor, splashSiap } from '@/utils/navigationSplash';
import { ARSIP_SURAT, DRAF_SURAT_KELUAR_KEY, EDITOR_SURAT_BARU_PATH, EDITOR_SURAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: EditorLayout });

const dariSuratKeluar = new URLSearchParams(usePage().url.split('?')[1]).get('arsip') === 'keluar';
const STORAGE_KEY = dariSuratKeluar ? DRAF_SURAT_KELUAR_KEY : 'edo-v2-surat-draft-v3';
const editorRef = ref(null);
const editorVersion = ref(0);
const initialDocument = ref(null);
const savedAt = ref('');
const ready = ref(false);
const splash = ambilSplashEditor(EDITOR_SURAT_BARU_PATH);

const savedLabel = computed(() => {
    if (!savedAt.value) return 'Belum disimpan';
    return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(new Date(savedAt.value));
});

function saveDraft(payload = editorRef.value?.getPayload?.()) {
    if (!payload) return;
    const record = { ...payload, savedAt: new Date().toISOString() };
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(record));
        savedAt.value = record.savedAt;
        showToast('Draf editor baru disimpan di perangkat ini.');
    } catch {
        showToast('Draf tidak dapat disimpan. Penyimpanan browser mungkin penuh.', 'error');
    }
}

function onEditorSave(payload) {
    saveDraft(payload);
}

function resetDraft() {
    try {
        localStorage.removeItem(STORAGE_KEY);
    } catch {
        showToast('Draf tidak dapat dihapus dari penyimpanan browser.', 'error');
        return;
    }
    initialDocument.value = null;
    savedAt.value = '';
    editorVersion.value += 1;
    showToast('Surat dikosongkan dan pengaturan dikembalikan ke bawaan.');
}

onMounted(() => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw) {
            const record = JSON.parse(raw);
            if (record && Array.isArray(record.pages)) initialDocument.value = record;
            if (typeof record?.savedAt === 'string') savedAt.value = record.savedAt;
        }
    } catch {
        showToast('Draf editor baru tidak dapat dibaca.', 'error');
    } finally {
        ready.value = true;
    }
});
</script>

<template>
    <Head title="Tulis Surat · Editor Baru · EDO v2" />

    <div class="h-dvh min-h-dvh overflow-hidden bg-canvas p-2 sm:p-3">
        <SuratEditorV2
            v-if="ready"
            :key="editorVersion"
            ref="editorRef"
            :initial-document="initialDocument"
            @save="onEditorSave"
            @reset="resetDraft"
            @ready="splashSiap(splash)"
        >
            <template #header-actions>
                <Link :href="dariSuratKeluar ? ARSIP_SURAT.keluar.href : '/dashboard/persuratan'" class="btn-secondary btn-sm min-h-10">
                    <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                    Kembali
                </Link>
                <NavigationSplashLink :href="EDITOR_SURAT_PATH" class="btn-secondary btn-sm min-h-10" title="Buka editor sebelumnya">
                    Editor lama
                </NavigationSplashLink>
                <button type="button" class="btn-primary btn-sm min-h-10" @click="saveDraft()">
                    <i class="ph-light ph-floppy-disk text-base" aria-hidden="true"></i>
                    Simpan draf
                </button>
            </template>

            <template #status-footer>
                <span>Draf lokal</span>
                <span aria-hidden="true">·</span>
                <span>Terakhir disimpan: <strong class="font-semibold text-ink">{{ savedLabel }}</strong></span>
                <span aria-hidden="true">·</span>
                <span>Ctrl/⌘+S untuk menyimpan</span>
            </template>
        </SuratEditorV2>
    </div>
</template>
