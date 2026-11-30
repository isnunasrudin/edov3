<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import OrgBadge from './OrgBadge.vue';
import { dashboard, kaderisasi, pendidikanAnggota, periodeById, ringkasanAnggota } from '@/stores/dashboard';
import { gantiKonteksJabatan, jabatanSaya, pilihanJabatanSaya } from '@/stores/sessionDemo';
import { showToast } from '@/composables/useToast';
import { BAGIAN_PRIBADI } from '@/utils/pribadi';
import { initials } from '@/utils/format';
import { labelPeriode } from '@/utils/pimpinan';
import { kunjungiDenganSplash } from '@/utils/navigationSplash';

const props = defineProps({ anggota: { type: Object, required: true } });
const konteks = ref(null);
onMounted(() => {
    if (window.location.hash === '#konteks-pimpinan') konteks.value?.scrollIntoView();
});
const info = computed(() => ringkasanAnggota(props.anggota));
const links = computed(() => [
    { ...BAGIAN_PRIBADI.pendidikan, value: pendidikanAnggota(props.anggota.id).length, unit: 'riwayat pendidikan' },
    { ...BAGIAN_PRIBADI.pengkaderan, value: kaderisasi.riwayatAnggota(props.anggota.id).length, unit: 'pendaftaran kegiatan' },
    { ...BAGIAN_PRIBADI.keanggotaan, value: dashboard.jabatan.filter((row) => row.anggotaId === props.anggota.id).length, unit: 'rekam keanggotaan' },
    { ...BAGIAN_PRIBADI.kta, value: info.value.nia ? 'Tersedia' : 'Belum ada NIA', unit: 'pratinjau kartu' },
]);

function gunakan(id) {
    if (!gantiKonteksJabatan(id)) {
        showToast('Jabatan tidak lagi tersedia untuk sesi ini.', 'error');
        return;
    }
    kunjungiDenganSplash('/dashboard');
}

function lepasKonteks() {
    if (gantiKonteksJabatan('')) showToast('Konteks Pimpinan dilepas. Akun pribadi tetap sama.', 'info');
}
</script>

<template>
    <div class="mt-6 space-y-5">
        <section class="card cover-gradient overflow-hidden p-5 text-white sm:p-7" aria-label="Identitas pribadi">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-lg font-bold ring-1 ring-white/15" aria-hidden="true">
                        <img v-if="anggota.picture" :src="anggota.picture" alt="" class="size-full object-cover" />
                        <span v-else>{{ initials(anggota.nama) }}</span>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-white/70">Akun saya</p>
                        <h3 class="mt-0.5 break-words text-xl font-semibold sm:text-2xl">{{ anggota.nama }}</h3>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-white/80">
                            <OrgBadge v-if="info.banom" :org="info.banom" />
                            <span>{{ info.nia ? `NIA ${info.nia}` : 'Belum memiliki NIA' }}</span>
                        </div>
                    </div>
                </div>
                <Link :href="BAGIAN_PRIBADI.profil.href" class="btn-secondary btn-sm min-h-10"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i> Lengkapi Profil</Link>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan data saya">
            <Link v-for="link in links" :key="link.href" :href="link.href" class="card min-w-0 p-4 hover:bg-elevated/70">
                <span class="flex items-center gap-2 text-xs font-semibold text-muted"><i :class="['ph-light text-base text-brand', link.icon]" aria-hidden="true"></i>{{ link.label }}</span>
                <span class="mt-2 block text-base font-bold">{{ link.value }}</span>
                <span class="mt-0.5 block text-[11px] text-muted">{{ link.unit }}</span>
            </Link>
        </section>

        <section id="konteks-pimpinan" ref="konteks" class="card scroll-mt-24 p-5 sm:p-6" aria-labelledby="judul-konteks-pimpinan">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 id="judul-konteks-pimpinan" class="text-sm font-bold">Pilih Pimpinan</h3>
                    <p class="mt-1 text-xs text-muted">Gunakan salah satu jabatan aktif Anda untuk membuka Ruang Pimpinan. Ini bukan impersonasi atau pemberian hak akses server.</p>
                </div>
                <button v-if="jabatanSaya" type="button" class="btn-ghost btn-sm min-h-10" @click="lepasKonteks">Lepas konteks aktif</button>
            </div>
            <ul v-if="pilihanJabatanSaya.length" class="mt-4 space-y-2">
                <li v-for="entry in pilihanJabatanSaya" :key="entry.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line px-3 py-2.5">
                    <div>
                        <p class="text-sm font-semibold">{{ entry.pimpinan.nama }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ entry.role.nama }} · {{ labelPeriode(periodeById(entry.periodeId)) }}</p>
                    </div>
                    <button type="button" class="btn-secondary btn-sm min-h-10" :aria-label="`Buka ruang kerja ${entry.pimpinan.nama} sebagai ${entry.role.nama}`" @click="gunakan(entry.id)">
                        {{ jabatanSaya?.id === entry.id ? 'Buka Ruang Pimpinan' : 'Gunakan Jabatan' }}
                    </button>
                </li>
            </ul>
            <p v-else class="mt-4 rounded-xl bg-elevated p-3 text-xs text-muted">Belum ada jabatan aktif. Cek statusnya di <Link :href="BAGIAN_PRIBADI.keanggotaan.href" class="font-semibold text-brand underline">Keanggotaan Saya</Link>.</p>
        </section>
    </div>
</template>
