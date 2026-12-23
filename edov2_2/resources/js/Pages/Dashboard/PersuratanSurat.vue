<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { formatLongDate } from '@/utils/format';

defineOptions({ layout: AppLayout });

const props = defineProps({
    entry: { type: Object, required: true },
    editing: { type: Boolean, required: true },
    canEdit: { type: Boolean, required: true },
    listUrl: { type: String, required: true },
    editUrl: { type: String, required: true },
    updateUrl: { type: String, required: true },
    editParties: { type: Array, default: () => [] },
    partyOptions: { type: Array, default: () => [] },
    indexCodes: { type: Array, default: () => [] },
});

const title = computed(() => props.editing ? 'Edit Surat' : props.entry.letter.subject || 'Detail Surat');
const status = computed(() => ({ PENDING: 'Menunggu', PROCESSING: 'Diproses', ISSUED: 'Selesai' })[props.entry.status] ?? props.entry.status);
let nextPartyId = 0;
const sides = [{ key: 'senders', label: 'Pengirim' }, { key: 'recipients', label: 'Penerima' }];
const partyRows = (role) => props.editParties.filter((row) => row.party_role === role).map((row) => ({
    id: ++nextPartyId,
    kind: row.organizational_unit_id ? 'unit' : 'manual',
    unitId: row.organizational_unit_id,
    name: row.name_snapshot,
}));
const form = useForm({
    _method: 'PATCH', replace_parties: '1', subject: props.entry.letter.subject ?? '',
    number: props.entry.letter.number ?? '', letter_index_code_id: props.entry.letter.index_code_id ?? '',
    letter_date: props.entry.letter.letter_date ?? '', sent_or_received_date: props.entry.date ?? '',
    notes: props.entry.notes ?? '', senders: partyRows('SENDER'), recipients: partyRows('RECIPIENT'), file: null,
});
const mailboxDateLabel = computed(() => props.entry.direction === 'OUTGOING' ? 'Tanggal dikirim' : 'Tanggal diterima');
const needsCurrentCodeOption = computed(() => props.entry.letter.index_code_id && !props.indexCodes.some((code) => code.id === props.entry.letter.index_code_id));

function addParty(side) {
    form[side].push({ id: ++nextPartyId, kind: 'unit', unitId: null, name: '' });
}

function submit() {
    if (form.processing) return;
    const serialize = (rows) => rows.map((row) => row.kind === 'unit'
        ? { organizational_unit_id: row.unitId }
        : { name: row.name });

    form.transform((data) => ({ ...data, senders: serialize(data.senders), recipients: serialize(data.recipients) }))
        .post(props.updateUrl, { forceFormData: true });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" icon="ph-envelope-simple">
        <template #actions>
            <Link :href="editing ? entry.show_url : listUrl" class="btn-secondary min-h-11">
                <i class="ph-light ph-arrow-left" aria-hidden="true"></i> Kembali
            </Link>
            <Link v-if="canEdit && !editing" :href="editUrl" class="btn-primary min-h-11">
                <i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Edit Surat
            </Link>
        </template>
    </PageHeader>

    <div class="mt-6 grid max-w-5xl gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="card min-w-0 p-4 sm:p-6">
            <form v-if="editing" class="space-y-4" @submit.prevent="submit">
                <ul v-if="form.hasErrors" role="alert" class="space-y-1 rounded-lg bg-danger-soft p-3 text-sm text-danger">
                    <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
                </ul>
                <div>
                    <label for="letter-subject" class="label">Perihal</label>
                    <input id="letter-subject" v-model="form.subject" class="input" maxlength="255" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="letter-number" class="label">Nomor surat</label>
                        <input id="letter-number" v-model="form.number" class="input font-mono" maxlength="160" required />
                    </div>
                    <div>
                        <label for="letter-code" class="label">Kode indeks</label>
                        <select id="letter-code" v-model="form.letter_index_code_id" class="select">
                            <option value="">Tanpa kode</option>
                            <option v-if="needsCurrentCodeOption" :value="entry.letter.index_code_id">{{ entry.letter.index_code?.code || 'Kode saat ini' }}</option>
                            <option v-for="code in indexCodes" :key="code.id" :value="code.id">{{ code.scope }} · {{ code.code }} — {{ code.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="letter-date" class="label">Tanggal surat</label>
                        <input id="letter-date" v-model="form.letter_date" class="input" type="date" required />
                    </div>
                    <div>
                        <label for="letter-mailbox-date" class="label">{{ mailboxDateLabel }}</label>
                        <input id="letter-mailbox-date" v-model="form.sent_or_received_date" class="input" type="date" />
                    </div>
                </div>
                <fieldset v-for="side in sides" :key="side.key" class="min-w-0 space-y-2 border-t border-line pt-2">
                    <legend class="label">{{ side.label }}</legend>
                    <div v-for="(row, index) in form[side.key]" :key="row.id" class="grid gap-2 sm:grid-cols-[9rem_minmax(0,1fr)_2.75rem]">
                        <select v-model="row.kind" class="select" :aria-label="`Jenis ${side.label.toLowerCase()} ${index + 1}`">
                            <option value="unit">Pimpinan EDO</option>
                            <option value="manual">Nama manual</option>
                        </select>
                        <SearchSelect v-if="row.kind === 'unit'" :id="`edit-letter-party-${row.id}`" v-model="row.unitId"
                            :label="`${side.label} ${index + 1}`" :options="partyOptions" hide-label required />
                        <input v-else v-model="row.name" class="input" :aria-label="`Nama ${side.label.toLowerCase()} ${index + 1}`" maxlength="255" required />
                        <button type="button" class="icon-btn-sm size-11" :aria-label="`Hapus ${side.label.toLowerCase()} ${index + 1}`" @click="form[side.key].splice(index, 1)">
                            <i class="ph-light ph-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="button" class="btn-add btn-sm" :disabled="form[side.key].length >= 50" @click="addParty(side.key)">Tambah {{ side.label.toLowerCase() }}</button>
                </fieldset>
                <div>
                    <label for="letter-notes" class="label">Keterangan · {{ entry.unit.name }}</label>
                    <textarea id="letter-notes" v-model="form.notes" class="input min-h-20" maxlength="1000"></textarea>
                </div>
                <div>
                    <label for="letter-file" class="label">Ganti PDF</label>
                    <input id="letter-file" class="input py-2" type="file" accept=".pdf,application/pdf" @change="form.file = $event.target.files[0] ?? null" />
                </div>
                <div class="flex justify-end gap-2 border-t border-line pt-4">
                    <Link :href="entry.show_url" class="btn-secondary">Batal</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan Perubahan' }}</button>
                </div>
            </form>
            <dl v-else class="grid gap-4 sm:grid-cols-2">
                <div><dt class="label">Pengirim</dt><dd class="break-words text-sm">{{ entry.letter.sender_names.join('; ') || '—' }}</dd></div>
                <div><dt class="label">Penerima</dt><dd class="break-words text-sm">{{ entry.letter.recipient_names.join('; ') || '—' }}</dd></div>
                <div><dt class="label">Tanggal surat</dt><dd class="text-sm">{{ formatLongDate(entry.letter.letter_date) || '—' }}</dd></div>
                <div><dt class="label">{{ entry.direction === 'OUTGOING' ? 'Tanggal dikirim' : 'Tanggal diterima' }}</dt><dd class="text-sm">{{ formatLongDate(entry.date) || '—' }}</dd></div>
                <div v-if="entry.notes" class="sm:col-span-2"><dt class="label">Keterangan</dt><dd class="whitespace-pre-wrap break-words text-sm">{{ entry.notes }}</dd></div>
            </dl>
        </div>
        <aside class="card min-w-0 self-start space-y-4 p-4 sm:p-6" aria-label="Informasi surat">
            <div><p class="label">Nomor surat</p><p class="break-words font-mono text-sm font-semibold">{{ entry.letter.number || '—' }}</p></div>
            <div><p class="label">Status · {{ entry.unit.name }}</p><StatusBadge :status="status" /></div>
            <div v-if="entry.letter.index_code"><p class="label">Kode indeks</p><p class="text-sm">{{ entry.letter.index_code.code }} — {{ entry.letter.index_code.name }}</p></div>
            <Link v-if="entry.application_url" :href="entry.application_url" class="text-sm font-semibold text-brand hover:underline">Lihat Permohonan dan Periode</Link>
            <a v-if="entry.berkas" :href="entry.berkas.url" class="btn-secondary min-h-11 w-full">
                <i class="ph-light ph-download-simple" aria-hidden="true"></i> Unduh PDF
            </a>
            <p v-else class="text-sm text-muted">Belum ada PDF.</p>
        </aside>
    </div>
</template>
