<script setup>
import { initials } from '@/utils/format';

defineProps({ member: { type: Object, required: true } });

const logoUrl = '/images/edo.png';
</script>

<template>
    <div class="relative overflow-hidden rounded-[1.75rem] cover-gradient p-6 text-white shadow-[0_40px_90px_-45px_rgba(2,6,23,0.85)]">
        <div class="pointer-events-none absolute -right-20 -top-24 h-56 w-56 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 h-48 w-48 rounded-full bg-info/10 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute right-6 top-16 h-40 w-40 rounded-full border border-white/10" aria-hidden="true"></div>
        <div class="relative z-10">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/95"><img :src="logoUrl" alt="" class="h-6 w-auto" /></span>
                    <div>
                        <p class="text-[11px] font-extrabold leading-none tracking-tight">EDO<span class="ml-0.5 align-super text-[8px] font-bold text-sky-300">v2</span></p>
                        <p class="mt-1 text-[9px] text-white/70">KTA Digital</p>
                    </div>
                </div>
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[9px] font-semibold uppercase tracking-wider text-white/80">Pratinjau</span>
            </div>
            <p class="mt-6 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/70">Kartu Tanda Anggota</p>
            <div class="mt-3 flex items-center gap-3">
                <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 font-mono text-lg font-bold text-white ring-1 ring-white/15" aria-hidden="true">{{ initials(member.nama) }}</span>
                <div class="min-w-0">
                    <p class="break-words text-lg font-bold leading-tight">{{ member.nama }}</p>
                    <p class="mt-1 break-all font-mono text-[11px] text-white/75">{{ member.nia }}</p>
                </div>
            </div>
            <dl class="mt-6 grid grid-cols-2 gap-x-4 gap-y-3 text-[11px] sm:grid-cols-3">
                <div><dt class="text-white/70">Organisasi</dt><dd class="mt-0.5 font-semibold">{{ member.banom ?? '—' }}</dd></div>
                <div><dt class="text-white/70">Domisili</dt><dd class="mt-0.5 font-semibold">{{ member.kecamatan?.nama ?? '—' }}</dd></div>
                <div><dt class="text-white/70">Berlaku s.d. (contoh)</dt><dd class="mt-0.5 font-semibold">31 Des 2027</dd></div>
            </dl>
            <div class="mt-6 flex items-end justify-between gap-3">
                <div class="grid h-20 w-20 place-items-center rounded-xl bg-white p-2 text-slate-900" aria-hidden="true"><i class="ph-light ph-qr-code text-5xl" style="color: rgb(var(--cover-mid))"></i></div>
                <div class="min-w-0 text-right">
                    <i class="ph-light ph-barcode text-4xl text-white/60" aria-hidden="true"></i>
                    <p class="mt-1 text-[10px] text-white/70">PC IPNU &amp; IPPNU<br />Kab. Trenggalek</p>
                </div>
            </div>
            <p class="mt-4 border-t border-white/10 pt-3 text-[10px] leading-relaxed text-white/70">Pratinjau prototipe, bukan bukti penerbitan KTA.</p>
        </div>
    </div>
</template>
