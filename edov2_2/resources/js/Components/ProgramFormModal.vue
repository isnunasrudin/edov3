<script setup>
import BaseModal from './BaseModal.vue';
import KaderisasiEventForm from './KaderisasiEventForm.vue';

defineProps({
    open: { type: Boolean, default: false },
    units: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});
const emit = defineEmits(['close', 'submit']);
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
            <KaderisasiEventForm :units="units" :submit-error="error" @submit="emit('submit', $event)" />
        </div>
    </BaseModal>
</template>
