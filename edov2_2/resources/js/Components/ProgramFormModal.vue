<script setup>
import BaseModal from './BaseModal.vue';
import KaderisasiEventForm from './KaderisasiEventForm.vue';

defineProps({ open: { type: Boolean, default: false } });
const emit = defineEmits(['close', 'saved']);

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
            <KaderisasiEventForm @saved="onSaved" />
        </div>
    </BaseModal>
</template>
