<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import EditorLayout from '@/Layouts/EditorLayout.vue';
import SuratEditor from '@/Components/SuratEditor.vue';
import { showToast } from '@/composables/useToast';
import { ambilSplashEditor, splashSiap } from '@/utils/navigationSplash';
import { EDITOR_SURAT_PATH } from '@/utils/persuratan';

defineOptions({ layout: EditorLayout });

const STORAGE_KEY = 'edo-v2-surat-draft';
const html = ref('');
const title = ref('Surat Baru');
const paper = ref(null);
const savedAt = ref('');
const editorRef = ref(null);
const loaded = ref(false);
const splash = ambilSplashEditor(EDITOR_SURAT_PATH);

const savedLabel = computed(() => {
    if (!savedAt.value) return 'Belum disimpan';

    return new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(savedAt.value));
});

function saveDraft() {
    const payload = editorRef.value?.getPayload?.() ?? {
        html: html.value,
        title: title.value,
        paper: paper.value,
    };

    const data = {
        ...payload,
        savedAt: new Date().toISOString(),
    };

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
        savedAt.value = data.savedAt;
        showToast('Draf surat disimpan di perangkat ini.');
    } catch {
        showToast('Draf gagal disimpan di perangkat ini.', 'error');
    }
}

function onSaved(payload) {
    if (payload?.html !== undefined) html.value = payload.html;
    saveDraft();
}

onMounted(() => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw) {
            const data = JSON.parse(raw);
            if (typeof data.html === 'string') html.value = data.html;
            if (typeof data.title === 'string') title.value = data.title;
            if (data.paper) paper.value = data.paper;
            if (data.savedAt) savedAt.value = data.savedAt;
        }
    } catch {
        localStorage.removeItem(STORAGE_KEY);
    } finally {
        loaded.value = true;
    }
});
</script>

<template>
    <Head title="Tulis Surat · EDO v2" />

    <div class="flex min-h-dvh flex-col bg-canvas xl:h-dvh xl:min-h-0 xl:overflow-hidden">
        <div v-if="loaded" class="p-2 sm:p-3 xl:min-h-0 xl:flex-1">
            <SuratEditor
                ref="editorRef"
                class="xl:h-full"
                v-model="html"
                v-model:title="title"
                :paper="paper"
                placeholder="Mulai menulis surat…"
                @update:paper="paper = $event"
                @save="onSaved"
                @ready="splashSiap(splash)"
            >
                <template #header-actions>
                    <Link href="/dashboard/persuratan" class="btn-secondary btn-sm">
                        <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i>
                        Kembali
                    </Link>
                    <button type="button" class="btn-primary btn-sm" @click="saveDraft">
                        <span>Simpan Draf</span>
                        <i class="ph-light ph-check text-sm" aria-hidden="true"></i>
                    </button>
                </template>

                <template #sidebar-footer>
                    <p class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-line pt-3 text-[10px] text-muted">
                        <i class="ph-light ph-hard-drives text-sm" aria-hidden="true"></i>
                        <span>Draf lokal.</span>
                        <span aria-hidden="true">·</span>
                        <span>Terakhir: <span class="font-semibold text-ink">{{ savedLabel }}</span></span>
                        <span aria-hidden="true">·</span>
                        <span>Ctrl/⌘+S simpan · Ctrl/⌘+scroll zoom · Alt+klik pilih gambar di belakang.</span>
                    </p>
                </template>
            </SuratEditor>
        </div>
    </div>
</template>
