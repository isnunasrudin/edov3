// IPNU: PA Konbes 2023 pasal 12. IPPNU: PA Konbes 2024 pasal 22–23.
const umum = (banom) => [
    ['A', `Internal ${banom}`], ['B', `Eksternal ${banom}`], ['C', 'NU, banom, dan lembaga NU'],
];
const khusus = [
    ['SK', 'Surat Keputusan'], ['SP', 'Surat Pengesahan'], ['SPk', 'Surat Pengangkatan'], ['SPh', 'Surat Pemberhentian'],
    ['SRP', 'Surat Rekomendasi Pengesahan'], ['SR', 'Surat Rekomendasi'], ['SM', 'Surat Mandat'], ['SPt', 'Surat Pengantar'],
];
const khususBanom = {
    IPNU: [
        ['ST', 'Surat Tugas'], ['SKt', 'Surat Keterangan'], ['SPi', 'Surat Peringatan'], ['SI', 'Surat Instruksi'],
        ['SPy', 'Surat Pernyataan'], ['SE', 'Surat Edaran'], ['SKu', 'Surat Kuasa'],
    ],
    IPPNU: [
        ['S.Ket', 'Surat Keterangan'], ['Sk', 'Surat Kuasa'],
        ...['PP', 'PW', 'PC', 'PAC'].map((level) => [`S.Ins. ${level}`, `Instruksi ${level}`]),
        ...['PP', 'PW', 'PC', 'PAC', 'PR', 'PK', 'PCI'].map((level) => [`Si. ${level}`, `Siaran ${level}`]),
    ],
};

export const seedKodeSurat = [
    ...['IPNU', 'IPPNU'].flatMap((banom) => Object.entries({
        umum: umum(banom), khusus: [...khusus, ...khususBanom[banom]],
    }).flatMap(([kelompok, rows]) => rows.map(([kode, nama]) => ({
        id: `${banom}:${kode}`, banom, kelompok, kode, nama, aktif: true,
    })))),
    ...[['SB', 'Surat Bersama'], ['SKB', 'Surat Keputusan Bersama']].map(([kode, nama]) => ({
        id: `BERSAMA:${kode}`, banom: 'BERSAMA', kelompok: 'bersama', kode, nama, aktif: true,
    })),
];
