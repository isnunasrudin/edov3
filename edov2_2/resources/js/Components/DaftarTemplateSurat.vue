<script setup>
import { computed, nextTick, ref, useId } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import NavigationSplashLink from './NavigationSplashLink.vue';
import { showToast } from '@/composables/useToast';
import { akunMasukDemo } from '@/stores/sessionDemo';
import { templateSurat } from '@/stores/templateSurat';
import { ARSIP_SURAT, EDITOR_TEMPLATE_SURAT_PATH, TULIS_DARI_TEMPLATE_PATH, TULIS_TEMPLATE_PUBLIK_PATH, tautanTemplateSurat } from '@/utils/persuratan';

const props = defineProps({
    publik: { type: Boolean, default: false },
    jenis: { type: String, default: 'admin' },
    embedded: { type: Boolean, default: false },
    templates: { type: Array, default: null },
});
const serverMode = computed(() => Array.isArray(props.templates));
const serverRows = computed(() => (props.templates ?? [])
    .filter((template) => (props.jenis === 'saya' ? template.scope === 'PRIVATE' : template.scope === 'ADMIN'))
    .map((template) => ({
        id: template.id,
        dokumen: {
            title: template.name,
            settings: { size: template.document?.settings?.size ?? 'A4' },
            pages: template.document?.pages ?? [],
        },
        klasifikasi: template.index_code ? `${String(template.index_code.category).toLowerCase()}:${template.index_code.code}` : '',
        updatedAt: template.updated_at ? new Date(template.updated_at) : null,
        bolehKelola: Boolean(template.can_manage),
        punyaDraf: false,
    })));
const bolehKelola = (row) => !props.publik && (serverMode.value ? row.bolehKelola : templateSurat.bolehKelola(row));
const jalurTulis = computed(() => props.publik ? TULIS_TEMPLATE_PUBLIK_PATH : TULIS_DARI_TEMPLATE_PATH);
const cari = ref('');
const idDaftar = useId();
const jalurSuratKeluar = ARSIP_SURAT.keluar.href;
const targetHapus = ref(null);
const judulDaftar = ref(null);
const daftar = computed(() => serverMode.value ? serverRows.value : templateSurat.daftar(props.jenis));
const hasil = computed(() => {
    const q = cari.value.trim().toLowerCase();
    return daftar.value.filter((row) => row.dokumen.title.toLowerCase().includes(q)).map((row) => ({
        ...row, punyaDraf: serverMode.value ? row.punyaDraf : !!templateSurat.drafById(row.id),
    }));
});
const formatWaktu = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

function hapusTemplate() {
    const target = targetHapus.value;
    targetHapus.value = null;
    if (!target || !bolehKelola(target)) return;

    if (serverMode.value) {
        router.delete(`/dashboard/persuratan/template-surat/${target.id}`, {
            preserveScroll: true,
            onSuccess: () => showToast('Template diarsipkan.'),
            onError: () => showToast('Template tidak dapat dihapus.', 'error'),
        });

        return;
    }

    if (templateSurat.hapus(target.id)) showToast('Template dihapus dari katalog publik sesi ini.');
    else showToast('Template tidak dapat dihapus.', 'error');
    nextTick(() => judulDaftar.value?.focus());
}
</script>

<template>
    <section :class="props.embedded ? '' : 'card mt-6'" :aria-labelledby="`${idDaftar}-judul`">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line p-4 sm:p-5">
            <div class="min-w-0 self-center">
                <h2 :id="`${idDaftar}-judul`" ref="judulDaftar" tabindex="-1" class="text-sm font-bold">Daftar Template</h2>
                <p class="mt-1 text-xs text-muted">{{ hasil.length }} dari {{ daftar.length }} template</p>
            </div>
            <div class="w-full sm:max-w-xs">
                <label :for="`${idDaftar}-cari`" class="label">Cari template</label>
                <input :id="`${idDaftar}-cari`" v-model="cari" type="search" class="input" placeholder="Cari nama template…" />
            </div>
        </div>

        <EmptyState v-if="!daftar.length" icon="ph-files" title="Belum ada template"
            :description="jenis === 'saya' ? (serverMode || akunMasukDemo ? 'Buat template sendiri untuk dipakai kembali dari akun ini.' : 'Masuk ke akun demo untuk membuat dan menyimpan template pribadi.') : 'Template yang disediakan admin akan muncul di sini.'" />
        <EmptyState v-else-if="!hasil.length" icon="ph-magnifying-glass" title="Template tidak ditemukan" description="Coba kata kunci lain atau hapus pencarian." />
        <ul v-else class="divide-y divide-line">
            <li v-for="row in hasil" :key="row.id" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand" aria-hidden="true"><i class="ph-light ph-file-text text-xl"></i></span>
                    <div class="min-w-0">
                        <p class="break-words text-sm font-semibold text-ink">{{ row.dokumen.title }}</p>
                        <p class="mt-1 text-xs text-muted">
                            <span v-if="row.klasifikasi">Kode {{ row.klasifikasi.split(':')[1] }} · </span>{{ row.dokumen.settings.size }} · {{ row.dokumen.pages.length }} halaman · {{ row.updatedAt ? `Diubah ${formatWaktu.format(row.updatedAt)}` : 'Contoh bawaan' }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <NavigationSplashLink v-if="bolehKelola(row)" :href="tautanTemplateSurat(EDITOR_TEMPLATE_SURAT_PATH, row.id)" class="btn-secondary btn-sm min-h-10" :aria-label="`Ubah ${row.dokumen.title}`">
                        <i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Ubah
                    </NavigationSplashLink>
                    <Link v-if="!publik" :href="tautanTemplateSurat(jalurSuratKeluar, row.id)" class="btn-primary btn-sm min-h-10" :aria-label="`Pakai template ${row.dokumen.title}`">
                        <i class="ph-light ph-note-pencil" aria-hidden="true"></i> Pakai Template
                    </Link>
                    <NavigationSplashLink v-if="publik || row.punyaDraf" :href="tautanTemplateSurat(jalurTulis, row.id)" class="btn-sm min-h-10" :class="publik ? 'btn-primary' : 'btn-secondary'"
                        :aria-label="`${row.punyaDraf ? 'Lanjutkan draf dari' : 'Pakai template'} ${row.dokumen.title}`">
                        <i class="ph-light ph-note-pencil" aria-hidden="true"></i> {{ row.punyaDraf ? 'Lanjutkan Draf' : 'Pakai Template' }}
                    </NavigationSplashLink>
                    <button v-if="bolehKelola(row)" type="button" class="icon-btn-sm size-10 text-danger hover:bg-danger-soft hover:text-danger" :aria-label="`Hapus ${row.dokumen.title}`" title="Hapus template" @click="targetHapus = row">
                        <i class="ph-light ph-trash text-base" aria-hidden="true"></i>
                    </button>
                </div>
            </li>
        </ul>
    </section>

    <ConfirmModal v-if="!publik" :open="!!targetHapus" title="Hapus template surat?" confirm-label="Hapus Template"
        :message="`Template ${targetHapus?.dokumen.title ?? ''} akan dihapus dari daftar dan draf dari template tersebut ikut dihapus.`"
        @close="targetHapus = null" @confirm="hapusTemplate" />
</template>
