<script setup>
import { computed, reactive, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SearchSelect from './SearchSelect.vue';
import {
    anggotaById,
    dashboard,
    jenisJabatanById,
    periodeAktif,
    periodeById,
    periodePimpinan,
    pimpinanById,
    ringkasanAnggota,
    simpanKeanggotaan,
} from '@/stores/dashboard';
import { banomFromGender } from '@/utils/anggota';
import { bisaAnggotaBiasa, deskripsiPeriode, labelPeriode, labelStatusKeanggotaan } from '@/utils/pimpinan';

const props = defineProps({
    open: { type: Boolean, default: false },
    item: { type: Object, default: null },
    pimpinanId: { type: String, default: '' },
    periodeId: { type: String, default: '' },
    anggotaId: { type: String, default: '' },
    mandiri: { type: Boolean, default: false },
});
const emit = defineEmits(['close', 'saved']);
const form = reactive({ anggotaId: null, pimpinanId: null, periodeId: null, roleId: null, isAnggota: false });
const errors = ref({});

const anggota = computed(() => anggotaById(form.anggotaId));
const pimpinan = computed(() => pimpinanById(form.pimpinanId));
const periode = computed(() => periodeById(form.periodeId));
const fixedAnggota = computed(() => !!(props.item || props.anggotaId));
const fixedPimpinan = computed(() => !!(props.item || props.pimpinanId));
const fixedPeriode = computed(() => !!(props.item || props.periodeId));
const allowAnggota = computed(() => bisaAnggotaBiasa(pimpinan.value));

function memberDescription(member) {
    const { banom, nia, kecamatan } = ringkasanAnggota(member);
    return [banom, nia ?? 'Belum ada NIA', kecamatan?.nama].filter(Boolean).join(' · ');
}

const anggotaOptions = computed(() => dashboard.anggota
    .filter((row) => !pimpinan.value || banomFromGender(row.gender) === pimpinan.value.org)
    .map((row) => ({ value: row.id, label: row.nama, description: memberDescription(row) })));
const pimpinanOptions = computed(() => {
    const banom = banomFromGender(anggota.value?.gender);
    return dashboard.pimpinan.filter((row) => !banom || row.org === banom)
        .map((row) => ({ value: row.id, label: row.nama, description: row.region }));
});
const periodeOptions = computed(() => form.pimpinanId ? periodePimpinan(form.pimpinanId).map((row) => ({
    value: row.id,
    label: labelPeriode(row),
    description: deskripsiPeriode(row),
})) : []);
const roles = computed(() => dashboard.jenisJabatan
    .filter((row) => row.org === pimpinan.value?.org && (row.aktif || row.id === props.item?.roleId))
    .filter((row) => allowAnggota.value || (row.tipe !== 'Anggota' && !row.hanyaPrPk))
    .filter((row) => row.tipe === (form.isAnggota ? 'Anggota' : 'Pengurus'))
    .sort((a, b) => a.urutan - b.urutan || a.nama.localeCompare(b.nama, 'id')));
const roleOptions = computed(() => roles.value.map((row) => ({
    value: row.id,
    label: row.nama,
    description: `${row.grup} · ${row.kode}${row.aktif ? '' : ' · Non-aktif'}`,
})));

function preferredPeriod(id) {
    if (!id) return null;
    return (periodeAktif(id) ?? periodePimpinan(id)[0])?.id ?? null;
}

watch(() => props.open, (open) => {
    if (!open) return;
    const id = props.item?.pimpinanId ?? (props.pimpinanId || null);
    const role = jenisJabatanById(props.item?.roleId);
    Object.assign(form, {
        anggotaId: props.item?.anggotaId ?? (props.anggotaId || null),
        pimpinanId: id,
        periodeId: props.item?.periodeId ?? (props.periodeId || preferredPeriod(id)),
        roleId: role?.id ?? null,
        isAnggota: role?.tipe === 'Anggota',
    });
    errors.value = {};
});

function selectPimpinan(id) {
    form.pimpinanId = id;
    form.periodeId = preferredPeriod(id);
    form.roleId = null;
    form.isAnggota = false;
    errors.value = {};
}

function setAnggota(value) {
    form.isAnggota = value;
    form.roleId = value ? roles.value.find((row) => row.default)?.id ?? null : null;
    delete errors.value.roleId;
}

function submit() {
    const result = simpanKeanggotaan(form, props.item?.id ?? null);
    errors.value = result.errors ?? {};
    if (!result.keanggotaan) return;

    emit('saved', { item: result.keanggotaan, mode: props.item ? 'updated' : 'attached' });
    emit('close');
}
</script>

<template>
    <BaseModal
        :open="open"
        :title="mandiri ? 'Ajukan Keanggotaan' : item ? 'Ubah Jabatan' : 'Tambah Keanggotaan'"
        :subtitle="mandiri ? 'Ajukan keanggotaan untuk akun sendiri. Persetujuan tetap dilakukan oleh pengurus.' : item ? 'Untuk pindah periode, gunakan aksi pada detail pimpinan.' : 'Tautkan satu anggota ke pimpinan dan masa khidmat/bakti tertentu.'"
        @close="$emit('close')"
    >
        <form class="space-y-4 p-5" novalidate @submit.prevent="submit">
            <p v-if="errors.form" class="rounded-xl bg-danger-soft p-3 text-xs text-danger" role="alert">{{ errors.form }}</p>

            <div v-if="fixedAnggota" class="rounded-xl bg-elevated/60 p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Anggota</p>
                <p class="font-semibold">{{ anggota?.nama ?? '—' }}</p>
                <p v-if="anggota" class="text-xs text-muted">{{ memberDescription(anggota) }}</p>
                <p v-if="errors.anggotaId" class="text-xs text-danger">{{ errors.anggotaId }}</p>
            </div>
            <SearchSelect v-else id="keanggotaan-anggota" v-model="form.anggotaId" label="Anggota" :options="anggotaOptions" :error="errors.anggotaId" required placeholder="Pilih anggota" search-placeholder="Cari nama atau NIA…" />

            <div v-if="fixedPimpinan" class="rounded-xl bg-elevated/60 p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pimpinan</p>
                <p class="font-semibold">{{ pimpinan?.nama ?? '—' }}</p>
                <p v-if="errors.pimpinanId" class="text-xs text-danger">{{ errors.pimpinanId }}</p>
            </div>
            <SearchSelect v-else id="keanggotaan-pimpinan" :model-value="form.pimpinanId" label="Pimpinan" :options="pimpinanOptions" :error="errors.pimpinanId" required placeholder="Pilih pimpinan" search-placeholder="Cari pimpinan…" @update:model-value="selectPimpinan" />

            <div v-if="fixedPeriode" class="rounded-xl bg-elevated/60 p-3">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Masa khidmat/bakti</p>
                <p class="font-semibold">{{ labelPeriode(periode) }}</p>
                <p v-if="periode" class="text-xs text-muted">{{ deskripsiPeriode(periode) }}</p>
                <p v-if="errors.periodeId" class="text-xs text-danger">{{ errors.periodeId }}</p>
            </div>
            <SearchSelect v-else id="keanggotaan-periode" v-model="form.periodeId" label="Masa khidmat/bakti" :options="periodeOptions" :error="errors.periodeId" :disabled="!form.pimpinanId" required placeholder="Pilih periode" search-placeholder="Cari periode…" />
            <p v-if="pimpinan && !periodeOptions.length" class="rounded-xl bg-accent-soft p-3 text-xs text-accent">Pimpinan ini belum memiliki periode. {{ mandiri ? 'Hubungi pengurus sebelum mengajukan keanggotaan.' : 'Tambahkan periode di detail pimpinan terlebih dahulu.' }}</p>

            <label v-if="allowAnggota" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-elevated/40 p-3">
                <input type="checkbox" :checked="form.isAnggota" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line text-brand" @change="setAnggota($event.target.checked)" />
                <span><span class="block text-sm font-semibold">Sebagai anggota</span><span class="block text-xs text-muted">Khusus PR dan PK, tanpa jabatan pengurus.</span></span>
            </label>
            <SearchSelect id="keanggotaan-jabatan" v-model="form.roleId" :label="form.isAnggota ? 'Jenis anggota' : 'Jabatan pengurus'" :options="roleOptions" :error="errors.roleId" :disabled="!form.pimpinanId" required placeholder="Pilih jabatan" search-placeholder="Cari nama atau kode jabatan…" />

            <p class="rounded-xl bg-brand-soft p-3 text-xs text-brand">
                {{ item ? `Status tetap: ${labelStatusKeanggotaan(item.status)}.` : 'Pengajuan baru menunggu konfirmasi. Persetujuan dilakukan dari detail pimpinan.' }}
            </p>
            <div class="flex justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary min-h-11" @click="$emit('close')">Batal</button>
                <button type="submit" class="btn-primary min-h-11" :disabled="!!pimpinan && !periodeOptions.length">{{ item ? 'Simpan Jabatan' : 'Simpan Pengajuan' }}</button>
            </div>
        </form>
    </BaseModal>
</template>
