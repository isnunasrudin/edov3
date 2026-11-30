import { FORMAL_PENGKADERAN } from './reference';

// Fixture event. Hitungan peserta berasal dari relasi, bukan angka di record event.
export const seedPrograms = [
    { id: 'p1', nama: 'MAKESTA', tanggal: '2026-12-12', startTime: '08:00', durasi: 3, lokasi: 'SMKN 1 Trenggalek', registrationFrom: '2026-11-01', registrationUntil: '2026-12-05', kuotaInternal: 40, kuotaExternal: 20 },
    { id: 'p2', nama: 'LATIN 1', tanggal: '2026-12-05', durasi: 2, lokasi: 'Aula PCNU Trenggalek', registrationFrom: '2026-11-01', registrationUntil: '2026-12-01', kuotaInternal: 20, kuotaExternal: 10 },
    { id: 'p3', nama: 'LAKMUD', tanggal: '2026-11-20', durasi: 3, lokasi: 'Aula PCNU Trenggalek', registrationFrom: '2026-10-20', registrationUntil: '2026-11-18', kuotaInternal: 15, kuotaExternal: 10 },
    { id: 'p4', nama: 'LAKUT', tanggal: '2027-01-08', durasi: 4, lokasi: 'Pondok Pesantren Al-Kamal', registrationFrom: '2026-12-01', registrationUntil: '2027-01-05', kuotaInternal: 12, kuotaExternal: 8 },
    { id: 'p5', nama: 'Sekolah Kader Digital', tanggal: '2026-11-10', durasi: 1, lokasi: 'Online', registrationFrom: '2026-10-01', registrationUntil: '2026-11-05', kuotaInternal: 10, kuotaExternal: 30, externalPelaksana: 'PW IPNU Jawa Timur' },
].map((row) => ({ startTime: '', logo: null, externalPelaksana: null, registrationForced: false, ...row }));

// Agregat fixture lama hanya untuk tampilan contoh, bukan jumlah relasi atau okupansi kuota.
export const statistikEventContoh = {
    p1: { peserta: 48, status: 'Pendaftaran' },
    p2: { peserta: 24, status: 'Pendaftaran' },
    p3: { peserta: 18, status: 'Selesai' },
    p4: { peserta: 12, status: 'Dijadwalkan' },
    p5: { peserta: 32, status: 'Selesai' },
};

export const seedPenyelenggara = [
    ['p1', 'pim-07'], ['p2', 'pim-09'], ['p3', 'pim-11'], ['p4', 'pim-17'],
].map(([programId, pimpinanId]) => ({ programId, pimpinanId }));

// Baris MAKESTA yang sudah memiliki nilai tetap dapat dinilai; status contoh
// tidak diturunkan dari profil anggota, domisili, atau jenis penyelenggara.
export const seedPeserta = [
    ['p1', ['a1', 'a2', 'a3', 'a4', 'a5', 'a6']],
    ['p2', ['a7', 'a8', 'a9', 'a10']],
    ['p3', ['a11', 'a12', 'a13', 'a14']],
    ['p4', ['a15', 'a16', 'a1', 'a3']],
    ['p5', ['a2', 'a5', 'a9', 'a12']],
].flatMap(([programId, anggotaIds]) => anggotaIds.map((anggotaId) => ({
    id: `pes-${programId}-${anggotaId}`,
    programId,
    anggotaId,
    status: programId === 'p1' ? 'OK' : 'SUBMITTED',
    isExternal: programId === 'p1' ? false : null,
    certificate: null,
})));

const formalCodes = FORMAL_PENGKADERAN.map((row) => row.shortname);
const komponenTunggal = [{ key: 'nilai', label: 'Nilai', weight: 100, maxScore: 100 }];
export const seedKatalogMateri = [
    { id: 'kat-01', kode: 'MAT-01', nama: 'Orientasi Kader', components: komponenTunggal, trainingCodes: formalCodes, active: true },
    { id: 'kat-02', kode: 'MAT-02', nama: 'Ke-NU-an', components: komponenTunggal, trainingCodes: formalCodes, active: true },
    { id: 'kat-03', kode: 'MAT-03', nama: 'Kepemimpinan', components: komponenTunggal, trainingCodes: formalCodes, active: true },
    { id: 'kat-04', kode: 'MAT-04', nama: 'Praktik Fasilitasi', trainingCodes: ['LATIN 1', 'LATPEL 1'], active: true, components: [
        { key: 'praktik', label: 'Praktik', weight: 60, maxScore: 100 },
        { key: 'refleksi', label: 'Refleksi', weight: 40, maxScore: 100 },
    ] },
];

export function snapshotMateri(material) {
    return {
        kode: material.kode, nama: material.nama,
        nameByGender: { ...material.nameByGender }, description: material.description ?? '',
        components: material.components.map((row) => ({ ...row })),
    };
}

export const seedMateriEvent = seedKatalogMateri.slice(0, 3).map((row, index) => ({
    id: `mat-p1-${index + 1}`,
    programId: 'p1',
    materialId: row.id,
    order: index + 1,
    snapshot: snapshotMateri(row),
}));

export const seedNilai = [
    ['a1', [88, 84, 90]], ['a2', [82, 85, 80]], ['a3', [90, 88, 92]],
    ['a4', [78, 80, 76]], ['a5', [85, 86, 88]], ['a6', [80, 82, 84]],
].flatMap(([anggotaId, scores]) => scores.map((score, index) => ({
    pesertaId: `pes-p1-${anggotaId}`,
    assignmentId: `mat-p1-${index + 1}`,
    components: { nilai: score },
    score,
})));
