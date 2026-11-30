export const TINGKAT_PENDIDIKAN = [
    { value: 'SD', label: 'SD/MI' },
    { value: 'SLTP', label: 'SMP/MTs' },
    { value: 'SLTA', label: 'SMA/SMK/MA' },
    ...['D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'].map((value) => ({ value, label: value })),
];

export const tingkatKampus = (value) => /^(D[1-4]|S[1-3])$/.test(value);
export const labelTingkatPendidikan = (value) => TINGKAT_PENDIDIKAN.find((row) => row.value === value)?.label ?? value;
