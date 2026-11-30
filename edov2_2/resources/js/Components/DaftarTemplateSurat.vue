<script setup>
import { computed, nextTick, ref } from 'vue';
import ConfirmModal from './ConfirmModal.vue';
import EmptyState from './EmptyState.vue';
import NavigationSplashLink from './NavigationSplashLink.vue';
import { showToast } from '@/composables/useToast';
import { adminTemplateSuratDemo } from '@/stores/sessionDemo';
import { templateSurat } from '@/stores/templateSurat';
import { EDITOR_TEMPLATE_SURAT_PATH, TULIS_DARI_TEMPLATE_PATH, TULIS_TEMPLATE_PUBLIK_PATH, tautanTemplateSurat } from '@/utils/persuratan';

const props = defineProps({ publik: { type: Boolean, default: false } });
const bolehKelola = computed(() => !props.publik && adminTemplateSuratDemo.value);
const jalurTulis = computed(() => props.publik ? TULIS_TEMPLATE_PUBLIK_PATH : TULIS_DARI_TEMPLATE_PATH);
const cari = ref('');
const targetHapus = ref(null);
const judulDaftar = ref(null);
const daftar = computed(() => templateSurat.daftar());
const hasil = computed(() => {
    const q = cari.value.trim().toLowerCase();
    return daftar.value.filter((row) => row.dokumen.title.toLowerCase().includes(q)).map((row) => ({
        ...row, punyaDraf: !!templateSurat.drafById(row.id),
    }));
});
const formatWaktu = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

function hapusTemplate() {
    const target = targetHapus.value;
    targetHapus.value = null;
    if (!target || !bolehKelola.value) return;
    if (templateSurat.hapus(target.id)) showToast('Template dihapus dari katalog publik sesi ini.');
    else showToast('Template tidak dapat dihapus.', 'error');
    nextTick(() => judulDaftar.value?.focus());
}
</script>

<template>
    <section class="card mt-6" aria-labelledby="daftar-template-surat">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line p-4 sm:p-5">
            <div class="min-w-0 self-center">
                <h2 id="daftar-template-surat" ref="judulDaftar" tabindex="-1" class="text-sm font-bold">Daftar Template</h2>
                <p class="mt-1 text-xs text-muted">{{ hasil.length }} dari {{ daftar.length }} template</p>
            </div>
            <div class="w-full sm:max-w-xs">
                <label for="cari-template-surat" class="label">Cari template</label>
                <input id="cari-template-surat" v-model="cari" type="search" class="input" placeholder="Cari nama template…" />
            </div>
        </div>

        <EmptyState v-if="!daftar.length" icon="ph-files" title="Belum ada template"
            :description="bolehKelola ? 'Klik Buat Template untuk menambah format surat ke katalog.' : 'Template yang disediakan admin akan muncul di sini.'" />
        <EmptyState v-else-if="!hasil.length" icon="ph-magnifying-glass" title="Template tidak ditemukan" description="Coba kata kunci lain atau hapus pencarian." />
        <ul v-else class="divide-y divide-line">
            <li v-for="row in hasil" :key="row.id" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand" aria-hidden="true"><i class="ph-light ph-file-text text-xl"></i></span>
                    <div class="min-w-0">
                        <p class="break-words text-sm font-semibold text-ink">{{ row.dokumen.title }}</p>
                        <p class="mt-1 text-xs text-muted">
                            {{ row.dokumen.settings.size }} · {{ row.dokumen.pages.length }} halaman · {{ row.updatedAt ? `Diubah ${formatWaktu.format(row.updatedAt)}` : 'Contoh bawaan' }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <NavigationSplashLink v-if="bolehKelola" :href="tautanTemplateSurat(EDITOR_TEMPLATE_SURAT_PATH, row.id)" class="btn-secondary btn-sm min-h-10" :aria-label="`Ubah ${row.dokumen.title}`">
                        <i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Ubah
                    </NavigationSplashLink>
                    <NavigationSplashLink :href="tautanTemplateSurat(jalurTulis, row.id)" class="btn-primary btn-sm min-h-10"
                        :aria-label="`${row.punyaDraf ? 'Lanjutkan draf dari' : 'Pakai template'} ${row.dokumen.title}`">
                        <i class="ph-light ph-note-pencil" aria-hidden="true"></i> {{ row.punyaDraf ? 'Lanjutkan Draf' : 'Pakai Template' }}
                    </NavigationSplashLink>
                    <button v-if="bolehKelola" type="button" class="icon-btn-sm size-10 text-danger hover:bg-danger-soft hover:text-danger" :aria-label="`Hapus ${row.dokumen.title}`" title="Hapus template" @click="targetHapus = row">
                        <i class="ph-light ph-trash text-base" aria-hidden="true"></i>
                    </button>
                </div>
            </li>
        </ul>
    </section>

    <ConfirmModal v-if="bolehKelola" :open="!!targetHapus" title="Hapus template surat?" confirm-label="Hapus Template"
        :message="`Template ${targetHapus?.dokumen.title ?? ''} akan dihapus dari katalog sesi ini, termasuk draf sesi dari template tersebut. Draf editor biasa tidak berubah.`"
        @close="targetHapus = null" @confirm="hapusTemplate" />
</template>
