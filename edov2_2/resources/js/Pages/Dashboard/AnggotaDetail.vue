<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AnggotaProfilServer from '@/Components/AnggotaProfilServer.vue';
import { Link } from '@inertiajs/vue3';

defineOptions({ layout: AppLayout, inheritAttrs: false });

defineProps({
    id: { type: String, default: null },
    profile: { type: Object, default: null },
});
</script>

<template>
    <Head :title="profile ? `${profile.name} · EDO v2` : 'Detail Anggota · EDO v2'" />
    <AnggotaProfilServer v-if="profile" :profile="profile" />
    <div v-else class="card p-10 text-center">
        <EmptyState icon="ph-user-circle" title="Anggota tidak ditemukan" description="Data anggota mungkin sudah dihapus atau bukan ID server." />
        <Link href="/dashboard/anggota" class="btn-primary mt-5">Kembali ke daftar anggota</Link>
    </div>
</template>
