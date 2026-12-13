import { formalPengkaderan } from '@/data/reference';
import { formatDate, todayISO } from './format';

export const STATUS_PESERTA = [
    { value: 'SUBMITTED', label: 'Menunggu Konfirmasi' },
    { value: 'INVITED', label: 'Undangan' },
    { value: 'OK', label: 'Disetujui' },
    { value: 'REJECTED', label: 'Ditolak' },
];

export function labelStatusPeserta(status) {
    return STATUS_PESERTA.find((row) => row.value === status)?.label ?? '—';
}

export function labelKlasifikasi(value) {
    if (value === true) return 'Eksternal';
    if (value === false) return 'Internal';
    return 'Belum diklasifikasi';
}

export function judulKegiatan(program) {
    return program?.fullname ?? formalPengkaderan(program?.nama)?.fullname ?? program?.nama ?? '';
}

export function kunciJenisPengkaderan(nama) {
    return String(nama ?? '').normalize('NFC').trim().replace(/\s+/g, ' ').toUpperCase();
}

export function tipeEvent(program) {
    // Data server sudah membawa jenis eksplisit; data mock menurunkannya dari nama.
    if (program?.type === 'formal' || program?.type === 'nonformal') return program.type;
    return formalPengkaderan(program?.nama) ? 'formal' : 'nonformal';
}

export function labelTipeEvent(program) {
    return tipeEvent(program) === 'formal' ? 'Formal' : 'Non-Formal';
}

export function namaMateri(snapshot, gender = null) {
    return snapshot.nameByGender?.[gender] || snapshot.nama;
}

export function totalKuota(program) {
    if (program?.kuotaInternal == null || program.kuotaExternal == null) return null;
    return program.kuotaInternal + program.kuotaExternal;
}

export function eventEndDate(program) {
    if (!program?.tanggal) return '';
    const date = new Date(`${program.tanggal}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + program.durasi - 1);
    return Number.isFinite(date.getTime()) ? date.toISOString().slice(0, 10) : '';
}

export function registrationOpen(program, today = todayISO()) {
    if (!program) return false;
    if (program.registrationForced) return true;

    const { registrationFrom: from, registrationUntil: until } = program;
    return Boolean(from && until && from <= today && today <= until);
}

export function registrationLabel(program, today = todayISO()) {
    if (program?.registrationForced) return 'Dibuka paksa';
    if (!program?.registrationFrom || !program.registrationUntil) return 'Belum dikonfigurasi';
    if (today < program.registrationFrom) return `Buka ${formatDate(program.registrationFrom)}`;
    if (today > program.registrationUntil) return 'Ditutup';
    return `Buka s.d. ${formatDate(program.registrationUntil)}`;
}

export function deriveEventStatus(program, today = todayISO()) {
    if (!program?.tanggal || program.tanggal > today) return 'Dijadwalkan';
    return eventEndDate(program) < today ? 'Selesai' : 'Berjalan';
}

export function tanggalEventValid(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value ?? '')) return false;
    const date = new Date(`${value}T00:00:00Z`);
    return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

export function hitungNilaiMateri(schema, values) {
    if (!schema.length || !values || Object.keys(values).length !== schema.length) return null;
    let total = 0;
    const components = {};

    for (const { key, maxScore, weight } of schema) {
        const raw = values[key];
        if (typeof raw !== 'number' && !(typeof raw === 'string' && raw.trim())) return null;
        const score = Number(raw);
        if (!Number.isFinite(score) || score < 0 || score > maxScore) return null;

        const rounded = Math.round(score * 100) / 100;
        components[key] = rounded;
        total += (rounded / maxScore) * weight;
    }

    return { components, score: Math.round(total * 100) / 100 };
}
