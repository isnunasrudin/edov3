import { seedPimpinan } from './pimpinan';

const explicitPeriode = [
    { id: 'per-01', pimpinanId: 'pim-07', nama: '2025–2027', mulai: '2025-01-01', selesai: '2027-12-31', status: 'Aktif', catatan: 'Periode kepengurusan PC IPNU Trenggalek.' },
    { id: 'per-02', pimpinanId: 'pim-08', nama: '2025–2027', mulai: '2025-01-01', selesai: '2027-12-31', status: 'Aktif', catatan: 'Periode kepengurusan PC IPPNU Trenggalek.' },
    { id: 'per-03', pimpinanId: 'pim-09', nama: '2025–2027', mulai: '2025-02-01', selesai: '2027-01-31', status: 'Aktif', catatan: 'PAC Pogalan IPNU.' },
    { id: 'per-04', pimpinanId: 'pim-10', nama: '2025–2027', mulai: '2025-02-02', selesai: '2027-02-01', status: 'Aktif', catatan: 'PAC Pogalan IPPNU.' },
    { id: 'per-05', pimpinanId: 'pim-11', nama: '2025–2027', mulai: '2025-04-27', selesai: '2027-04-27', status: 'Aktif', catatan: 'PAC Karangan IPNU.' },
    { id: 'per-06', pimpinanId: 'pim-12', nama: '2025–2027', mulai: '2025-04-27', selesai: '2027-04-27', status: 'Aktif', catatan: 'PAC Karangan IPPNU.' },
    { id: 'per-07', pimpinanId: 'pim-13', nama: '2023–2025', mulai: '2023-02-23', selesai: '2025-02-23', status: 'Berakhir', catatan: 'PAC Watulimo IPNU, menunggu periode baru.' },
    { id: 'per-08', pimpinanId: 'pim-14', nama: '2023–2025', mulai: '2023-02-23', selesai: '2025-02-23', status: 'Berakhir', catatan: 'PAC Watulimo IPPNU, menunggu periode baru.' },
    { id: 'per-09', pimpinanId: 'pim-17', nama: '2025–2026', mulai: '2025-07-01', selesai: '2026-06-30', status: 'Aktif', catatan: 'PK SMKN 1 Trenggalek.' },
    { id: 'per-10', pimpinanId: 'pim-18', nama: '2025–2026', mulai: '2025-07-01', selesai: '2026-06-30', status: 'Aktif', catatan: 'PK SMAN 1 Trenggalek.' },
    { id: 'per-11', pimpinanId: 'pim-01', nama: '2024–2028', mulai: '2024-01-01', selesai: '2028-12-31', status: 'Aktif', catatan: 'PP IPNU.' },
    { id: 'per-12', pimpinanId: 'pim-03', nama: '2024–2028', mulai: '2024-01-01', selesai: '2028-12-31', status: 'Aktif', catatan: 'PW IPNU Jawa Timur.' },
];

const parseYears = (label, fallback = new Date().getFullYear()) => {
    const match = String(label ?? '').match(/(\d{4})\D+(\d{4})/);
    return match ? [Number(match[1]), Number(match[2])] : [fallback, fallback + 2];
};

const explicitPimpinanIds = new Set(explicitPeriode.map((row) => row.pimpinanId));

const generatedPeriode = seedPimpinan
    .filter((pimpinan) => !explicitPimpinanIds.has(pimpinan.id))
    .map((pimpinan) => {
        const [start, end] = parseYears(pimpinan.periode);

        return {
            id: `per-auto-${pimpinan.id}`,
            pimpinanId: pimpinan.id,
            nama: pimpinan.periode || `${start}–${end}`,
            mulai: `${start}-01-01`,
            selesai: `${end}-12-31`,
            status:
                pimpinan.status === 'Aktif'
                    ? 'Aktif'
                    : pimpinan.status === 'Periode Berakhir'
                      ? 'Berakhir'
                      : 'Dijadwalkan',
            catatan: 'Periode awal (migrasi data).',
        };
    });

/**
 * Fixture historis tetap punya periode contoh. Pimpinan yang dibuat dari form
 * tidak mendapat periode otomatis. Nomor SK lama tetap metadata fixture.
 */
export const seedPeriode = [...explicitPeriode, ...generatedPeriode].map((periode) => {
    const pimpinan = seedPimpinan.find((row) => row.id === periode.pimpinanId);

    return {
        ...periode,
        skNomor: periode.skNomor ?? pimpinan?.sk ?? '—',
        skTanggal: periode.skTanggal ?? periode.mulai,
        skBerkas: periode.skBerkas ?? '—',
    };
});

const explicitJabatan = [
    { id: 'jab-01', anggotaId: 'a1', pimpinanId: 'pim-07', periodeId: 'per-01', nama: 'Ketua', status: 'Aktif', mulai: '2025-01-01', selesai: '2027-12-31' },
    { id: 'jab-02', anggotaId: 'a2', pimpinanId: 'pim-07', periodeId: 'per-01', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-01-01', selesai: '2027-12-31' },
    { id: 'jab-03', anggotaId: 'a9', pimpinanId: 'pim-08', periodeId: 'per-02', nama: 'Ketua', status: 'Aktif', mulai: '2025-01-01', selesai: '2027-12-31' },
    { id: 'jab-04', anggotaId: 'a10', pimpinanId: 'pim-08', periodeId: 'per-02', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-01-01', selesai: '2027-12-31' },
    { id: 'jab-05', anggotaId: 'a3', pimpinanId: 'pim-09', periodeId: 'per-03', nama: 'Ketua', status: 'Aktif', mulai: '2025-02-01', selesai: '2027-01-31' },
    { id: 'jab-06', anggotaId: 'a4', pimpinanId: 'pim-09', periodeId: 'per-03', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-02-01', selesai: '2027-01-31' },
    { id: 'jab-07', anggotaId: 'a11', pimpinanId: 'pim-10', periodeId: 'per-04', nama: 'Ketua', status: 'Aktif', mulai: '2025-02-02', selesai: '2027-02-01' },
    { id: 'jab-08', anggotaId: 'a12', pimpinanId: 'pim-10', periodeId: 'per-04', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-02-02', selesai: '2027-02-01' },
    { id: 'jab-09', anggotaId: 'a6', pimpinanId: 'pim-11', periodeId: 'per-05', nama: 'Ketua', status: 'Aktif', mulai: '2025-04-27', selesai: '2027-04-27' },
    { id: 'jab-10', anggotaId: 'a5', pimpinanId: 'pim-11', periodeId: 'per-05', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-04-27', selesai: '2027-04-27' },
    { id: 'jab-11', anggotaId: 'a13', pimpinanId: 'pim-12', periodeId: 'per-06', nama: 'Ketua', status: 'Aktif', mulai: '2025-04-27', selesai: '2027-04-27' },
    { id: 'jab-12', anggotaId: 'a14', pimpinanId: 'pim-12', periodeId: 'per-06', nama: 'Sekretaris', status: 'Aktif', mulai: '2025-04-27', selesai: '2027-04-27' },
    { id: 'jab-13', anggotaId: 'a7', pimpinanId: 'pim-13', periodeId: 'per-07', nama: 'Ketua', status: 'Selesai', mulai: '2023-02-23', selesai: '2025-02-23' },
    { id: 'jab-14', anggotaId: 'a8', pimpinanId: 'pim-13', periodeId: 'per-07', nama: 'Sekretaris', status: 'Selesai', mulai: '2023-02-23', selesai: '2025-02-23' },
    { id: 'jab-15', anggotaId: 'a15', pimpinanId: 'pim-14', periodeId: 'per-08', nama: 'Ketua', status: 'Selesai', mulai: '2023-02-23', selesai: '2025-02-23' },
    { id: 'jab-16', anggotaId: 'a16', pimpinanId: 'pim-14', periodeId: 'per-08', nama: 'Sekretaris', status: 'Selesai', mulai: '2023-02-23', selesai: '2025-02-23' },
    { id: 'jab-17', anggotaId: 'a1', pimpinanId: 'pim-01', periodeId: 'per-11', nama: 'Koordinator Departemen', status: 'Aktif', mulai: '2024-01-01', selesai: '2028-12-31' },
    { id: 'jab-18', anggotaId: 'a3', pimpinanId: 'pim-03', periodeId: 'per-12', nama: 'Koordinator Departemen', status: 'Aktif', mulai: '2024-01-01', selesai: '2028-12-31' },
];

/**
 * Ketua/Sekretaris lama yang belum punya baris jabatan (mis. pimpinan tanpa
 * periode atau periode yang baru dimigrasi) dipertahankan sebagai pengurus
 * eksternal. Dengan begitu tab Keanggotaan tetap menjadi sumber tunggal.
 */
const generatedJabatan = [];

for (const periode of seedPeriode) {
    const pimpinan = seedPimpinan.find((row) => row.id === periode.pimpinanId);
    if (!pimpinan) continue;

    for (const role of ['Ketua', 'Sekretaris']) {
        const exists = explicitJabatan.some(
            (row) => row.periodeId === periode.id && row.nama === role,
        );
        if (exists) continue;

        const namaEksternal = pimpinan[role.toLowerCase()];
        if (!namaEksternal) continue;

        generatedJabatan.push({
            id: `jab-auto-${periode.id}-${role.toLowerCase()}`,
            anggotaId: null,
            namaEksternal,
            pimpinanId: periode.pimpinanId,
            periodeId: periode.id,
            nama: role,
            status: periode.status === 'Aktif' ? 'Aktif' : 'Selesai',
            mulai: periode.mulai,
            selesai: periode.selesai,
        });
    }
}

export const seedJabatan = [...explicitJabatan, ...generatedJabatan];

export const seedPendidikan = [
    { id: 'pend-01', anggotaId: 'a1', jenjang: 'S1', institusi: 'Universitas Brawijaya', jurusan: 'Teknik Informatika', tahunMulai: 2017, tahunSelesai: 2021, status: 'Lulus', alamat: 'Kota Malang' },
    { id: 'pend-02', anggotaId: 'a1', jenjang: 'SMA/SMK/MA', institusi: 'SMAN 1 Trenggalek', jurusan: 'IPA', tahunMulai: 2014, tahunSelesai: 2017, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-03', anggotaId: 'a2', jenjang: 'S1', institusi: 'Universitas Negeri Malang', jurusan: 'Manajemen', tahunMulai: 2018, tahunSelesai: 2022, status: 'Lulus', alamat: 'Kota Malang' },
    { id: 'pend-04', anggotaId: 'a3', jenjang: 'S1', institusi: 'UIN Malang', jurusan: 'Pendidikan Agama Islam', tahunMulai: 2016, tahunSelesai: 2020, status: 'Lulus', alamat: 'Kota Malang' },
    { id: 'pend-05', anggotaId: 'a4', jenjang: 'SMA/SMK/MA', institusi: 'SMKN 1 Trenggalek', jurusan: 'Teknik Komputer dan Jaringan', tahunMulai: 2018, tahunSelesai: 2021, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-06', anggotaId: 'a5', jenjang: 'S1', institusi: 'Universitas Jember', jurusan: 'Ilmu Hukum', tahunMulai: 2015, tahunSelesai: 2019, status: 'Lulus', alamat: 'Kota Jember' },
    { id: 'pend-07', anggotaId: 'a6', jenjang: 'S1', institusi: 'Universitas Brawijaya', jurusan: 'Ekonomi', tahunMulai: 2016, tahunSelesai: 2020, status: 'Lulus', alamat: 'Kota Malang' },
    { id: 'pend-08', anggotaId: 'a7', jenjang: 'SMA/SMK/MA', institusi: 'SMAN 1 Trenggalek', jurusan: 'IPS', tahunMulai: 2016, tahunSelesai: 2019, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-09', anggotaId: 'a8', jenjang: 'SMA/SMK/MA', institusi: 'SMKN 2 Trenggalek', jurusan: 'Teknik Otomotif', tahunMulai: 2020, tahunSelesai: 2023, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-10', anggotaId: 'a9', jenjang: 'S1', institusi: 'Universitas Airlangga', jurusan: 'Psikologi', tahunMulai: 2017, tahunSelesai: 2021, status: 'Lulus', alamat: 'Kota Surabaya' },
    { id: 'pend-11', anggotaId: 'a10', jenjang: 'S1', institusi: 'UPN Jawa Timur', jurusan: 'Akuntansi', tahunMulai: 2018, tahunSelesai: 2022, status: 'Lulus', alamat: 'Kota Surabaya' },
    { id: 'pend-12', anggotaId: 'a11', jenjang: 'S1', institusi: 'Universitas Jember', jurusan: 'Ilmu Komunikasi', tahunMulai: 2016, tahunSelesai: 2020, status: 'Lulus', alamat: 'Kota Jember' },
    { id: 'pend-13', anggotaId: 'a12', jenjang: 'SMA/SMK/MA', institusi: 'SMAN 1 Trenggalek', jurusan: 'IPA', tahunMulai: 2017, tahunSelesai: 2020, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-14', anggotaId: 'a13', jenjang: 'SMA/SMK/MA', institusi: 'SMKN 1 Trenggalek', jurusan: 'Akuntansi', tahunMulai: 2020, tahunSelesai: 2023, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-15', anggotaId: 'a14', jenjang: 'S1', institusi: 'UNESA', jurusan: 'Pendidikan Guru Sekolah Dasar', tahunMulai: 2015, tahunSelesai: 2019, status: 'Lulus', alamat: 'Kota Surabaya' },
    { id: 'pend-16', anggotaId: 'a15', jenjang: 'S2', institusi: 'Universitas Negeri Malang', jurusan: 'Pendidikan Dasar', tahunMulai: 2018, tahunSelesai: 2020, status: 'Lulus', alamat: 'Kota Malang' },
    { id: 'pend-17', anggotaId: 'a16', jenjang: 'SMA/SMK/MA', institusi: 'SMAN 2 Trenggalek', jurusan: 'IPS', tahunMulai: 2018, tahunSelesai: 2021, status: 'Lulus', alamat: 'Kec. Trenggalek' },
    { id: 'pend-18', anggotaId: 'a1', jenjang: 'Pesantren', institusi: 'Pondok Pesantren Al-Kamal', jurusan: 'Kitab Kuning', tahunMulai: 2012, tahunSelesai: 2014, status: 'Lulus', alamat: 'Kec. Trenggalek' },
];
