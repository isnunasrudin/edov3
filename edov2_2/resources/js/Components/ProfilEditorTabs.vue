<script setup>
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import ProfilFormFields from './ProfilFormFields.vue';
import ProfilKontakForm from './ProfilKontakForm.vue';
import PendidikanEditor from './PendidikanEditor.vue';
import { showToast } from '@/composables/useToast';

const props = defineProps({ profile: { type: Object, required: true } });

const tabs = [
    { key: 'biodata', label: 'Biodata', icon: 'ph-user' },
    { key: 'kontak', label: 'Kontak', icon: 'ph-address-book' },
    { key: 'pendidikan', label: 'Pendidikan', icon: 'ph-graduation-cap' },
];
const page = usePage();
const tab = ref(new URL(page.url, 'http://localhost').searchParams.get('tab') === 'pendidikan' ? 'pendidikan' : 'biodata');
const formKey = ref(0);

watch(() => page.url, (url) => {
    if (new URL(url, 'http://localhost').searchParams.get('tab') === 'pendidikan') {
        tab.value = 'pendidikan';
    }
});
const error = ref('');

watch(() => props.profile, () => {
    formKey.value++;
    error.value = '';
}, { deep: true });

function gantiTab(key) {
    tab.value = key;
    error.value = '';
}

function simpan(payload) {
    const url = tab.value === 'biodata' ? '/me/profil' : '/me/kontak';

    error.value = '';

    router.patch(url, payload, {
        preserveScroll: true,
        onSuccess: () => {
            showToast(tab.value === 'biodata' ? 'Biodata disimpan.' : 'Kontak disimpan.');
        },
        onError: (errors) => {
            error.value = errors.name
                ?? errors.gender
                ?? errors.national_id
                ?? errors.birth_place
                ?? errors.neighborhood_unit_code
                ?? errors.community_unit_code
                ?? errors.hamlet
                ?? errors.occupation
                ?? errors.hobbies
                ?? errors.email
                ?? errors.whatsapp
                ?? 'Data gagal disimpan.';
        },
    });
}

function batal() {
    formKey.value++;
    error.value = '';
}
</script>

<template>
    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="flex flex-wrap gap-1" role="tablist" aria-label="Bagian profil">
                <button
                    v-for="item in tabs"
                    :key="item.key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === item.key"
                    :class="['inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition', tab === item.key ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-elevated hover:text-ink']"
                    @click="gantiTab(item.key)"
                >
                    <i :class="['ph-light text-base', item.icon]" aria-hidden="true"></i>
                    {{ item.label }}
                </button>
            </div>
            <p class="text-[11px] text-muted">Perubahan langsung disimpan ke profil server.</p>
        </div>

        <PendidikanEditor v-if="tab === 'pendidikan'" :profile="profile" />
        <ProfilFormFields
            v-else-if="tab === 'biodata'"
            :key="`biodata-${formKey}`"
            type="biodata"
            :profile="profile"
            domisili-popup
            :error="error"
            @submit="simpan"
            @cancel="batal"
        />
        <ProfilKontakForm
            v-else
            :key="`kontak-${formKey}`"
            :profile="profile"
            :endpoint="profile.is_self ? '/me/kontak' : `/sh3d0w/anggota/${profile.id}/kontak`"
        />
    </section>
</template>
