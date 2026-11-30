import { computed, shallowRef } from 'vue';
import { anggotaById, dashboard, jenisJabatanById, periodeAktif, pimpinanById } from './dashboard';

// Akun contoh untuk akses langsung ke dashboard demo. Bukan sesi autentikasi server.
const DEFAULT_ACCOUNT = 'a1';
const activeId = shallowRef(DEFAULT_ACCOUNT);
const sudahMasuk = shallowRef(false);
const roleContextId = shallowRef('');
let lastId = DEFAULT_ACCOUNT;

export const anggotaSaya = computed(() => anggotaById(activeId.value));
export const akunMasukDemo = computed(() => sudahMasuk.value ? anggotaSaya.value : null);
// Akun contoh berperan sebagai admin template hanya setelah masuk ke sesi demo.
export const adminTemplateSuratDemo = computed(() => akunMasukDemo.value?.id === DEFAULT_ACCOUNT);
export const pilihanJabatanSaya = computed(() => anggotaSaya.value ? dashboard.jabatan
    .filter((row) => row.anggotaId === anggotaSaya.value.id && row.status === 'OK' && periodeAktif(row.pimpinanId)?.id === row.periodeId)
    .map((row) => ({ id: row.id, periodeId: row.periodeId, role: jenisJabatanById(row.roleId), pimpinan: pimpinanById(row.pimpinanId) }))
    .filter((row) => row.role && row.pimpinan) : []);
export const jabatanSaya = computed(() => pilihanJabatanSaya.value.find((row) => row.id === roleContextId.value) ?? null);

export function masukDemo(id = anggotaById(lastId) ? lastId : DEFAULT_ACCOUNT) {
    const member = anggotaById(id);
    if (!member) return false;
    if (activeId.value !== id) roleContextId.value = '';
    activeId.value = id;
    sudahMasuk.value = true;
    lastId = id;
    return true;
}

export function masukAdminTemplateDemo() {
    return !akunMasukDemo.value && masukDemo(DEFAULT_ACCOUNT);
}

export function keluarDemo() {
    sudahMasuk.value = false;
    activeId.value = null;
    roleContextId.value = '';
}

export function gantiKonteksJabatan(id) {
    if (id && !pilihanJabatanSaya.value.some((row) => row.id === id)) return false;
    roleContextId.value = id;
    return true;
}
