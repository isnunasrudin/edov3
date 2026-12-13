<script setup>
import BaseModal from './BaseModal.vue';
import KaderisasiEventForm from './KaderisasiEventForm.vue';

defineProps({
    open: { type: Boolean, default: false },
    // Daftar unit dari server; null berarti form memakai store prototipe.
    serverUnits: { type: Array, default: null },
    error: { type: String, default: '' },
});
const emit = defineEmits(['close', 'saved', 'submit']);

function onSaved(program) {
    emit('saved', program);
    emit('close');
}
</script>

<template>
    <BaseModal
        :open="open"
        title="Buat Event Pengkaderan"
        subtitle="Isi data event, penyelenggara, dan pendaftaran peserta."
        size="xl"
        @close="emit('close')"
    >
        <div v-if="open" class="p-5 sm:p-6">
            <KaderisasiEventForm :server-units="serverUnits" :submit-error="error" @saved="onSaved" @submit="emit('submit', $event)" />
        </div>
    </BaseModal>
</template>
