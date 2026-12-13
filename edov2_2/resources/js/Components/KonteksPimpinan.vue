<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const konteks = computed(() => page.props.context ?? null);
const units = computed(() => konteks.value?.units ?? []);
const aktif = computed(() => units.value.find((unit) => unit.id === konteks.value?.active_organizational_unit_id) ?? null);

function labelRole(role) {
    return role.replaceAll('_', ' ');
}

function pilih(event) {
    const id = event.target.value;

    if (!id) {
        router.delete('/dashboard/konteks', { preserveScroll: true });

        return;
    }

    router.post('/dashboard/konteks', { organizational_unit_id: id }, { preserveScroll: true });
}
</script>

<template>
    <div v-if="units.length" class="rounded-xl border border-line/70 bg-surface/70 p-2.5">
        <label for="konteks-pimpinan" class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">
            Pimpinan aktif
        </label>
        <select
            id="konteks-pimpinan"
            class="input mt-1.5 h-9 text-xs"
            :value="aktif?.id ?? ''"
            @change="pilih"
        >
            <option value="">Pilih pimpinan…</option>
            <option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
        </select>
        <p v-if="aktif" class="mt-1.5 text-[10px] leading-relaxed text-muted">
            Akses: {{ aktif.roles.map(labelRole).join(', ') }}
        </p>
    </div>
    <p v-else class="rounded-xl border border-dashed border-line/70 px-3 py-2 text-[10px] leading-relaxed text-muted">
        Belum ada penugasan role pada akun ini.
    </p>
</template>
