import { normalizeRtRw, pascalCase } from './normalize';

export const GENDER_OPTIONS = [
    { value: 'L', label: 'Laki-laki', banom: 'IPNU' },
    { value: 'P', label: 'Perempuan', banom: 'IPPNU' },
];

export const PERNIKAHAN_OPTIONS = [
    { value: 'belum_menikah', label: 'Belum menikah' },
    { value: 'menikah', label: 'Menikah' },
];

export function banomFromGender(gender) {
    return GENDER_OPTIONS.find((option) => option.value === gender)?.banom ?? null;
}

// Hanya field milik biodata. Nomor anggota dan keanggotaan dikelola terpisah.
export function biodataAnggota(input = {}) {
    const text = (value) => (typeof value === 'string' ? value.trim() : '');

    return {
        nama: pascalCase(input.nama),
        nik: text(input.nik),
        gender: text(input.gender),
        joined: input.joined == null || input.joined === '' ? null : Number(input.joined),
        addressId: input.addressId || null,
        rt: normalizeRtRw(input.rt),
        rw: normalizeRtRw(input.rw),
        dusun: pascalCase(input.dusun),
        tempatLahir: pascalCase(input.tempatLahir),
        tanggalLahir: text(input.tanggalLahir),
        hobi: pascalCase(input.hobi),
        pernikahan: text(input.pernikahan),
        pekerjaan: pascalCase(input.pekerjaan),
        picture: text(input.picture),
    };
}
