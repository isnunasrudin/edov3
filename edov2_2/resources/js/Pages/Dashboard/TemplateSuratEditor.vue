<script setup>
import { computed, onMounted, ref, shallowRef } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import EditorLayout from '@/Layouts/EditorLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SuratEditorV2 from '@/Components/SuratEditorV2.vue';
import { adminTemplateSuratDemo } from '@/stores/sessionDemo';
import { templateSurat } from '@/stores/templateSurat';
import { usePageQuery } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { ambilSplashEditor, splashSiap } from '@/utils/navigationSplash';
import { BATAS_NAMA_TEMPLATE_SURAT, EDITOR_TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PUBLIK_PATH, TULIS_DARI_TEMPLATE_PATH, TULIS_TEMPLATE_PUBLIK_PATH } from '@/utils/persuratan';

defineOptions({ layout: EditorLayout, inheritAttrs: false });
const props = defineProps({
    salinan: { type: Boolean, default: false },
    publik: { type: Boolean, default: false },
});

const { query, replaceQuery } = usePageQuery();
const templateId = ref(query.value.get('template') || null);
const template = computed(() => templateSurat.byId(templateId.value));
const kembaliHref = props.publik ? TEMPLATE_SURAT_PUBLIK_PATH : TEMPLATE_SURAT_PATH;
const bolehBuka = computed(() => props.salinan || adminTemplateSuratDemo.value);
const tersedia = computed(() => bolehBuka.value && (!!template.value || (!props.salinan && !templateId.value)));
const judulHalaman = props.salinan ? 'Surat dari Template' : 'Editor Template Surat';
const jalurTulis = props.publik ? TULIS_TEMPLATE_PUBLIK_PATH : TULIS_DARI_TEMPLATE_PATH;
const splash = ambilSplashEditor(props.salinan ? jalurTulis : EDITOR_TEMPLATE_SURAT_PATH);
const editor = ref(null);
const editorKey = ref(0);
const initialDocument = shallowRef(null);
const ready = ref(false);
const formatWaktu = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' });
const savedLabel = computed(() => {
    const record = props.salinan ? templateSurat.drafById(templateId.value) : template.value;
    if (!record) return 'Belum disimpan';
    return record.updatedAt ? `Disimpan pukul ${formatWaktu.format(record.updatedAt)}` : 'Contoh bawaan';
});

onMounted(() => {
    if (!tersedia.value) {
        splashSiap(splash);
        return;
    }
    initialDocument.value = templateSurat.bukaDokumen(templateId.value, props.salinan) ?? { title: '' };
    ready.value = true;
});

function simpan(dokumen) {
    if (!tersedia.value) return;
    const hasil = props.salinan ? templateSurat.simpanDrafSalinan(templateId.value, dokumen)
        : templateSurat.simpan(dokumen, templateId.value);
    if (hasil.error) {
        showToast(hasil.error, 'error');
        if (hasil.field === 'title') editor.value?.focusTitle();
        return;
    }
    if (!props.salinan && !templateId.value) {
        templateId.value = hasil.template.id;
        replaceQuery({ template: templateId.value });
    }
    showToast(props.salinan ? 'Draf dari template disimpan untuk sesi ini.' : 'Template disimpan di katalog publik sesi ini.');
}

function reset() {
    if (!tersedia.value) return;
    if (props.salinan) templateSurat.hapusDrafSalinan(templateId.value);
    initialDocument.value = templateSurat.bukaDokumen(templateId.value) ?? { title: '' };
    editorKey.value += 1;
    showToast(props.salinan ? 'Surat dimulai ulang dari template.' : 'Perubahan yang belum disimpan dibuang.', 'info');
}
</script>

<template>
    <Head :title="`${judulHalaman} · EDO v2`" />

    <div v-if="tersedia" class="h-dvh min-h-dvh overflow-hidden bg-canvas p-2 sm:p-3">
        <SuratEditorV2 v-if="ready" ref="editor" :key="editorKey" :initial-document="initialDocument" :workspace="salinan ? 'salinan' : 'template'"
            :title-max-length="salinan ? undefined : BATAS_NAMA_TEMPLATE_SURAT" @save="simpan" @reset="reset" @ready="splashSiap(splash)">
            <template #header-meta>
                <span class="font-semibold text-brand">{{ salinan ? 'Salinan surat' : 'Template publik · Admin Demo' }}</span>
                <span aria-hidden="true"> · </span>
            </template>
            <template #header-actions>
                <Link :href="kembaliHref" class="btn-secondary btn-sm min-h-10">
                    <i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i> Daftar Template
                </Link>
                <button type="button" class="btn-primary btn-sm min-h-10" @click="editor?.saveDraft()">
                    <i class="ph-light ph-floppy-disk text-base" aria-hidden="true"></i> {{ salinan ? 'Simpan Draf' : 'Simpan Template' }}
                </button>
            </template>
            <template #status-footer>
                <span>{{ savedLabel }} · Hanya sesi demo · Ctrl/⌘+S untuk menyimpan</span>
            </template>
        </SuratEditorV2>
    </div>

    <div v-else class="grid min-h-dvh place-items-center p-4">
        <div class="card w-full max-w-lg pb-6 text-center">
            <EmptyState icon="ph-files" :title="bolehBuka ? 'Template tidak tersedia' : 'Khusus Admin Demo'"
                :description="bolehBuka ? 'Pilih template dari katalog. Template yang ditambahkan pada sesi sebelumnya tidak tersimpan setelah halaman dimuat ulang.' : 'Publik dapat memakai salinan template. Pembuatan dan perubahan template hanya tersedia bagi Admin Demo dari daftar template.'" />
            <Link :href="kembaliHref" class="btn-primary">Ke Daftar Template</Link>
        </div>
    </div>
</template>
