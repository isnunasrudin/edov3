<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import NavigationSplashLink from '@/Components/NavigationSplashLink.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import SuratFormModal from '@/Components/SuratFormModal.vue';
import DrafSuratFormModal from '@/Components/DrafSuratFormModal.vue';
import { templateSurat } from '@/stores/templateSurat';
import BaseModal from '@/Components/BaseModal.vue';
import { kunjungiDenganSplash } from '@/utils/navigationSplash';
import DetailModal from '@/Components/DetailModal.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { persuratan, pimpinanById } from '@/stores/dashboard';
import { downloadCSV, downloadFile } from '@/utils/export';
import { showToast } from '@/composables/useToast';
import { formatDate, formatLongDate, readQuery } from '@/utils/format';
import { ARSIP_SURAT, EDITOR_SURAT_BARU_PATH, DRAF_SURAT_KELUAR_KEY, TULIS_SURAT_KELUAR_PATH, STATUS_SURAT, kodeArsipSurat, labelKodeSurat } from '@/utils/persuratan';

defineOptions({ layout: AppLayout, inheritAttrs: false });
const props = defineProps({
    jenis: { type: String, required: true },
    entries: { type: Object, default: null },
    filters: { type: Object, default: () => ({ q: '', status: '', kode: '', scope: '' }) },
    units: { type: Array, default: () => [] },
    archiveUnits: { type: Array, default: () => [] },
    archiveStatuses: { type: Array, default: () => [] },
    indexCodes: { type: Array, default: () => [] },
    templates: { type: Array, default: () => [] },
});
const serverMode = computed(() => props.entries !== null && typeof props.entries === 'object' && !Array.isArray(props.entries));
const jenisArsip = computed(() => ARSIP_SURAT[props.jenis]);
const judulDaftar = computed(() => props.jenis === 'keluar' ? 'Daftar surat keluar' : 'Arsip surat masuk');
const pilihanStatus = computed(() => serverMode.value
    ? [...(props.jenis === 'keluar' ? [{ value: 'DRAFT', label: 'Draf' }] : []), ...props.archiveStatuses]
    : STATUS_SURAT.map((item) => ({ value: item, label: item })));
const page = usePage();
const query = ref(props.filters.q || readQuery(page.url));
const status = ref(props.filters.status ?? '');
const kode = ref(props.filters.kode ?? '');
const archiveScope = ref(props.filters.scope ?? '');
const documentKind = ref(props.filters.document ?? '');
const actionable = ref(Boolean(props.filters.actionable));
const documentLabels = { ordinary: 'Surat Biasa', application: 'Permohonan', recommendation: 'Surat Rekomendasi', ratification: 'Surat Pengesahan' };
const workflowLabels = { SUBMITTED: 'Diajukan', REVISION: 'Perlu Perbaikan', PROCESSING: 'Sedang Diproses', REJECTED: 'Ditolak', ISSUED: 'Terbit' };
let filterTimer = null;

function visitFilter(pageNumber = 1) {
    router.get(jenisArsip.value.href, {
        q: query.value || undefined,
        status: status.value || undefined,
        kode: kode.value || undefined,
        scope: archiveScope.value || undefined,
        document: documentKind.value || undefined,
        actionable: actionable.value ? '1' : undefined,
        page: pageNumber > 1 ? pageNumber : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watch(query, () => {
    if (!serverMode.value) return;
    clearTimeout(filterTimer);
    if (query.value !== props.filters.q) filterTimer = setTimeout(() => visitFilter(1), 300);
});

watch([status, kode, archiveScope, documentKind, actionable], () => {
    if (!serverMode.value) return;
    if (status.value !== props.filters.status || kode.value !== props.filters.kode || archiveScope.value !== props.filters.scope
        || documentKind.value !== (props.filters.document ?? '') || actionable.value !== Boolean(props.filters.actionable)) {
        clearTimeout(filterTimer);
        visitFilter(1);
    }
});

watch(() => props.filters, (filters) => {
    if (!serverMode.value) return;
    query.value = filters.q ?? '';
    status.value = filters.status ?? '';
    kode.value = filters.kode ?? '';
    archiveScope.value = filters.scope ?? '';
    documentKind.value = filters.document ?? '';
    actionable.value = Boolean(filters.actionable);
});
const currentPage = ref(1);
const pageSize = 8;
const editorOpen = ref(false);
const pilihanSuratOpen = ref(false);
const jelajahTemplate = ref(false);
const cariTemplate = ref('');
const tombolBuatBaru = ref(null);
const inputCariTemplate = ref(null);

watch(jelajahTemplate, (terbuka) => {
    if (!pilihanSuratOpen.value) return;
    (terbuka ? inputCariTemplate.value : tombolBuatBaru.value)?.focus();
}, { flush: 'post' });
const templateTerpilih = ref(null);
const hasilTemplate = computed(() => {
    const kata = cariTemplate.value.trim().toLocaleLowerCase('id');
    return [...templateSurat.daftar('saya'), ...templateSurat.daftar('admin')]
        .filter((row) => row.dokumen.title.toLocaleLowerCase('id').includes(kata));
});

function bukaPilihanSurat() {
    jelajahTemplate.value = false;
    cariTemplate.value = '';
    pilihanSuratOpen.value = true;
}

function pilihSumberSurat(template = null) {
    templateTerpilih.value = template;
    bukaForm(null, true);
}

const punyaDrafKeluar = ref(false);
onMounted(() => {
    try {
        punyaDrafKeluar.value = !!localStorage.getItem(DRAF_SURAT_KELUAR_KEY);
    } catch {
        punyaDrafKeluar.value = false;
    }
});
const formTulis = ref(false);
const editingSurat = ref(null);
const deletingSurat = ref(null);
const selectedSurat = ref(null);
const statusTarget = ref(null);
const statusBaru = ref('');
const statusError = ref('');
const statusProcessing = ref(false);
const unitArsipKelola = computed(() => new Set(props.archiveUnits.map((unit) => unit.id)));
const labelStatusArsip = computed(() => new Map(props.archiveStatuses.map(({ value, label }) => [value, label])));

function bukaUbahStatus(surat) {
    statusTarget.value = surat;
    statusBaru.value = labelStatusArsip.value.has(surat.statusCode) ? surat.statusCode : '';
    statusError.value = '';
}

function simpanStatus() {
    if (!statusTarget.value || !statusBaru.value || statusProcessing.value) return;
    statusError.value = '';
    statusProcessing.value = true;
    router.patch(`/sh3d0w/persuratan/arsip/${statusTarget.value.id}/status`, { status: statusBaru.value }, {
        preserveScroll: true,
        onSuccess: () => {
            statusTarget.value = null;
            showToast('Status arsip diperbarui.');
        },
        onError: (errors) => { statusError.value = errors.status ?? 'Status arsip tidak dapat diperbarui.'; },
        onFinish: () => { statusProcessing.value = false; },
    });
}
const drafOpen = ref(false);
const templateDrafAwal = ref('');
const drafError = ref('');
const drafHapus = ref(null);
const formatWaktuDraf = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

function hapusDrafServer() {
    const target = drafHapus.value;
    drafHapus.value = null;

    if (!target) return;

    router.delete(`/sh3d0w/persuratan/draf/${target.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Draf dihapus.'),
        onError: () => showToast('Draf tidak dapat dihapus.', 'error'),
    });
}

function bukaDrafForm(templateId = '') {
    templateDrafAwal.value = templateId;
    drafError.value = '';
    drafOpen.value = true;
}

function simpanDraf(payload) {
    drafError.value = '';
    router.post('/sh3d0w/persuratan/draf', payload, {
        onError: (errors) => {
            drafError.value = errors.organizational_unit_id ?? errors.template_id ?? errors.index_code_id
                ?? errors.subject ?? errors.letter_date ?? 'Draf gagal dibuat.';
        },
    });
}

const serverRows = computed(() => (props.entries?.data ?? []).map((entry) => {
    const isDraft = entry.status === 'DRAFT';
    const owner = entry.unit?.name ?? '—';
    const sender = entry.letter.sender_names?.join('; ') || (entry.direction === 'OUTGOING' ? owner : '—');
    const recipient = entry.letter.recipient_names?.join('; ') || (entry.direction === 'INCOMING' ? owner : '—');

    return {
        id: entry.id,
        showUrl: entry.show_url,
        documentKind: entry.document_kind,
        workflowStatus: entry.workflow_status,
        jenis: entry.direction === 'OUTGOING' ? 'keluar' : 'masuk',
        nomor: entry.letter.number ?? '—',
        perihal: entry.letter.subject || (isDraft ? 'Tanpa perihal' : '—'),
        tanggalSurat: entry.letter.letter_date ?? '',
        tanggalArsip: entry.date ?? '',
        status: isDraft ? 'Draf' : (labelStatusArsip.value.get(entry.status) ?? entry.status),
        statusCode: entry.status,
        canManageArchive: !isDraft && !entry.workflow_status && unitArsipKelola.value.has(entry.unit?.id),
        isDraft,
        archiveUnitName: owner,
        draftOwner: entry.is_mine ? 'Draf Anda' : `Draf ${entry.creator_name ?? 'akun lain'}`,
        updatedAt: entry.updated_at ?? null,
        kop: '',
        keterangan: entry.notes ?? '',
        berkas: entry.berkas ? { name: entry.berkas.name, url: entry.berkas.url } : null,
        indeks: entry.letter.index_code ? { kode: entry.letter.index_code.code, nama: entry.letter.index_code.name } : null,
        klasifikasi: entry.letter.index_code?.code ?? '',
        pengirim: { jenis: 'manual', nama: sender },
        penerima: { jenis: 'manual', nama: recipient },
        penomoran: null,
        server: true,
    };
}));

const arsip = computed(() => serverMode.value
    ? serverRows.value.filter((row) => row.jenis === props.jenis)
    : persuratan.arsip.filter((row) => row.jenis === props.jenis));
const pilihanKode = computed(() => [...new Set([
    ...(serverMode.value ? [...props.indexCodes.map((item) => item.code), props.filters.kode] : []),
    ...arsip.value.map(kodeArsipSurat),
].filter(Boolean))].sort());
const filtered = computed(() => (serverMode.value ? arsip.value : arsip.value
    .filter((row) => (!status.value || row.status === status.value) && (!kode.value || kodeArsipSurat(row) === kode.value))
    .filter((row) => persuratan.cocokArsip(row, query.value))
    .sort((a, b) => b.tanggalArsip.localeCompare(a.tanggalArsip))));
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / pageSize)));
const offset = computed(() => (currentPage.value - 1) * pageSize);
const rows = computed(() => (serverMode.value ? filtered.value : filtered.value.slice(offset.value, offset.value + pageSize)));

watch(() => page.url, (url) => { if (!serverMode.value) query.value = readQuery(url); });
watch([query, status, kode, () => props.jenis], () => { currentPage.value = 1; });
watch(pilihanKode, (list) => { if (kode.value && !list.includes(kode.value)) kode.value = ''; });
watch(pages, (count) => { currentPage.value = Math.min(currentPage.value, count); });

function resetFilters() {
    query.value = '';
    status.value = '';
    kode.value = '';
    archiveScope.value = '';
    documentKind.value = '';
    actionable.value = false;
    currentPage.value = 1;
    if (serverMode.value && !props.filters.q && !props.filters.status && !props.filters.kode && !props.filters.scope && !props.filters.document && !props.filters.actionable) visitFilter(1);
}

function detailSurat(surat) {
    return [
        { label: 'Nomor surat', value: surat.nomor },
        { label: 'Kode indeks', value: labelKodeSurat(surat) },
        ...(surat.penomoran?.alokasi ?? []).map((row) => ({
            label: `Seri ${pimpinanById(row.penerbitId)?.org ?? 'penerbit'}`,
            value: String(row.urut).padStart(row.digit, '0'),
        })),
        { label: 'Pengirim', value: persuratan.namaPihak(surat.pengirim) },
        { label: 'Penerima', value: persuratan.namaPihak(surat.penerima) },
        { label: 'Tanggal surat', value: formatLongDate(surat.tanggalSurat) || '—' },
        { label: jenisArsip.value.labelTanggal, value: formatLongDate(surat.tanggalArsip) },
        { label: 'Status arsip', value: surat.status },
        { label: 'Kop surat / panitia', value: surat.kop || '—' },
        { label: 'Keterangan', value: surat.keterangan || '—' },
        { label: 'Berkas PDF', value: surat.berkas?.name ?? 'Belum ada' },
    ];
}
const detailRows = computed(() => selectedSurat.value ? detailSurat(selectedSurat.value) : []);

function exportSurat() {
    const headings = ['Nomor surat', 'Kode indeks', 'Perihal', 'Pengirim', 'Penerima', 'Tanggal surat', jenisArsip.value.labelTanggal, 'Status', 'Kop surat / panitia', 'Keterangan'];
    const data = filtered.value.map((surat) => [
        surat.nomor, kodeArsipSurat(surat), surat.perihal, persuratan.namaPihak(surat.pengirim), persuratan.namaPihak(surat.penerima),
        surat.tanggalSurat, surat.tanggalArsip, surat.status, surat.kop, surat.keterangan,
    ].map((value) => /^\s*[=+\-@]/.test(value) ? `'${value}` : value));
    downloadCSV(`surat-${props.jenis}.csv`, [headings, ...data]);
    showToast('Daftar surat diekspor sebagai CSV.');
}

function unduhSurat(surat) {
    if (surat.berkas?.url) {
        window.location.href = surat.berkas.url;

        return;
    }
    if (surat.berkas) {
        downloadFile(surat.berkas.name, surat.berkas, 'application/pdf');
        return;
    }
    const text = [jenisArsip.value.label, `Perihal: ${surat.perihal}`, ...detailSurat(surat).map(({ label, value }) => `${label}: ${value}`)].join('\n');
    downloadFile(`${surat.nomor.replace(/[\\/:*?"<>|]/g, '-')}.txt`, text);
}

function bukaForm(surat = null, tulis = false) {
    pilihanSuratOpen.value = false;
    formTulis.value = tulis;
    editingSurat.value = surat;
    editorOpen.value = true;
}

watch(() => props.jenis === 'keluar' ? readQuery(page.url, 'template') : '', (id) => {
    if (!id) return;
    if (serverMode.value) {
        if (props.templates.some((template) => template.id === id)) bukaDrafForm(id);
        else showToast('Template tidak tersedia untuk akun ini.', 'error');
        return;
    }

    const sumber = [...templateSurat.daftar('saya'), ...templateSurat.daftar('admin')].find((row) => row.id === id);
    if (sumber) pilihSumberSurat(sumber);
    else showToast('Template tidak tersedia untuk akun ini.', 'error');
}, { immediate: true });

async function bukaEditorSurat(document) {
    try {
        localStorage.setItem(DRAF_SURAT_KELUAR_KEY, JSON.stringify(document));
        punyaDrafKeluar.value = true;
    } catch {
        showToast('Draf tidak dapat dibuat di penyimpanan browser.', 'error');
        return;
    }
    tutupForm();
    await kunjungiDenganSplash(TULIS_SURAT_KELUAR_PATH);
}

function tutupForm() {
    editorOpen.value = false;
    editingSurat.value = null;
}

function onSaved() {
    tutupForm();
    resetFilters();
}

function confirmDelete() {
    if (!deletingSurat.value) return;
    const target = deletingSurat.value;
    deletingSurat.value = null;

    if (serverMode.value) return;

    persuratan.hapusArsip(target.id);
    showToast('Surat dihapus dari arsip demo.');
}
</script>

<template>
    <Head :title="`${jenisArsip.label} · EDO v2`" />
    <PageHeader
        eyebrow="Persuratan"
        :title="jenisArsip.label"
        :description="jenis === 'masuk' ? 'Catat surat yang diterima beserta pengirim, penerima, dan berkasnya.' : 'Catat surat yang dikirim beserta pengirim, penerima, dan berkasnya.'"
        :icon="jenisArsip.icon"
    >
        <template #actions>
            <button v-if="serverMode && jenis === 'keluar'" type="button" class="btn-secondary min-h-11" @click="bukaDrafForm()">
                <i class="ph-light ph-pencil-simple-line text-base" aria-hidden="true"></i> Tulis Surat Baru
            </button>
            <Link v-if="serverMode && archiveUnits.length" :href="`${jenisArsip.href}/catat`" class="btn-add group min-h-11">
                Catat {{ jenisArsip.label }}
                <span class="btn-trail" aria-hidden="true"><i class="ph-light ph-plus text-sm"></i></span>
            </Link>
            <button v-else-if="!serverMode" type="button" class="btn-add group min-h-11" @click="jenis === 'keluar' ? bukaPilihanSurat() : bukaForm()">
                {{ jenis === 'keluar' ? 'Tulis Surat Baru' : 'Catat Surat Masuk' }}
                <span class="btn-trail" aria-hidden="true"><i class="ph-light ph-plus text-sm"></i></span>
            </button>
        </template>
    </PageHeader>

    <section v-reveal class="card mt-6 overflow-hidden" :aria-label="judulDaftar">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-line px-4 py-4 sm:px-5">
            <div>
                <h2 class="text-sm font-bold">{{ judulDaftar }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ serverMode ? entries.total : arsip.length }} surat{{ serverMode ? '' : ' di sesi demo' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="!serverMode">
                    <NavigationSplashLink v-if="jenis !== 'keluar'" :href="EDITOR_SURAT_BARU_PATH" class="btn-secondary btn-sm min-h-10">
                        <i class="ph-light ph-pencil-simple-line text-base" aria-hidden="true"></i> Editor Surat Baru
                    </NavigationSplashLink>
                </template>
                <button type="button" class="btn-secondary btn-sm min-h-10" :disabled="!filtered.length" @click="exportSurat">
                    <i class="ph-light ph-download-simple text-base" aria-hidden="true"></i> Ekspor CSV
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3 sm:px-5">
            <div class="relative w-full sm:max-w-xs">
                <label for="filter-surat-q" class="sr-only">Cari surat</label>
                <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                <input id="filter-surat-q" v-model="query" type="search" class="input pl-9" placeholder="Cari nomor, perihal, atau pihak…" autocomplete="off" />
            </div>
            <template v-if="serverMode">
                <label for="filter-surat-pimpinan" class="sr-only">Cakupan pimpinan</label>
                <select id="filter-surat-pimpinan" v-model="archiveScope" class="select w-full sm:w-auto">
                    <option value="">Pimpinan Aktif</option>
                    <option value="all">Semua Pimpinan yang Bisa Diakses</option>
                </select>
            </template>
            <label for="filter-surat-kode" class="sr-only">Filter kode indeks</label>
            <select id="filter-surat-kode" v-model="kode" class="select w-full sm:w-40">
                <option value="">Semua kode</option>
                <option v-for="value in pilihanKode" :key="value" :value="value">{{ value }}</option>
            </select>
            <label for="filter-surat-status" class="sr-only">Filter status surat</label>
            <select id="filter-surat-status" v-model="status" class="select w-full sm:w-36">
                <option value="">Semua status</option>
                <option v-for="item in pilihanStatus" :key="item.value" :value="item.value">{{ item.label }}</option>
            </select>
            <template v-if="serverMode">
                <label for="filter-surat-document" class="sr-only">Jenis dokumen</label>
                <select id="filter-surat-document" v-model="documentKind" class="select w-full sm:w-auto">
                    <option value="">Semua jenis</option>
                    <option v-for="(label, key) in documentLabels" :key="key" :value="key">{{ label }}</option>
                </select>
                <label class="flex min-h-10 items-center gap-2 text-sm"><input v-model="actionable" type="checkbox" /> Perlu Ditindaklanjuti</label>
            </template>
            <button type="button" class="btn-ghost btn-sm min-h-10 sm:ml-auto" @click="resetFilters">
                <i class="ph-light ph-arrow-counter-clockwise text-base" aria-hidden="true"></i> Reset
            </button>
        </div>

        <div v-if="rows.length" class="overflow-x-auto" role="region" :aria-label="`Tabel ${jenisArsip.label}`" tabindex="0">
            <table class="tbl w-full min-w-[940px]">
                <caption class="sr-only">{{ judulDaftar }}</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Nomor &amp; kode</th>
                        <th scope="col" class="th">Perihal</th>
                        <th scope="col" class="th">Pengirim</th>
                        <th scope="col" class="th">Penerima</th>
                        <th scope="col" class="th">{{ jenisArsip.labelTanggal }}</th>
                        <th scope="col" class="th">Status</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="surat in rows" :key="`${surat.isDraft ? 'draf' : 'arsip'}-${surat.id}`" class="hover:bg-elevated/60">
                        <td class="td max-w-56">
                            <p class="break-all font-mono text-xs font-semibold">{{ surat.nomor }}</p>
                            <span v-if="kodeArsipSurat(surat)" class="badge mt-1 whitespace-normal bg-elevated text-muted">{{ labelKodeSurat(surat) }}</span>
                        </td>
                        <td class="td max-w-60">
                            <span v-if="surat.isDraft" class="break-words text-sm font-semibold">{{ surat.perihal }}</span>
                            <Link v-else-if="surat.showUrl" :href="surat.showUrl" class="inline-block min-h-9 break-words text-sm font-semibold hover:text-brand hover:underline">{{ surat.perihal }}</Link>
                            <button v-else type="button" class="min-h-9 cursor-pointer break-words text-left text-sm font-semibold hover:text-brand hover:underline" @click="selectedSurat = surat">{{ surat.perihal }}</button>
                            <p v-if="props.filters.scope === 'all'" class="mt-1 break-words text-xs text-muted">{{ surat.archiveUnitName }}</p>
                            <p v-if="surat.isDraft" class="mt-1 text-xs text-muted">{{ surat.draftOwner }}</p>
                        </td>
                        <td v-for="pihak in ['pengirim', 'penerima']" :key="pihak" class="td max-w-48">
                            <p :title="persuratan.namaPihak(surat[pihak])" class="break-words text-xs text-muted">{{ persuratan.namaPihak(surat[pihak]) }}</p>
                        </td>
                        <td class="td whitespace-nowrap">
                            <span class="text-xs font-medium">{{ surat.tanggalArsip ? formatDate(surat.tanggalArsip) : '—' }}</span>
                            <p v-if="surat.updatedAt" class="mt-1 text-[11px] text-muted">Diubah: {{ formatWaktuDraf.format(new Date(surat.updatedAt)) }}</p>
                            <p v-else-if="surat.tanggalSurat" class="mt-1 text-[11px] text-muted">Surat: {{ formatDate(surat.tanggalSurat) }}</p>
                        </td>
                        <td class="td">
                            <StatusBadge :status="workflowLabels[surat.workflowStatus] ?? surat.status" />
                            <p v-if="surat.documentKind && surat.documentKind !== 'ordinary'" class="mt-1 text-xs text-muted">{{ documentLabels[surat.documentKind] }}</p>
                        </td>
                        <td class="td">
                            <div v-if="surat.isDraft" class="flex items-center justify-end gap-1">
                                <Link :href="`/sh3d0w/persuratan/tulis-baru?draft=${surat.id}`" class="btn-secondary btn-sm min-h-10" :aria-label="`Lanjutkan draf ${surat.perihal}`">Lanjutkan</Link>
                                <button type="button" class="icon-btn-sm size-10 hover:text-danger" :aria-label="`Hapus draf ${surat.perihal}`" title="Hapus draf" @click="drafHapus = surat">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div v-else class="flex justify-end gap-1">
                                <button v-if="surat.berkas" type="button" class="icon-btn-sm" :aria-label="`Unduh PDF ${surat.nomor}`" title="Unduh PDF" @click="unduhSurat(surat)">
                                    <i class="ph-light ph-download-simple" aria-hidden="true"></i>
                                </button>
                                <button v-if="!serverMode" type="button" class="icon-btn-sm" :aria-label="`Ubah surat ${surat.nomor}`" title="Ubah surat" @click="bukaForm(surat)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button v-if="surat.canManageArchive" type="button" class="icon-btn-sm" :aria-label="`Ubah status arsip ${surat.nomor}`" title="Ubah status arsip" @click="bukaUbahStatus(surat)">
                                    <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                </button>
                                <button v-if="!serverMode" type="button" class="icon-btn-sm hover:text-danger" :aria-label="`Hapus surat ${surat.nomor}`" title="Hapus surat" @click="deletingSurat = surat">
                                    <i class="ph-light ph-trash" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else :icon="jenisArsip.icon" :title="query || status || kode ? 'Surat tidak ditemukan' : 'Belum ada surat'"
            :description="query || status || kode ? 'Coba ubah kata kunci atau filter.' : (jenis === 'keluar' ? 'Tulis surat baru atau catat surat yang sudah dikirim.' : 'Belum ada surat yang mencantumkan pimpinan ini sebagai penerima.')" />
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 py-3 sm:px-5">
            <p class="text-xs text-muted" aria-live="polite">
                <template v-if="serverMode">{{ entries.total ? `Menampilkan ${entries.from}–${entries.to} dari ${entries.total} surat` : '0 surat' }}</template>
                <template v-else>{{ filtered.length ? `Menampilkan ${offset + 1}–${offset + rows.length} dari ${filtered.length} surat` : '0 surat' }}</template>
            </p>
            <Pagination v-if="serverMode" :page="entries.current_page" :pages="entries.last_page" @update:page="visitFilter" />
            <Pagination v-else v-model:page="currentPage" :pages="pages" />
        </div>
    </section>

    <BaseModal :open="pilihanSuratOpen" :title="jelajahTemplate ? 'Pilih Template Surat' : 'Tulis Surat Baru'"
        :size="jelajahTemplate ? 'xl' : 'md'" @close="pilihanSuratOpen = false">
        <div v-if="!jelajahTemplate" class="animate-fade-up grid grid-cols-2 gap-4 p-5">
            <button type="button" ref="tombolBuatBaru" data-autofocus class="pilihan-surat card card-lift group flex min-w-0 cursor-pointer flex-col items-start gap-3 p-4 text-left" @click="jelajahTemplate = true">
                <span class="flex w-full items-start justify-between gap-2" aria-hidden="true">
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-soft text-brand"><i class="ph-light ph-pencil-simple-line text-xl"></i></span>
                    <i class="pilihan-surat-panah ph-light ph-arrow-up-right text-base text-muted group-hover:text-brand group-focus-visible:text-brand"></i>
                </span>
                <span class="text-sm font-bold">Buat Baru</span>
            </button>
            <button type="button" class="pilihan-surat card card-lift group flex min-w-0 cursor-pointer flex-col items-start gap-3 p-4 text-left" @click="bukaForm()">
                <span class="flex w-full items-start justify-between gap-2" aria-hidden="true">
                    <span class="grid size-10 place-items-center rounded-xl bg-elevated text-muted"><i class="ph-light ph-upload-simple text-xl"></i></span>
                    <i class="pilihan-surat-panah ph-light ph-arrow-up-right text-base text-muted group-hover:text-brand group-focus-visible:text-brand"></i>
                </span>
                <span class="text-sm font-bold">Tambahkan yang Sudah Ada</span>
            </button>
        </div>
        <div v-else class="animate-fade-up space-y-4 p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" class="btn-secondary min-h-11" @click="jelajahTemplate = false">Kembali</button>
                <button type="button" class="btn-add group min-h-11" @click="pilihSumberSurat()">
                    <span>Buat Baru dari Awal</span>
                    <span class="btn-trail" aria-hidden="true"><i class="ph-light ph-plus text-sm"></i></span>
                </button>
            </div>
            <div>
                <label for="cari-template-surat-keluar" class="label">Cari template</label>
                <div class="relative">
                    <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                    <input id="cari-template-surat-keluar" ref="inputCariTemplate" v-model="cariTemplate" type="search" class="input pl-9" placeholder="Cari nama template…" />
                </div>
            </div>
            <EmptyState v-if="!hasilTemplate.length" icon="ph-files" :title="cariTemplate.trim() ? 'Template tidak ditemukan' : 'Belum ada template'" />
            <ul v-else class="grid gap-4 sm:grid-cols-2">
                <li v-for="row in hasilTemplate" :key="row.id" class="min-w-0">
                    <button type="button" class="pilihan-surat card card-lift group flex h-full w-full cursor-pointer flex-col items-start gap-2 p-4 text-left" @click="pilihSumberSurat(row)">
                        <span class="flex w-full items-start justify-between gap-3" aria-hidden="true">
                            <span class="grid size-10 place-items-center rounded-xl bg-brand-soft text-brand">
                                <i class="ph-light ph-file-text text-xl"></i>
                            </span>
                            <i class="pilihan-surat-panah ph-light ph-arrow-up-right text-base text-muted group-hover:text-brand group-focus-visible:text-brand"></i>
                        </span>
                        <span class="break-words text-sm font-semibold">{{ row.dokumen.title }}</span>
                        <span class="text-xs text-muted">{{ row.jenis === 'saya' ? 'Template Saya' : 'Disediakan Admin' }} · {{ row.dokumen.pages.length }} halaman</span>
                        <span v-if="row.klasifikasi" class="badge bg-elevated text-muted">Kode {{ row.klasifikasi.split(':')[1] }}</span>
                    </button>
                </li>
            </ul>
        </div>
        <div v-if="punyaDrafKeluar && !jelajahTemplate" class="border-t border-line px-5 py-4">
            <NavigationSplashLink :href="TULIS_SURAT_KELUAR_PATH" class="btn-secondary btn-sm min-h-10">
                Lanjutkan draf terakhir
            </NavigationSplashLink>
        </div>
    </BaseModal>
    <SuratFormModal :open="editorOpen" :item="editingSurat" :jenis="jenis" :tulis="formTulis" :pilihan-template="formTulis ? templateTerpilih : null" @close="tutupForm" @saved="onSaved" @write="bukaEditorSurat" />
    <ConfirmModal :open="!!drafHapus" title="Hapus draf?" :message="`Draf “${drafHapus?.perihal ?? 'Tanpa perihal'}” akan dihapus permanen.`"
        confirm-label="Hapus draf" @close="drafHapus = null" @confirm="hapusDrafServer" />
    <BaseModal :open="!!statusTarget" title="Ubah Status Arsip" :subtitle="statusTarget?.perihal ?? ''" @close="!statusProcessing && (statusTarget = null)">
        <form class="space-y-4 p-5" @submit.prevent="simpanStatus">
            <p v-if="statusError" role="alert" class="rounded-xl bg-danger-soft p-3 text-sm text-danger">{{ statusError }}</p>
            <div>
                <label for="status-arsip" class="label">Status arsip</label>
                <select id="status-arsip" v-model="statusBaru" class="select" required data-autofocus>
                    <option value="" disabled>Pilih status</option>
                    <option v-for="item in archiveStatuses" :key="item.value" :value="item.value">{{ item.label }}</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary" :disabled="statusProcessing" @click="statusTarget = null">Batal</button>
                <button type="submit" class="btn-primary" :disabled="statusProcessing || !statusBaru || statusBaru === statusTarget?.statusCode">{{ statusProcessing ? 'Menyimpan…' : 'Simpan Status' }}</button>
            </div>
        </form>
    </BaseModal>
    <ConfirmModal :open="!!deletingSurat" title="Hapus surat?" :message="`Surat “${deletingSurat?.perihal ?? ''}” akan dihapus dari arsip demo.`"
        confirm-label="Hapus surat" @close="deletingSurat = null" @confirm="confirmDelete" />
    <DrafSuratFormModal
        :open="drafOpen"
        :units="units"
        :index-codes="indexCodes"
        :templates="templates"
        :initial-template-id="templateDrafAwal"
        :error="drafError"
        @close="drafOpen = false"
        @submit="simpanDraf"
    />
    <DetailModal :open="!!selectedSurat" :title="selectedSurat?.perihal ?? 'Detail surat'" :subtitle="jenisArsip.label" :rows="detailRows" @close="selectedSurat = null">
        <template #actions>
            <button v-if="selectedSurat" type="button" class="btn-primary mt-4 w-full" @click="unduhSurat(selectedSurat)">
                <i class="ph-light ph-download-simple" aria-hidden="true"></i>
                {{ selectedSurat.berkas ? 'Unduh berkas PDF' : 'Unduh ringkasan (.txt)' }}
            </button>
        </template>
    </DetailModal>
</template>


<style scoped>
.pilihan-surat::after {
    position: absolute;
    inset: 0;
    border-radius: inherit;
    box-shadow: 0 0 0 1px rgb(var(--brand) / 0.35);
    opacity: 0;
    pointer-events: none;
    content: '';
    transition: opacity 620ms var(--ease-spring);
}

.pilihan-surat:hover::after,
.pilihan-surat:focus-visible::after {
    opacity: 1;
}

.pilihan-surat-panah {
    transition: transform 500ms var(--ease-spring), color 500ms var(--ease-spring);
}

.pilihan-surat:hover .pilihan-surat-panah,
.pilihan-surat:focus-visible .pilihan-surat-panah {
    transform: translate(2px, -1px);
}
</style>
