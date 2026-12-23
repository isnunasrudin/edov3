<script setup>
import { computed, reactive, watch } from 'vue';
import { pascalCase } from '@/utils/normalize';
import { effectiveAllowedLevels, JABATAN_LEVEL_OPTIONS, levelsLabel } from '@/utils/jabatan';

const props = defineProps({
    row: { type: Object, default: null },
    error: { type: String, default: '' },
    categories: { type: Array, required: true },
    types: { type: Array, required: true },
    preset: { type: Object, default: null },
    parentOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['submit', 'cancel']);

const initialLevels = props.row
    ? (Array.isArray(props.row.own_allowed_levels)
        ? [...props.row.own_allowed_levels]
        : effectiveAllowedLevels(props.row))
    : (Array.isArray(props.preset?.allowed_levels) ? [...props.preset.allowed_levels] : []);

const form = reactive({
    organization_code: props.row?.org ?? props.preset?.organization_code ?? 'IPNU',
    parent_id: props.row?.parent_id ?? props.preset?.parent_id ?? '',
    code: props.row?.code ?? '',
    name: props.row?.name ?? '',
    category: props.row?.category ?? props.preset?.category ?? 'Pengurus Harian',
    type: props.row?.type ?? props.preset?.type ?? 'Pengurus',
    allows_multiple_holders: props.row?.multiple ?? props.preset?.multiple ?? false,
    allowed_levels: initialLevels,
    is_active: props.row?.active ?? true,
    sort_order: props.row?.order ?? 10,
    is_default: props.row?.default ?? false,
});

const descendantIds = computed(() => {
    const ids = new Set();
    const selfId = props.row?.id !== undefined && props.row?.id !== null ? String(props.row.id) : null;

    if (!selfId) return ids;

    let changed = true;
    while (changed) {
        changed = false;
        for (const item of props.parentOptions) {
            const id = String(item.id);
            const parentId = item.parent_id !== null && item.parent_id !== undefined ? String(item.parent_id) : null;

            if (parentId !== null && (parentId === selfId || ids.has(parentId)) && !ids.has(id)) {
                ids.add(id);
                changed = true;
            }
        }
    }

    return ids;
});

const availableParents = computed(() => props.parentOptions.filter((item) => (
    item.organization_code === form.organization_code
    && String(item.id) !== String(props.row?.id ?? '')
    && !descendantIds.value.has(String(item.id))
)));

const parentRestrictedLevels = computed(() => {
    const parent = availableParents.value.find((item) => String(item.id) === String(form.parent_id));
    const levels = parent?.allowed_levels;

    return Array.isArray(levels) && levels.length > 0 ? levels : [];
});

watch(() => form.organization_code, () => {
    if (form.parent_id && !availableParents.value.some((item) => String(item.id) === String(form.parent_id))) {
        form.parent_id = '';
    }
});

watch(parentRestrictedLevels, (levels) => {
    if (levels.length === 0) return;

    form.allowed_levels = form.allowed_levels.filter((level) => levels.includes(level));
}, { immediate: true });

watch(() => form.type, (type) => {
    if (type === 'Anggota' && form.allowed_levels.length === 0) {
        form.allowed_levels = ['pk', 'pr'];
    }
});

function kirim() {
    form.name = pascalCase(form.name);
    emit('submit', {
        organization_code: form.organization_code,
        parent_id: form.parent_id || null,
        code: form.code,
        name: form.name,
        category: form.category,
        type: form.type,
        allows_multiple_holders: form.allows_multiple_holders,
        allowed_levels: [...form.allowed_levels],
        is_active: form.is_active,
        sort_order: form.sort_order,
        is_default: form.is_default,
    });
}
</script>

<template>
    <form class="space-y-4 p-5" @submit.prevent="kirim">
        <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label for="jabatan-org" class="label">Banom</label><select id="jabatan-org" v-model="form.organization_code" class="select min-h-11"><option value="IPNU">IPNU</option><option value="IPPNU">IPPNU</option></select></div>
            <div><label for="jabatan-code" class="label">Kode <span class="text-danger">*</span></label><input id="jabatan-code" v-model="form.code" class="input min-h-11 font-mono" maxlength="100" required /></div>
            <div><label for="jabatan-name" class="label">Nama <span class="text-danger">*</span></label><input id="jabatan-name" v-model="form.name" class="input min-h-11" maxlength="100" required @blur="form.name = pascalCase(form.name)" /></div>
            <div><label for="jabatan-category" class="label">Kategori</label><select id="jabatan-category" v-model="form.category" class="select min-h-11"><option v-for="item in categories" :key="item" :value="item">{{ item }}</option></select></div>
            <div><label for="jabatan-type" class="label">Tipe</label><select id="jabatan-type" v-model="form.type" class="select min-h-11"><option v-for="item in types" :key="item" :value="item">{{ item }}</option></select></div>
            <div><label for="jabatan-order" class="label">Urutan</label><input id="jabatan-order" v-model="form.sort_order" type="number" min="1" max="999" class="input min-h-11 font-mono" /></div>
            <div class="sm:col-span-2">
                <label for="jabatan-parent" class="label">Induk jabatan</label>
                <select id="jabatan-parent" v-model="form.parent_id" class="select min-h-11">
                    <option value="">Tanpa induk</option>
                    <option v-for="item in availableParents" :key="item.id" :value="item.id">{{ item.category }} · {{ item.name }} ({{ item.code }})</option>
                </select>
            </div>
        </div>

        <fieldset>
            <legend class="label">
                Berlaku untuk level
                <span v-if="!form.allowed_levels.length" class="font-normal text-muted">
                    · {{ parentRestrictedLevels.length ? `mengikuti induk (${levelsLabel(parentRestrictedLevels)})` : 'semua level' }}
                </span>
            </legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <label
                    v-for="level in JABATAN_LEVEL_OPTIONS"
                    :key="level.value"
                    :class="[
                        'flex min-h-9 items-center gap-2 rounded-lg border border-line px-2 text-xs',
                        parentRestrictedLevels.length && !parentRestrictedLevels.includes(level.value) ? 'cursor-not-allowed opacity-40' : 'cursor-pointer',
                    ]"
                >
                    <input
                        v-model="form.allowed_levels"
                        type="checkbox"
                        :value="level.value"
                        :disabled="parentRestrictedLevels.length > 0 && !parentRestrictedLevels.includes(level.value)"
                        class="h-4 w-4 rounded border-line text-brand disabled:cursor-not-allowed"
                    />
                    <span>{{ level.code }}</span>
                </label>
            </div>
        </fieldset>

        <div class="grid gap-2 sm:grid-cols-2">
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.allows_multiple_holders" type="checkbox" class="h-4 w-4 rounded border-line text-brand" /> Boleh beberapa pemegang</label>
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-line text-brand" /> Aktif</label>
            <label class="flex min-h-11 items-center gap-2 rounded-xl border border-line px-3 text-xs"><input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-line text-brand" :disabled="form.type !== 'Anggota'" /> Jabatan bawaan</label>
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <button type="button" class="btn-secondary min-h-11" @click="$emit('cancel')">Batal</button>
            <button type="submit" class="btn-primary min-h-11">Simpan</button>
        </div>
    </form>
</template>
