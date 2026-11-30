<script setup>
import AnggotaBiodataForm from './AnggotaBiodataForm.vue';
import BaseModal from './BaseModal.vue';

defineProps({
    open: { type: Boolean, default: false },
});

defineEmits(['close', 'saved']);
</script>

<template>
    <BaseModal
        :open="open"
        title="Tambah Anggota"
        subtitle="Catat biodata. Nomor anggota dan keanggotaan pimpinan dikelola terpisah."
        size="xl"
        @close="$emit('close')"
    >
        <AnggotaBiodataForm class="p-5 sm:p-6" @cancel="$emit('close')" @saved="$emit('saved', $event)" />
    </BaseModal>
</template>
