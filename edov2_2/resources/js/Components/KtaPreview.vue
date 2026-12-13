<script setup>
import { computed } from 'vue';
import { initials } from '@/utils/format';

const props = defineProps({
    member: { type: Object, required: true },
    card: { type: Object, default: null },
});

const logoUrl = '/images/edo.png';

const snapshot = computed(() => props.card?.snapshot ?? {});
const nama = computed(() => snapshot.value.name ?? props.member.nama ?? '—');
const nia = computed(() => snapshot.value.nia ?? props.member.nia ?? null);
const banom = computed(() => snapshot.value.banom ?? props.member.banom ?? null);
const domisili = computed(() => (
    snapshot.value.kecamatan
    ?? props.member.domisili
    ?? props.member.kecamatan?.nama
    ?? null
));
const terbit = computed(() => {
    const value = props.card?.issued_at ?? snapshot.value.issued_at ?? null;

    if (!value) return null;

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
});
</script>

<template>
    <div class="relative overflow-hidden rounded-[1.75rem] cover-gradient p-6 text-white shadow-[0_40px_90px_-45px_rgba(2,6,23,0.85)]">
        <div class="pointer-events-none absolute -right-20 -top-24 h-56 w-56 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 h-48 w-48 rounded-full bg-info/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative z-10">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/95"><img :src="logoUrl" alt="" class="h-6 w-auto" /></span>
                    <div>
                        <p class="text-[11px] font-extrabold leading-none tracking-tight">EDO<span class="ml-0.5 align-super text-[8px] font-bold text-sky-300">v2</span></p>
                        <p class="mt-1 text-[9px] text-white/70">KTA Digital</p>
                    </div>
                </div>
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[9px] font-semibold uppercase tracking-wider text-white/80">
                    {{ card ? `Terbit v${card.version}` : 'Belum terbit' }}
                </span>
            </div>

            <p class="mt-6 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/70">Kartu Tanda Anggota</p>
            <div class="mt-3 flex items-center gap-3">
                <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 font-mono text-lg font-bold text-white ring-1 ring-white/15" aria-hidden="true">{{ initials(nama) }}</span>
                <div class="min-w-0">
                    <p class="break-words text-lg font-bold leading-tight">{{ nama }}</p>
                    <p class="mt-1 break-all font-mono text-[11px] text-white/75">{{ nia ?? 'NIA belum diterbitkan' }}</p>
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-x-4 gap-y-3 text-[11px] sm:grid-cols-3">
                <div><dt class="text-white/70">Organisasi</dt><dd class="mt-0.5 font-semibold">{{ banom ?? '—' }}</dd></div>
                <div><dt class="text-white/70">Domisili</dt><dd class="mt-0.5 font-semibold">{{ domisili ?? '—' }}</dd></div>
                <div><dt class="text-white/70">Terbit</dt><dd class="mt-0.5 font-semibold">{{ terbit ?? '—' }}</dd></div>
            </dl>

            <div class="mt-6 border-t border-white/10 pt-4">
                <template v-if="card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[9px] font-semibold uppercase tracking-[0.18em] text-white/60">Kode verifikasi</p>
                            <p class="mt-1 break-all font-mono text-[11px] font-semibold tracking-wide text-white/90">{{ card.verification_code }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-white/80">
                            <i class="ph-light ph-seal-check" aria-hidden="true"></i> Terverifikasi
                        </span>
                    </div>
                </template>
                <p v-else class="text-[10px] leading-relaxed text-white/70">
                    Kartu belum diterbitkan. Ajukan KTA melalui layanan KTA setelah NIA aktif.
                </p>
            </div>
        </div>
    </div>
</template>
