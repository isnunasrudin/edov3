<script setup>
import { computed, ref, useId } from 'vue';
import SearchSelect from './SearchSelect.vue';
import { anggotaById, dashboard, kaderisasi, niaAnggota } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';

const props = defineProps({ programId: { type: String, required: true } });
const prefix = useId();
const field = (key) => `${prefix}-${key}`;

const initialStaff = kaderisasi.daftarTim(props.programId);
const trainerIds = ref(initialStaff.filter((row) => row.role === 'trainer').map((row) => row.anggotaId));
const responsibleId = ref(initialStaff.find((row) => row.role === 'responsible')?.anggotaId ?? null);
const staffError = ref('');
const options = computed(() => dashboard.anggota.map((row) => ({ value: row.id, label: row.nama, description: niaAnggota(row.id) ?? '' })));
const trainerOptions = computed(() => options.value.filter((row) => !trainerIds.value.includes(row.value)));

function addTrainer(id) {
    if (id && !trainerIds.value.includes(id)) trainerIds.value.push(id);
}

function saveStaff() {
    const result = kaderisasi.simpanTim(props.programId, { trainerIds: trainerIds.value, responsibleId: responsibleId.value });
    staffError.value = result.error ?? '';
    if (result.saved) showToast('Tim pengkaderan disimpan.');
}
</script>

<template>
    <div class="space-y-5">
        <div>
            <h2 class="text-sm font-bold">Pengaturan Event</h2>
            <p class="mt-1 text-xs text-muted">Tim hanya berlaku untuk event ini. Penugasan tidak memberikan hak akses di prototipe.</p>
        </div>
        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="saveStaff">
            <div>
                <h3 class="text-sm font-semibold">Tim Pengkaderan</h3>
                <p class="mt-1 text-xs text-muted">Pilih beberapa instruktur/pelatih dan paling banyak satu penanggung jawab.</p>
            </div>
            <div v-if="staffError" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ staffError }}</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <SearchSelect :id="field('trainer')" :model-value="null" label="Instruktur / Pelatih" :options="trainerOptions" :clearable="false" placeholder="Tambahkan instruktur/pelatih" @update:model-value="addTrainer" />
                    <ul v-if="trainerIds.length" class="mt-2 space-y-2" aria-label="Instruktur dan pelatih terpilih">
                        <li v-for="id in trainerIds" :key="id" class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface pl-3 text-xs">
                            {{ anggotaById(id)?.nama ?? 'Akun tidak ditemukan' }}
                            <button type="button" class="icon-btn-sm h-11 w-11 shrink-0" :aria-label="`Lepas ${anggotaById(id)?.nama ?? 'instruktur'}`" @click="trainerIds = trainerIds.filter((key) => key !== id)"><i class="ph-light ph-x" aria-hidden="true"></i></button>
                        </li>
                    </ul>
                </div>
                <SearchSelect :id="field('responsible')" v-model="responsibleId" label="Penanggung Jawab" :options="options" placeholder="Pilih penanggung jawab" />
            </div>
            <div class="flex justify-end"><button type="submit" class="btn-primary min-h-11">Simpan Tim</button></div>
        </form>
    </div>
</template>
