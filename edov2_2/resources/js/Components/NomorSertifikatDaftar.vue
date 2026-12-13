<script setup>
import { computed, ref } from 'vue';
import KaderisasiSertifikat from './KaderisasiSertifikat.vue';

const props = defineProps({
    events: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const selectedId = ref(props.events[0]?.id ?? '');
const selected = computed(() => props.events.find((row) => row.id === selectedId.value) ?? null);
const accepted = computed(() => (selected.value?.participants ?? []).filter((row) => row.status === 'OK'));
const numbered = computed(() => accepted.value.filter((row) => row.certificate).length);
</script>

<template>
    <div class="mt-5 space-y-4">
        <div class="card p-4 sm:p-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="w-full sm:max-w-md">
                    <label for="sertifikat-event" class="label">Kegiatan</label>
                    <select id="sertifikat-event" v-model="selectedId" class="select min-h-11">
                        <option v-for="row in events" :key="row.id" :value="row.id">{{ row.code }} · {{ row.start_date }} · {{ row.location }}</option>
                    </select>
                </div>
                <p class="text-xs text-muted">{{ accepted.length }} peserta disetujui · {{ numbered }} bernomor</p>
            </div>
            <p v-if="!events.length" class="mt-3 rounded-xl bg-info-soft p-3 text-xs text-info">Belum ada kegiatan dengan peserta disetujui.</p>
        </div>

        <div v-if="selected" class="card p-4 sm:p-5">
            <KaderisasiSertifikat :key="selected.id" :event-id="selected.id" :participants="selected.participants" :banoms="selected.banoms" :can-manage="canManage" />
        </div>
    </div>
</template>
