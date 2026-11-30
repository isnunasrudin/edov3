<script setup>
import { computed, nextTick, ref, useId } from 'vue';
import EmptyState from './EmptyState.vue';
import { anggotaById, kaderisasi, niaAnggota } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { formatNumber } from '@/utils/format';
import { namaMateri } from '@/utils/kaderisasi';

const props = defineProps({ programId: { type: String, required: true } });
const prefix = useId();
const assignments = computed(() => kaderisasi.daftarMateri(props.programId));
const participants = computed(() => kaderisasi.daftarPeserta(props.programId).filter((entry) => entry.status === 'OK')
    .map((entry) => ({ entry, member: anggotaById(entry.anggotaId), result: kaderisasi.ringkasanNilai(props.programId, entry.id) })),
);
const editing = ref(null);
const draft = ref({});
const error = ref('');
const editorTitle = ref(null);
const editButtonId = (id) => `${prefix}-${id}-edit`;
const scoreInputId = (assignment, component) => `${prefix}-${assignment}-${component}`;
const labelScore = (score) => score == null ? '—' : formatNumber(score);

async function edit(row) {
    if (editing.value) return;
    const saved = new Map(kaderisasi.nilaiByPeserta(row.entry.id).map((score) => [score.assignmentId, score.components]));
    editing.value = { id: row.entry.id, name: row.member?.nama ?? 'Peserta', gender: row.member?.gender, assignments: [...assignments.value] };
    draft.value = Object.fromEntries(editing.value.assignments.map(({ id, snapshot }) => [id,
        Object.fromEntries(snapshot.components.map(({ key }) => [key, saved.get(id)?.[key] ?? ''])),
    ]));
    error.value = '';
    await nextTick();
    editorTitle.value?.focus();
}

async function cancel() {
    const id = editing.value?.id;
    editing.value = null;
    draft.value = {};
    error.value = '';
    await nextTick();
    if (id) document.getElementById(editButtonId(id))?.focus();
}

function save() {
    if (!editing.value) return;
    const result = kaderisasi.simpanNilai(props.programId, editing.value.id, draft.value);
    error.value = result.error ?? '';
    if (!result.saved) return;
    showToast('Nilai peserta berhasil disimpan.', 'success');
    cancel();
}
</script>

<template>
    <div class="space-y-4">
        <p class="text-xs text-muted">Hanya peserta berstatus Disetujui yang dapat dinilai. Nilai akhir adalah rata-rata setelah seluruh materi memiliki nilai.</p>

        <form v-if="editing" :aria-labelledby="`${prefix}-editor`" class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="save">
            <div>
                <h3 :id="`${prefix}-editor`" ref="editorTitle" tabindex="-1" class="text-sm font-bold">Nilai {{ editing.name }}</h3>
                <p class="mt-1 text-xs text-muted">Isi setiap komponen sesuai rentang. Untuk menghapus nilai satu materi, kosongkan seluruh komponennya.</p>
            </div>
            <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs font-medium text-danger">{{ error }}</p>
            <fieldset v-for="assignment in editing.assignments" :key="assignment.id" class="min-w-0 rounded-xl border border-line bg-surface p-3">
                <legend class="px-1 text-xs font-semibold">{{ assignment.snapshot.kode }} · {{ namaMateri(assignment.snapshot, editing.gender) }}</legend>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div v-for="component in assignment.snapshot.components" :key="component.key">
                        <label :for="scoreInputId(assignment.id, component.key)" class="label">{{ component.label }} <span class="font-normal text-muted">· bobot {{ component.weight }}%</span></label>
                        <input
                            :id="scoreInputId(assignment.id, component.key)"
                            v-model.number="draft[assignment.id][component.key]"
                            type="number"
                            min="0"
                            :max="component.maxScore"
                            step="0.01"
                            inputmode="decimal"
                            class="input min-h-11 font-mono"
                            :aria-describedby="`${scoreInputId(assignment.id, component.key)}-hint`"
                        />
                        <p :id="`${scoreInputId(assignment.id, component.key)}-hint`" class="mt-1 text-[11px] text-muted">Rentang 0–{{ formatNumber(component.maxScore) }}</p>
                    </div>
                </div>
            </fieldset>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" class="btn-secondary min-h-11" @click="cancel">Batal</button>
                <button type="submit" class="btn-primary min-h-11"><i class="ph-light ph-floppy-disk" aria-hidden="true"></i> Simpan Nilai</button>
            </div>
        </form>

        <EmptyState v-if="!participants.length" icon="ph-users-three" title="Belum ada peserta disetujui" description="Klasifikasikan dan setujui pendaftaran dari tab Peserta terlebih dahulu." />
        <div v-else class="overflow-x-auto">
            <table class="tbl" :style="{ minWidth: `${440 + assignments.length * 120}px` }">
                <caption class="sr-only">Nilai per peserta dan materi yang ditugaskan</caption>
                <thead class="bg-elevated/70">
                    <tr>
                        <th scope="col" class="th">Peserta</th>
                        <th v-for="assignment in assignments" :key="assignment.id" scope="col" class="th">
                            {{ assignment.snapshot.nama }}
                            <span class="block font-mono text-[10px] text-muted">{{ assignment.snapshot.kode }}</span>
                        </th>
                        <th scope="col" class="th">Nilai akhir</th>
                        <th scope="col" class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in participants" :key="row.entry.id">
                        <td class="td">
                            <p class="text-sm font-semibold">{{ row.member?.nama ?? 'Akun tidak ditemukan' }}</p>
                            <p class="font-mono text-[11px] text-muted">{{ niaAnggota(row.entry.anggotaId) ?? '—' }}</p>
                        </td>
                        <td v-for="assignment in assignments" :key="assignment.id" class="td font-mono text-xs tabular-nums">{{ labelScore(row.result.byAssignment[assignment.id]) }}</td>
                        <td class="td">
                            <p class="font-mono text-sm font-semibold tabular-nums">{{ labelScore(row.result.final) }}</p>
                            <p v-if="row.result.predicate" class="text-xs font-semibold text-brand">{{ row.result.predicate }}</p>
                            <p class="text-[11px] text-muted">{{ row.result.complete }}/{{ row.result.total }} materi</p>
                        </td>
                        <td class="td text-right">
                            <button :id="editButtonId(row.entry.id)" type="button" class="btn-ghost btn-sm min-h-11 whitespace-nowrap" :aria-label="`Ubah nilai ${row.member?.nama ?? 'peserta'}`" :disabled="!!editing || !row.member" @click="edit(row)">
                                <i class="ph-light ph-pencil-simple" aria-hidden="true"></i>
                                Ubah nilai
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
