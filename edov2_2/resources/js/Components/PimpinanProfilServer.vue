<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import LevelBadge from './LevelBadge.vue';
import OrgBadge from './OrgBadge.vue';
import StatusBadge from './StatusBadge.vue';
import Pagination from './Pagination.vue';
import { formatDate } from '@/utils/format';

const props = defineProps({ unit: { type: Object, required: true } });

const tab = ref('profil');
const tabs = [
    { key: 'profil', label: 'Profil' },
    { key: 'periode', label: 'Periode' },
    { key: 'keanggotaan', label: 'Keanggotaan' },
    { key: 'pengkaderan', label: 'Pengkaderan' },
];

const membershipPage = ref(1);
const eventPage = ref(1);
const pageSize = 8;

const memberships = computed(() => props.unit.memberships);
const membershipPages = computed(() => Math.max(1, Math.ceil(memberships.value.length / pageSize)));
const membershipRows = computed(() => memberships.value.slice((membershipPage.value - 1) * pageSize, membershipPage.value * pageSize));
const events = computed(() => props.unit.events);
const eventPages = computed(() => Math.max(1, Math.ceil(events.value.length / pageSize)));
const eventRows = computed(() => events.value.slice((eventPage.value - 1) * pageSize, eventPage.value * pageSize));

watch(membershipPages, (value) => { if (membershipPage.value > value) membershipPage.value = value; });
watch(eventPages, (value) => { if (eventPage.value > value) eventPage.value = value; });
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/dashboard/pimpinan" class="btn-ghost btn-sm min-h-11"><i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i> Kembali</Link>
            <span class="text-xs text-muted">Detail pimpinan</span>
        </div>

        <section class="card cover-gradient mt-4 overflow-hidden p-6 text-white sm:p-8">
            <div class="flex flex-wrap items-center gap-3">
                <LevelBadge :level="unit.level" />
                <OrgBadge :org="unit.org" />
            </div>
            <h1 class="mt-3 break-words text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ unit.name }}</h1>
            <p class="mt-1 text-xs text-white/75">{{ unit.region ?? 'Wilayah belum diisi' }}<span v-if="unit.parent"> · Induk {{ unit.parent }}</span></p>
        </section>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-wrap gap-1 border-b border-line px-3 py-2">
                <button v-for="item in tabs" :key="item.key" :class="['rounded-lg px-3 py-2 text-xs font-semibold transition', tab === item.key ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-elevated']" :aria-pressed="tab === item.key" @click="tab = item.key">{{ item.label }}</button>
            </div>
            <div class="p-4 sm:p-6">
                <dl v-if="tab === 'profil'" class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Nama</dt><dd class="mt-1 text-sm font-semibold">{{ unit.name }}</dd></div>
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Banom</dt><dd class="mt-1 text-sm font-semibold">{{ unit.org }}</dd></div>
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Tingkat</dt><dd class="mt-1 text-sm font-semibold">{{ unit.level }}</dd></div>
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Wilayah</dt><dd class="mt-1 text-sm font-semibold">{{ unit.region ?? '—' }}</dd></div>
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Pimpinan induk</dt><dd class="mt-1 text-sm font-semibold">{{ unit.parent ?? '—' }}</dd></div>
                    <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Sekretariat</dt><dd class="mt-1 text-sm font-semibold">{{ unit.secretariat ?? '—' }}</dd></div>
                </dl>

                <div v-else-if="tab === 'periode'">
                    <div v-if="unit.terms.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Periode</th><th class="th">Ketua</th><th class="th">Sekretaris</th><th class="th">Pengurus</th><th class="th">Status</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in unit.terms" :key="row.id">
                                    <td class="td text-xs">{{ formatDate(row.start) }} – {{ formatDate(row.end) }}</td>
                                    <td class="td text-xs">{{ row.ketua ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.sekretaris ?? '—' }}</td>
                                    <td class="td text-xs tabular-nums">{{ row.members }}</td>
                                    <td class="td"><StatusBadge :status="row.active ? 'Aktif' : 'Berakhir'" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada periode kepengurusan.</p>
                </div>

                <div v-else-if="tab === 'keanggotaan'">
                    <div v-if="membershipRows.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Nama</th><th class="th">Jabatan</th><th class="th">Periode</th><th class="th">Status</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in membershipRows" :key="row.id">
                                    <td class="td text-xs font-semibold">{{ row.member ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.position ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.period }}</td>
                                    <td class="td"><StatusBadge :status="row.status === 'OK' ? 'Aktif' : (row.status === 'ALUMNI' ? 'Alumni' : 'Menunggu')" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada pengurus tercatat.</p>
                    <div v-if="memberships.length > pageSize" class="mt-3 flex justify-end">
                        <Pagination v-model:page="membershipPage" :pages="membershipPages" />
                    </div>
                </div>

                <div v-else-if="tab === 'pengkaderan'">
                    <div v-if="eventRows.length" class="overflow-x-auto">
                        <table class="tbl min-w-[560px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Lokasi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in eventRows" :key="row.id">
                                    <td class="td text-sm font-semibold"><Link :href="`/dashboard/kaderisasi/${row.id}`" class="hover:text-brand">{{ row.code }}</Link><span class="block text-[11px] font-normal text-muted">{{ row.name }}</span></td>
                                    <td class="td text-xs">{{ formatDate(row.start_date) }}</td>
                                    <td class="td text-xs">{{ row.location }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada kegiatan yang diselenggarakan.</p>
                    <div v-if="events.length > pageSize" class="mt-3 flex justify-end">
                        <Pagination v-model:page="eventPage" :pages="eventPages" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
