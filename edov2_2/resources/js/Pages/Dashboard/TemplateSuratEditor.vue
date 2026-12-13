<script setup>
import { computed, onMounted, ref, shallowRef } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EditorLayout from '@/Layouts/EditorLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SuratEditorV2 from '@/Components/SuratEditorV2.vue';
import { adminTemplateSuratDemo, akunMasukDemo } from '@/stores/sessionDemo';
import { templateSurat } from '@/stores/templateSurat';
import { usePageQuery } from '@/composables/usePageQuery';
import { showToast } from '@/composables/useToast';
import { ambilSplashEditor, splashSiap } from '@/utils/navigationSplash';
import { BATAS_NAMA_TEMPLATE_SURAT, EDITOR_TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PATH, TEMPLATE_SURAT_PUBLIK_PATH, TULIS_DARI_TEMPLATE_PATH, TULIS_TEMPLATE_PUBLIK_PATH } from '@/utils/persuratan';

defineOptions({ layout: EditorLayout, inheritAttrs: false });
const props = defineProps({
    salinan: { type: Boolean, default: false },
    publik: { type: Boolean, default: false },
    templateData: { type: Object, default: null },
});
const serverMode = computed(() => props.templateData !== null);

const { query, replaceQuery } = usePageQuery();
const templateId = ref(query.value.get('template') || null);
const serverTemplate = computed(() => (props.templateData === null ? null : {
    id: props.templateData.id,
    name: props.templateData.name,
    jenis: props.templateData.scope === 'PRIVATE' ? 'saya' : 'admin',
    klasifikasi: props.templateData.index_code ? `${String(props.templateData.index_code.category).toLowerCase()}:${props.templateData.index_code.code}` : '',
    updatedAt: props.templateData.updated_at ? new Date(props.templateData.updated_at) : null,
}));
const template = computed(() => (serverMode.value ? serverTemplate.value : templateSurat.byId(templateId.value)));
const jenisBaru = query.value.get('jenis') === 'saya' ? 'saya' : 'admin';
const kembaliHref = props.publik ? TEMPLATE_SURAT_PUBLIK_PATH : TEMPLATE_SURAT_PATH;
const bolehBuka = computed(() => (serverMode.value
    ? true
    : props.salinan || (template.value
        ? templateSurat.bolehKelola(template.value)
        : (jenisBaru === 'saya' ? !!akunMasukDemo.value : adminTemplateSuratDemo.value))));
const tersedia = computed(() => (serverMode.value
    ? props.templateData !== null
    : bolehBuka.value && (!!template.value || (!props.salinan && !templateId.value))));
const jenisAktif = computed(() => template.value?.jenis ?? jenisBaru);
const judulHalaman = props.salinan ? 'Surat dari Template' : jenisAktif.value === 'saya' ? 'Template Saya' : 'Template Surat Admin';
const jalurTulis = props.publik ? TULIS_TEMPLATE_PUBLIK_PATH : TULIS_DARI_TEMPLATE_PATH;
const splash = ambilSplashEditor(props.salinan ? jalurTulis : EDITOR_TEMPLATE_SURAT_PATH);
const editor = ref(null);
const editorKey = ref(0);
const pilihanKlasifikasi = computed(() => (serverMode.value
    ? [{ value: serverTemplate.value?.klasifikasi ?? '', label: serverTemplate.value?.klasifikasi || 'Tanpa kode indeks' }]
    : templateSurat.klasifikasiTersedia()));
const klasifikasi = ref('');
const inputKlasifikasi = ref(null);
const initialDocument = shallowRef(null);
const ready = ref(false);
const formatWaktu = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' });
const savedLabel = computed(() => {
    if (serverMode.value) {
        return serverTemplate.value?.updatedAt ? `Disimpan pukul ${formatWaktu.format(serverTemplate.value.updatedAt)}` : 'Belum disimpan';
    }
    const record = props.salinan ? templateSurat.drafById(templateId.value) : template.value;
    if (!record) return 'Belum disimpan';
    return record.updatedAt ? `Disimpan pukul ${formatWaktu.format(record.updatedAt)}` : 'Contoh bawaan';
});

onMounted(() => {
    if (!tersedia.value) {
        splashSiap(splash);
        return;
    }
    initialDocument.value = serverMode.value
        ? (props.templateData?.document ?? { title: '' })
        : (templateSurat.bukaDokumen(templateId.value, props.salinan) ?? { title: '' });
    klasifikasi.value = template.value?.klasifikasi ?? '';
    ready.value = true;
});

function simpan(dokumen) {
    if (!tersedia.value) return;

    if (serverMode.value) {
        if (props.salinan) {
            showToast('Salinan siap diedit, dicetak, atau diunduh. Salinan tidak disimpan ke katalog.', 'info');

            return;
        }

        router.patch(`/dashboard/persuratan/template-surat/${props.templateData.id}/dokumen`, { document: dokumen }, {
            preserveScroll: true,
            onSuccess: () => showToast('Template disimpan.'),
            onError: () => showToast('Template gagal disimpan.', 'error'),
        });

        return;
    }

    const hasil = props.salinan ? templateSurat.simpanDrafSalinan(templateId.value, dokumen)
        : templateSurat.simpan({ ...dokumen, klasifikasi: klasifikasi.value }, templateId.value, jenisAktif.value);
    if (hasil.error) {
        showToast(hasil.error, 'error');
        if (hasil.field === 'klasifikasi') inputKlasifikasi.value?.focus();
        if (hasil.field === 'title') editor.value?.focusTitle();
        return;
    }
    if (!props.salinan && !templateId.value) {
        templateId.value = hasil.template.id;
        replaceQuery({ template: templateId.value });
    }
    showToast(props.salinan ? 'Draf dari template disimpan untuk sesi ini.' : jenisAktif.value === 'saya' ? 'Template disimpan di Template Saya.' : 'Template disimpan di katalog Admin sesi ini.');
}

function reset() {
    if (!tersedia.value) return;
    if (serverMode.value) {
        initialDocument.value = props.templateData?.document ?? { title: '' };
        klasifikasi.value = template.value?.klasifikasi ?? '';
        editorKey.value += 1;
        showToast('Perubahan yang belum disimpan dibuang.', 'info');

        return;
    }
    if (props.salinan) templateSurat.hapusDrafSalinan(templateId.value);
    initialDocument.value = templateSurat.bukaDokumen(templateId.value) ?? { title: '' };
    klasifikasi.value = template.value?.klasifikasi ?? '';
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
                <span class="font-semibold text-brand">{{ salinan ? 'Salinan surat' : jenisAktif === 'saya' ? 'Template pribadi' : 'Template disediakan admin' }}</span>
                <span aria-hidden="true"> · </span>
            </template>
            <template #header-actions>
                <label v-if="!salinan" class="flex min-w-0 items-center gap-2 text-xs font-semibold text-muted">
                    <span>Klasifikasi surat</span>
                    <select ref="inputKlasifikasi" v-model="klasifikasi" class="select max-w-52" required title="Klasifikasi menentukan kode indeks saat template dipakai untuk Surat Keluar.">
                        <option value="" disabled>Pilih klasifikasi</option>
                        <option v-for="opsi in pilihanKlasifikasi" :key="opsi.value" :value="opsi.value">{{ opsi.label }}</option>
                    </select>
                </label>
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
                <EmptyState icon="ph-files" :title="bolehBuka ? 'Template tidak tersedia' : 'Template tidak dapat dikelola'"
                :description="bolehBuka ? 'Pilih template yang tersedia. Perubahan sesi demo tidak tersimpan setelah halaman dimuat ulang.' : 'Template Admin hanya dapat dikelola Admin Demo, sedangkan Template Saya hanya dapat dikelola oleh akun pembuatnya.'" />
            <Link :href="kembaliHref" class="btn-primary">Ke Daftar Template</Link>
        </div>
    </div>
</template>
