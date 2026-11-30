import { formatDate, todayISO } from './format';

export const BANOM_PIMPINAN = ['IPNU', 'IPPNU'];

const LEVEL_BY_ADDRESS = {
    provinsi: 'PW',
    kabupaten: 'PC',
    kecamatan: 'PAC',
    desa: 'PR',
    komisariat: 'PK',
};

export function identitasPimpinan(address, org) {
    const level = LEVEL_BY_ADDRESS[address?.tingkat];
    if (!level || !BANOM_PIMPINAN.includes(org)) return null;

    const name = level === 'PK'
        ? address.nama
        : address.nama.split(',')[0].replace(/^(?:kab(?:upaten)?\.?|kec(?:amatan)?\.?|desa|kel(?:urahan)?\.?)\s+/i, '');

    return { level, nama: `${level} ${org} ${name}`, region: address.nama };
}

const NILAI_ROMAWI = [
    [1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'], [100, 'C'], [90, 'XC'], [50, 'L'],
    [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I'],
];

export function romawiKepengurusan(value) {
    let angka = typeof value === 'string' && /^\d{1,4}$/.test(value) ? Number(value) : value;
    if (!Number.isInteger(angka) || angka < 1 || angka > 3999) return '';

    let hasil = '';
    for (const [nilai, simbol] of NILAI_ROMAWI) {
        hasil += simbol.repeat(Math.floor(angka / nilai));
        angka %= nilai;
    }
    return hasil;
}

export function labelPeriode(periode) {
    return periode ? `${periode.mulai.slice(0, 4)}–${periode.selesai.slice(0, 4)}` : '—';
}

export function rentangPeriode(periode) {
    return periode ? `${formatDate(periode.mulai)} – ${formatDate(periode.selesai)}` : '—';
}

export function statusPeriode(periode, today = todayISO()) {
    if (periode.isActive) return 'Aktif';
    if (periode.selesai < today) return 'Berakhir';
    if (periode.mulai > today) return 'Dijadwalkan';
    return 'Belum aktif';
}

export function deskripsiPeriode(periode) {
    return `${rentangPeriode(periode)} · ${statusPeriode(periode)}`;
}

const KEANGGOTAAN_LABELS = {
    OK: 'Aktif',
    SUBMITTED: 'Menunggu Konfirmasi',
    INVITED: 'Undangan',
    ALUMNI: 'Alumni',
};

export function labelStatusKeanggotaan(status) {
    return KEANGGOTAAN_LABELS[status] ?? '—';
}

export function bisaAnggotaBiasa(pimpinan) {
    return ['PR', 'PK'].includes(pimpinan?.level);
}

export function jabatanBisaJamak(role) {
    return role.tipe === 'Anggota' || /\.(ketua|sekretaris|bendahara)_wakil$/.test(role.kode);
}
