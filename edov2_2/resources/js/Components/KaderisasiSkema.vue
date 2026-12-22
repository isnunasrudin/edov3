<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { showToast } from '@/composables/useToast';
import { pascalCase } from '@/utils/normalize';

const props = defineProps({
    trainingTypes: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const formalTypes = computed(() => props.trainingTypes.filter((row) => row.type === 'FORMAL'));
const selectedCode = ref(formalTypes.value[0]?.code ?? '');
const selected = computed(() => formalTypes.value.find((row) => row.code === selectedCode.value) ?? null);

const components = ref([]);
const bands = ref([]);
const componentError = ref('');
const bandError = ref('');

function sync() {
    components.value = (selected.value?.components ?? []).map((row) => ({ ...row }));
    bands.value = (selected.value?.bands ?? []).map((row) => ({ ...row }));
    componentError.value = '';
    bandError.value = '';
}

watch(selected, sync, { immediate: true });
watch(() => props.trainingTypes, sync);

const totalWeight = computed(() => components.value.reduce((sum, row) => sum + Number(row.weight || 0), 0));

function addComponent() {
    components.value.push({ key: '', label: '', weight: 25, maxScore: 100 });
}

function removeComponent(index) {
    components.value.splice(index, 1);
}

function saveComponents() {
    componentError.value = '';
    router.put(`/sh3d0w/kaderisasi/pengaturan/skema/${selectedCode.value}`, {
        components: components.value.map((row) => ({
            key: row.key.trim(),
            label: pascalCase(row.label),
            weight: Number(row.weight),
            maxScore: Number(row.maxScore),
        })),
    }, {
        preserveScroll: true,
        onSuccess: () => showToast('Skema penilaian disimpan.'),
        onError: (errors) => { componentError.value = errors.components ?? 'Skema gagal disimpan.'; },
    });
}

function addBand() {
    bands.value.push({ minimum_score: 0, maximum_score: 0, name: '' });
}

function removeBand(index) {
    bands.value.splice(index, 1);
}

function saveBands() {
    bandError.value = '';
    router.put(`/sh3d0w/kaderisasi/pengaturan/predikat/${selectedCode.value}`, {
        bands: bands.value.map((row) => ({
            minimum_score: Number(row.minimum_score),
            maximum_score: Number(row.maximum_score),
            name: pascalCase(row.name),
        })),
    }, {
        preserveScroll: true,
        onSuccess: () => showToast('Rentang predikat disimpan.'),
        onError: (errors) => { bandError.value = errors.bands ?? 'Rentang gagal disimpan.'; },
    });
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="w-full sm:max-w-sm">
                <label for="skema-jenjang" class="label">Jenis pengkaderan</label>
                <select id="skema-jenjang" v-model="selectedCode" class="select min-h-11">
                    <option v-for="type in formalTypes" :key="type.code" :value="type.code">{{ type.code }} — {{ type.name }}</option>
                </select>
            </div>
            <p v-if="!canManage" class="text-xs text-info">Akun ini hanya dapat melihat pengaturan.</p>
        </div>

        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="saveComponents">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold">Komponen penilaian</h3>
                    <p class="mt-1 text-xs text-muted">Total bobot harus 100%. Skema materi khusus (jika ada) tetap tersimpan.</p>
                </div>
                <button v-if="canManage" type="button" class="btn-ghost btn-sm min-h-10" @click="addComponent"><i class="ph-light ph-plus" aria-hidden="true"></i> Komponen</button>
            </div>
            <p v-if="componentError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ componentError }}</p>
            <div v-if="components.length" class="overflow-x-auto">
                <table class="tbl min-w-[560px]">
                    <thead class="bg-elevated/70">
                        <tr><th class="th">Key</th><th class="th">Label</th><th class="th">Bobot %</th><th class="th">Maks</th><th class="th text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="(row, index) in components" :key="index">
                            <td class="td"><input v-model="row.key" :disabled="!canManage" class="input h-9 w-28 font-mono text-xs" maxlength="64" aria-label="Key komponen" /></td>
                            <td class="td"><input v-model="row.label" :disabled="!canManage" class="input h-9 min-w-32 text-xs" maxlength="255" aria-label="Label komponen" /></td>
                            <td class="td"><input v-model="row.weight" :disabled="!canManage" type="number" min="0" max="100" step="0.01" class="input h-9 w-20 font-mono text-xs" aria-label="Bobot" /></td>
                            <td class="td"><input v-model="row.maxScore" :disabled="!canManage" type="number" min="1" step="0.01" class="input h-9 w-20 font-mono text-xs" aria-label="Nilai maksimum" /></td>
                            <td class="td text-right">
                                <button v-if="canManage" type="button" class="icon-btn-sm h-11 w-11 hover:text-danger" aria-label="Hapus komponen" @click="removeComponent(index)"><i class="ph-light ph-x" aria-hidden="true"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-xs text-muted">Belum ada komponen untuk jenis ini.</p>
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-4">
                <p class="text-xs" :class="Math.abs(totalWeight - 100) > 0.01 ? 'text-danger' : 'text-muted'">Total bobot: {{ totalWeight }}%</p>
                <button v-if="canManage" type="submit" class="btn-primary min-h-10">Simpan Skema</button>
            </div>
        </form>

        <form class="space-y-4 rounded-xl border border-line bg-elevated/40 p-4 sm:p-5" @submit.prevent="saveBands">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold">Rentang predikat</h3>
                    <p class="mt-1 text-xs text-muted">Berlaku untuk event baru; event lama memakai tombol Hitung Ulang.</p>
                </div>
                <button v-if="canManage" type="button" class="btn-ghost btn-sm min-h-10" @click="addBand"><i class="ph-light ph-plus" aria-hidden="true"></i> Rentang</button>
            </div>
            <p v-if="bandError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ bandError }}</p>
            <div v-if="bands.length" class="space-y-2">
                <div v-for="(row, index) in bands" :key="index" class="grid gap-2 sm:grid-cols-[7rem_7rem_1fr_auto]">
                    <input v-model="row.minimum_score" :disabled="!canManage" type="number" min="0" max="100" step="0.01" class="input min-h-10 font-mono text-xs" aria-label="Nilai minimum" />
                    <input v-model="row.maximum_score" :disabled="!canManage" type="number" min="0" max="100" step="0.01" class="input min-h-10 font-mono text-xs" aria-label="Nilai maksimum" />
                    <input v-model="row.name" :disabled="!canManage" class="input min-h-10 text-xs" maxlength="120" placeholder="Predikat" aria-label="Nama predikat" />
                    <button v-if="canManage" type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" aria-label="Hapus rentang" @click="removeBand(index)"><i class="ph-light ph-x" aria-hidden="true"></i></button>
                </div>
            </div>
            <p v-else class="text-xs text-muted">Belum ada rentang predikat untuk jenis ini.</p>
            <div class="flex justify-end border-t border-line pt-4">
                <button v-if="canManage" type="submit" class="btn-primary min-h-10">Simpan Predikat</button>
            </div>
        </form>
    </div>
</template>
