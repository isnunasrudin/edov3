<script setup>
import BaseModal from './BaseModal.vue';
import KaderisasiMateriForm from './KaderisasiMateriForm.vue';

defineProps({
    open: { type: Boolean, default: false },
    programId: { type: String, required: true },
});

const emit = defineEmits(['close', 'saved']);

function onSaved(payload) {
    emit('saved', payload);
    emit('close');
}
</script>

<template>
    <BaseModal
        :open="open"
        title="Atur Materi"
        subtitle="Tugaskan materi katalog ke event. Materi yang sudah dinilai tidak dapat dilepas."
        size="xl"
        @close="emit('close')"
    >
        <div v-if="open" class="p-5 sm:p-6">
            <KaderisasiMateriForm :key="programId" :program-id="programId" @saved="onSaved" @cancel="emit('close')" />
        </div>
    </BaseModal>
</template>
