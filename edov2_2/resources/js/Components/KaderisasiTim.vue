<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import SearchSelect from './SearchSelect.vue';
import { showToast } from '@/composables/useToast';

const props = defineProps({
    eventId: { type: String, required: true },
    staff: { type: Array, default: () => [] },
    memberOptions: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const trainerIds = ref([]);
const responsibleId = ref(null);
const error = ref('');
const saving = ref(false);

const options = computed(() => props.memberOptions.map((row) => ({ value: row.id, label: row.name })));
const trainerOptions = computed(() => options.value.filter((row) => !trainerIds.value.includes(row.value)));

function syncStaff() {
    trainerIds.value = props.staff.filter((row) => row.role === 'TRAINER').map((row) => row.member_id);
    responsibleId.value = props.staff.find((row) => row.role === 'RESPONSIBLE')?.member_id ?? null;
}

watch(() => props.staff, syncStaff, { immediate: true });

function addTrainer(id) {
    if (id && !trainerIds.value.includes(id)) trainerIds.value.push(id);
}

function namaAnggota(id) {
    return props.memberOptions.find((row) => row.id === id)?.name ?? id;
}

function simpan() {
    if (!props.canManage) return;

    error.value = '';
    saving.value = true;

    router.put(`/dashboard/kaderisasi/${props.eventId}/tim`, {
        trainer_ids: [...trainerIds.value],
        responsible_id: responsibleId.value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            saving.value = false;
            showToast('Tim pengkaderan disimpan.');
        },
        onError: (errors) => {
            saving.value = false;
            error.value = errors.responsible_id ?? errors.trainer_ids ?? errors.form ?? 'Tim gagal disimpan.';
        },
    });
}
</script>

<template>
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-bold">Pengaturan Event</h2>
            <p class="mt-1 text-xs text-muted">Tim hanya berlaku untuk event ini. Penugasan tidak memberikan hak akses.</p>
        </div>

        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="simpan">
            <div>
                <h3 class="text-sm font-semibold">Tim Pengkaderan</h3>
                <p class="mt-1 text-xs text-muted">Pilih beberapa instruktur/pelatih dan paling banyak satu penanggung jawab.</p>
            </div>
            <p v-if="error" role="alert" class="rounded-lg bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <SearchSelect id="tim-trainer" :model-value="null" label="Instruktur / Pelatih" :options="trainerOptions" :clearable="false" placeholder="Tambahkan instruktur/pelatih" :disabled="!canManage" @update:model-value="addTrainer" />
                    <ul v-if="trainerIds.length" class="mt-2 space-y-2" aria-label="Instruktur dan pelatih terpilih">
                        <li v-for="id in trainerIds" :key="id" class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface pl-3 text-xs">
                            {{ namaAnggota(id) }}
                            <button v-if="canManage" type="button" class="icon-btn-sm h-11 w-11 shrink-0 hover:text-danger" :aria-label="`Lepas ${namaAnggota(id)}`" @click="trainerIds = trainerIds.filter((key) => key !== id)">
                                <i class="ph-light ph-x" aria-hidden="true"></i>
                            </button>
                        </li>
                    </ul>
                </div>
                <SearchSelect id="tim-responsible" v-model="responsibleId" label="Penanggung Jawab" :options="options" placeholder="Pilih penanggung jawab" :disabled="!canManage" />
            </div>
            <div class="flex justify-end">
                <button v-if="canManage" type="submit" class="btn-primary min-h-11" :disabled="saving">Simpan Tim</button>
            </div>
        </form>
    </div>
</template>
