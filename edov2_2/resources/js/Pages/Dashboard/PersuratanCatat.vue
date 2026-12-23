<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { showToast } from '@/composables/useToast';
import { ARSIP_SURAT } from '@/utils/persuratan';
import { todayISO } from '@/utils/format';
import { pascalCase } from '@/utils/normalize';

defineOptions({ layout: AppLayout });

const props = defineProps({
    jenis: { type: String, default: 'masuk' },
    units: { type: Array, default: () => [] },
    partyUnits: { type: Array, default: () => [] },
    activeUnitId: { type: String, default: null },
    indexCodes: { type: Array, default: () => [] },
    storeUrl: { type: String, required: true },
});

const error = ref('');
const processing = ref(false);
const archive = computed(() => ARSIP_SURAT[props.jenis]);
const title = computed(() => `Catat ${archive.value.label}`);
const direction = computed(() => props.jenis === 'keluar' ? 'OUTGOING' : 'INCOMING');
const ownerSide = computed(() => props.jenis === 'keluar' ? 'senders' : 'recipients');
const dateLabel = computed(() => props.jenis === 'keluar' ? 'Tanggal dikirim' : 'Tanggal diterima');
const sides = [{ key: 'senders', label: 'Pengirim' }, { key: 'recipients', label: 'Penerima' }];
let nextPartyId = 0;
const revision = ref(0);
const preview = ref(null);
const previewError = ref('');
const previewLoading = ref(false);
const form = reactive({});
const owner = computed(() => props.units.find((unit) => unit.id === form.organizational_unit_id));

function addParty(side) {
    form[side].push({ id: ++nextPartyId, kind: 'manual', name: '', unitId: null });
}

watch(() => props.jenis, () => {
    Object.assign(form, {
        organizational_unit_id: props.units.find((unit) => unit.id === props.activeUnitId)?.id ?? props.units[0]?.id ?? '',
        senders: [], recipients: [], subject: '', letter_date: '', sent_or_received_date: todayISO(),
        number: '', numberMode: props.jenis === 'keluar' ? 'AUTO' : 'MANUAL', jointPartnerId: '',
        letter_index_code_id: '', notes: '', file: null,
    });
    addParty(ownerSide.value === 'senders' ? 'recipients' : 'senders');
}, { immediate: true });

function partyOptions(side, party) {
    const selected = new Set(form[side].filter((row) => row !== party && row.kind === 'unit').map((row) => row.unitId));
    if (side === ownerSide.value) selected.add(form.organizational_unit_id);
    return props.partyUnits.filter((unit) => !selected.has(unit.id)).map((unit) => ({ value: unit.id, label: unit.name }));
}

function selectOwner() {
    form[ownerSide.value] = form[ownerSide.value].filter((row) => row.kind !== 'unit' || row.unitId !== form.organizational_unit_id);
}

const automatic = computed(() => props.jenis === 'keluar' && form.numberMode === 'AUTO');
const availableCodes = computed(() => props.indexCodes.filter((code) => !automatic.value || ['JOINT', owner.value?.organization_code].includes(code.scope)));
const isJoint = computed(() => automatic.value && props.indexCodes.some((code) => code.id === form.letter_index_code_id && code.scope === 'JOINT'));
const matchingPartners = computed(() => props.units.filter((unit) => owner.value?.address_id && unit.address_id === owner.value.address_id
    && unit.level === owner.value.level && ['IPNU', 'IPPNU'].includes(unit.organization_code) && unit.organization_code !== owner.value.organization_code));
const selectedPartner = computed(() => isJoint.value ? matchingPartners.value.find((unit) => unit.id === form.jointPartnerId) : null);

watch(availableCodes, (codes) => {
    if (!codes.some((code) => code.id === form.letter_index_code_id)) form.letter_index_code_id = '';
});
watch([isJoint, matchingPartners], ([joint, partners]) => {
    if (!joint || !partners.some((unit) => unit.id === form.jointPartnerId)) form.jointPartnerId = '';
});

const previewUrl = computed(() => {
    if (!automatic.value || !owner.value || !form.letter_date || !form.letter_index_code_id || (isJoint.value && !selectedPartner.value)) return '';
    const params = new URLSearchParams({
        organizational_unit_id: owner.value.id,
        letter_index_code_id: form.letter_index_code_id,
        letter_date: form.letter_date,
    });
    if (selectedPartner.value) params.set('joint_partner_id', selectedPartner.value.id);
    return `/sh3d0w/persuratan/arsip/pratinjau-nomor?${params}`;
});

watch([previewUrl, revision], async ([url, attempt], _, onCleanup) => {
    preview.value = null;
    previewError.value = '';
    previewLoading.value = !!url;
    if (!url) return;

    const controller = new AbortController();
    onCleanup(() => controller.abort());
    try {
        const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
        const data = await response.json();
        if (!response.ok || !data.number) {
            throw new Error(Object.values(data.errors ?? {}).flat()[0] ?? 'Nomor otomatis tidak dapat dihitung. Periksa akses dan aturan persuratan.');
        }
        if (!controller.signal.aborted) preview.value = { url, attempt, number: data.number };
    } catch (error) {
        if (!controller.signal.aborted) previewError.value = error instanceof SyntaxError ? 'Pratinjau nomor tidak tersedia. Muat ulang halaman atau isi nomor manual.' : error.message;
    } finally {
        if (!controller.signal.aborted) previewLoading.value = false;
    }
});
const suggestedNumber = computed(() => preview.value?.url === previewUrl.value && preview.value?.attempt === revision.value ? preview.value.number : '');

const ready = computed(() => !!form.file && (!automatic.value || !!suggestedNumber.value) && [
    ...form.senders, ...form.recipients,
].every((party) => party.kind === 'unit' ? !!party.unitId : !!party.name.trim()));

function submit() {
    if (!ready.value || processing.value) return;
    const serialize = (rows) => rows.map((party) => party.kind === 'unit'
        ? { organizational_unit_id: party.unitId }
        : { name: pascalCase(party.name) });

    error.value = '';
    processing.value = true;
    router.post(props.storeUrl, {
        direction: direction.value,
        organizational_unit_id: form.organizational_unit_id,
        senders: serialize(form.senders),
        recipients: serialize(form.recipients),
        subject: pascalCase(form.subject),
        letter_date: form.letter_date,
        sent_or_received_date: form.sent_or_received_date,
        number: automatic.value ? suggestedNumber.value : form.number.trim(),
        number_mode: automatic.value ? 'AUTO' : 'MANUAL',
        joint_partner_id: selectedPartner.value?.id ?? null,
        letter_index_code_id: form.letter_index_code_id || null,
        notes: form.notes.trim() || null,
        file: form.file,
    }, {
        forceFormData: true,
        onSuccess: () => showToast('Surat dicatat.'),
        onError: (errors) => { error.value = Object.values(errors).flat()[0] ?? 'Surat gagal dicatat.'; },
        onFinish: () => { processing.value = false; },
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" :icon="archive.icon">
        <template #actions>
            <Link :href="archive.href" class="btn-secondary min-h-11">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Kembali
            </Link>
        </template>
    </PageHeader>
    <div class="mt-6 max-w-5xl">
        <form class="card space-y-5 p-4 sm:p-6" @submit.prevent="submit">
            <p class="text-sm text-muted">Surat akan tampil di Surat Keluar pengirim dan Surat Masuk penerima yang dipilih dari daftar pimpinan EDO.</p>
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <p v-if="!units.length" class="rounded-xl bg-accent-soft p-3 text-xs text-accent">
                Akun ini belum punya pimpinan dengan izin kelola surat.
            </p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="arsip-unit" class="label">Pimpinan pencatat <span class="text-danger">*</span></label>
                    <select id="arsip-unit" v-model="form.organizational_unit_id" class="select" required data-autofocus @change="selectOwner">
                        <option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="arsip-perihal" class="label">Perihal <span class="text-danger">*</span></label>
                    <input id="arsip-perihal" v-model="form.subject" class="input" maxlength="255" required @blur="form.subject = pascalCase(form.subject)" />
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="arsip-tanggal" class="label">Tanggal surat <span class="text-danger">*</span></label>
                    <input id="arsip-tanggal" v-model="form.letter_date" type="date" class="input" required />
                </div>
                <div>
                    <label for="arsip-tanggal-kirim-terima" class="label">{{ dateLabel }} <span class="text-danger">*</span></label>
                    <input id="arsip-tanggal-kirim-terima" v-model="form.sent_or_received_date" type="date" class="input" required />
                </div>
                <div v-if="jenis === 'keluar'">
                    <label for="arsip-mode-nomor" class="label">Cara mengisi nomor</label>
                    <select id="arsip-mode-nomor" v-model="form.numberMode" class="select">
                        <option value="AUTO">Otomatis sesuai aturan</option>
                        <option value="MANUAL">Manual dari PDF</option>
                    </select>
                </div>
                <div>
                    <label for="arsip-kode" class="label">Kode indeks <span v-if="automatic" class="text-danger">*</span></label>
                    <select id="arsip-kode" v-model="form.letter_index_code_id" class="select" :required="automatic">
                        <option value="">{{ automatic ? 'Pilih kode indeks' : 'Tanpa kode' }}</option>
                        <option v-for="code in availableCodes" :key="code.id" :value="code.id">{{ code.scope }} · {{ code.code }} — {{ code.name }}</option>
                    </select>
                </div>
                <div v-if="isJoint" class="sm:col-span-2">
                    <label for="arsip-penerbit-pasangan" class="label">Penerbit pasangan Surat Bersama <span class="text-danger">*</span></label>
                    <select id="arsip-penerbit-pasangan" v-model="form.jointPartnerId" class="select" required>
                        <option value="">Pilih pimpinan pasangan</option>
                        <option v-for="unit in matchingPartners" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="arsip-nomor" class="label">Nomor surat lengkap <span class="text-danger">*</span></label>
                    <div v-if="automatic" class="flex items-center gap-2">
                        <input id="arsip-nomor" :value="suggestedNumber" class="input min-w-0 flex-1 font-mono" readonly placeholder="Belum ada usulan nomor" aria-describedby="arsip-nomor-status" />
                        <button type="button" class="btn-secondary btn-sm min-h-11 shrink-0" :disabled="!previewUrl || previewLoading || processing" @click="revision++">Hitung ulang</button>
                    </div>
                    <input v-else id="arsip-nomor" v-model="form.number" class="input font-mono" maxlength="160" required />
                    <p v-if="automatic" id="arsip-nomor-status" class="mt-1 text-xs" :class="previewError ? 'text-danger' : 'text-muted'" aria-live="polite">{{ previewError || (previewLoading ? 'Menghitung nomor…' : (!form.letter_date || !form.letter_index_code_id ? 'Isi tanggal surat dan kode indeks.' : '')) }}</p>
                </div>
            </div>
            <fieldset v-for="side in sides" :key="side.key" class="min-w-0 space-y-2 border-t border-line pt-3">
                <legend class="label">{{ side.label }} <span class="text-danger">*</span></legend>
                <p v-if="side.key === ownerSide && owner" class="rounded-lg bg-elevated px-3 py-2 text-sm">
                    {{ owner.name }} <span class="ml-1 text-xs text-muted">(pimpinan pencatat)</span>
                </p>
                <p v-if="side.key === 'senders' && selectedPartner" class="rounded-lg bg-elevated px-3 py-2 text-sm">
                    {{ selectedPartner.name }} <span class="ml-1 text-xs text-muted">(penerbit pasangan)</span>
                </p>
                <div v-for="(party, index) in form[side.key]" :key="party.id" class="grid items-start gap-2 sm:grid-cols-[9rem_minmax(0,1fr)_2.75rem]">
                    <select v-model="party.kind" class="select min-h-11" :aria-label="`Jenis ${side.label.toLowerCase()} tambahan ${index + 1}`" @change="party.unitId = null">
                        <option value="manual">Nama manual</option>
                        <option value="unit">Pimpinan terdaftar</option>
                    </select>
                    <SearchSelect v-if="party.kind === 'unit'" :id="`arsip-pihak-${party.id}`" v-model="party.unitId"
                        :label="`${side.label} tambahan ${index + 1}`" :options="partyOptions(side.key, party)" hide-label required />
                    <input v-else v-model="party.name" class="input min-h-11" maxlength="255" required
                        :aria-label="`Nama ${side.label.toLowerCase()} tambahan ${index + 1}`" placeholder="Nama orang atau instansi" />
                    <button v-if="side.key === ownerSide || form[side.key].length > 1" type="button" class="icon-btn-sm size-11 hover:text-danger"
                        :aria-label="`Hapus ${side.label.toLowerCase()} tambahan ${index + 1}`" @click="form[side.key].splice(index, 1)">
                        <i class="ph-light ph-trash" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="button" class="btn-add btn-sm min-h-11" :disabled="form[side.key].length >= 50" @click="addParty(side.key)">
                    <i class="ph-light ph-plus" aria-hidden="true"></i> Tambah {{ side.label.toLowerCase() }}
                </button>
            </fieldset>
            <div>
                <label for="arsip-pdf" class="label">Berkas PDF <span class="text-danger">*</span></label>
                <input id="arsip-pdf" class="input min-h-11 py-2" type="file" accept=".pdf,application/pdf" required
                    @change="form.file = $event.target.files[0] ?? null" />
            </div>
            <div>
                <label for="arsip-catatan" class="label">Keterangan</label>
                <textarea id="arsip-catatan" v-model="form.notes" class="input min-h-20" maxlength="1000"></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <Link :href="archive.href" class="btn-secondary">Batal</Link>
                <button type="submit" class="btn-primary" :disabled="!units.length || !ready || processing">{{ processing ? 'Menyimpan…' : 'Simpan Surat' }}</button>
            </div>
        </form>
    </div>
</template>
