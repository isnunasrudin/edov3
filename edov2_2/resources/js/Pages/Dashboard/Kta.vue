<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OrgBadge from '@/Components/OrgBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import KtaPreview from '@/Components/KtaPreview.vue';
import { usePageQuery } from '@/composables/usePageQuery';
import { dashboard, ringkasanAnggota } from '@/stores/dashboard';
import { showToast } from '@/composables/useToast';
import { initials } from '@/utils/format';

defineOptions({ layout: AppLayout, inheritAttrs: false });

const query = ref('');
const org = ref('semua');
const { query: params, replaceQuery } = usePageQuery();
const records = computed(() => dashboard.anggota.map((item) => ({ ...item, ...ringkasanAnggota(item) })).filter((item) => item.nia));
const filtered = computed(() => {
    const term = query.value.toLowerCase().trim();
    return records.value.filter((item) => org.value === 'semua' || item.banom === org.value)
        .filter((item) => !term || `${item.nama} ${item.nia} ${item.kecamatan?.nama ?? ''}`.toLowerCase().includes(term));
});
const selected = computed(() => params.value.has('anggota')
    ? records.value.find((item) => item.id === params.value.get('anggota')) ?? null
    : filtered.value[0] ?? null);

function printKta() {
    showToast('Mode prototipe: KTA siap dicetak (demo).', 'info');
}

function downloadKta() {
    showToast('KTA digital berhasil disiapkan (demo).', 'success');
}
</script>

<template>
    <Head title="Kartu Tanda Anggota · EDO v2" />

    <PageHeader
        eyebrow="Keanggotaan"
        title="Kartu Tanda Anggota"
        description="KTA digital dengan nomor induk anggota dari PC IPNU & IPPNU Trenggalek."
        icon="ph-identification-badge"
    >
        <template #actions>
            <span class="badge bg-brand-soft text-brand">{{ filtered.length }} anggota</span>
        </template>
    </PageHeader>

    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <!-- Pilih anggota -->
        <div v-reveal class="card overflow-hidden">
            <div class="border-b border-line p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold">Pilih anggota</h2>
                        <p class="text-xs text-muted">Hanya anggota dengan NIA. Cari berdasarkan nama, NIA, atau domisili.</p>
                    </div>
                </div>

                <div class="mt-3 space-y-2">
                    <div class="relative w-full">
                        <label for="kta-search" class="sr-only">Cari anggota</label>
                        <i class="ph-light ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-muted" aria-hidden="true"></i>
                        <input
                            id="kta-search"
                            v-model="query"
                            type="search"
                            class="input h-10 pl-9"
                            placeholder="Cari anggota…"
                            autocomplete="off"
                        />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="option in ['semua', 'IPNU', 'IPPNU']"
                            :key="option"
                            :class="['chip', { 'is-active': org === option }]"
                            :aria-pressed="org === option"
                            @click="org = option"
                        >
                            {{ option === 'semua' ? 'Semua' : option }}
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="filtered.length" class="max-h-[560px] space-y-2 overflow-y-auto p-3 sm:p-4">
                <button
                    v-for="item in filtered"
                    :key="item.id"
                    :class="[
                        'flex w-full items-center gap-3 rounded-xl border p-3 text-left transition duration-300',
                        selected?.id === item.id
                            ? 'border-brand/40 bg-brand-soft'
                            : 'border-line hover:bg-elevated',
                    ]"
                    :aria-pressed="selected?.id === item.id"
                    @click="replaceQuery({ anggota: item.id })"
                >
                    <span
                        :class="[
                            'grid h-9 w-9 shrink-0 place-items-center rounded-full font-mono text-[10px] font-bold',
                            item.banom === 'IPNU' ? 'bg-brand-soft text-brand' : 'bg-info-soft text-info',
                        ]"
                    >
                        {{ initials(item.nama) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ item.nama }}</span>
                        <span class="block truncate text-[11px] text-muted">{{ [item.nia, item.kecamatan?.nama].filter(Boolean).join(' · ') }}</span>
                    </span>
                    <OrgBadge v-if="item.banom" :org="item.banom" />
                    <i class="ph-light ph-caret-right text-sm text-muted" aria-hidden="true"></i>
                </button>
            </div>
            <EmptyState
                v-else
                icon="ph-users"
                title="Anggota tidak ditemukan"
                description="Coba kata kunci lain atau filter organisasi."
            />
        </div>

        <!-- Preview KTA -->
        <div class="lg:sticky lg:top-24 lg:self-start">
            <KtaPreview v-if="selected" v-reveal :member="selected" />
            <EmptyState v-else class="card" icon="ph-identification-badge" title="Pratinjau tidak tersedia" description="Pilih anggota dengan NIA untuk melihat contoh KTA." />

            <div v-if="selected" class="mt-3 flex gap-2">
                <button class="btn-primary h-11 flex-1" @click="printKta">
                    <i class="ph-light ph-printer text-base" aria-hidden="true"></i>
                    Cetak KTA
                </button>
                <button class="btn-secondary h-11 flex-1" @click="downloadKta">
                    <i class="ph-light ph-download-simple text-base" aria-hidden="true"></i>
                    Unduh
                </button>
            </div>

            <p class="mt-3 text-[11px] leading-relaxed text-muted">
                <i class="ph-light ph-info mr-1" aria-hidden="true"></i>
                KTA pada prototipe ini hanya contoh. Penerbitan resmi memerlukan verifikasi PC.
            </p>
        </div>
    </div>
</template>
