export const PAC_DATA = [
    { name: 'Trenggalek', total: 612 },
    { name: 'Pogalan', total: 498 },
    { name: 'Karangan', total: 464 },
    { name: 'Watulimo', total: 421 },
    { name: 'Panggul', total: 388 },
    { name: 'Durenan', total: 356 },
    { name: 'Gandusari', total: 327 },
    { name: 'Kampak', total: 296 },
];

export const seedSurat = [
    { id: 's1', jenis: 'masuk', nomor: '128/PC-A/IPNU-TGL/XI/2026', perihal: 'Undangan Rapat Kerja Cabang', pihak: 'PC IPNU Kab. Tulungagung', tanggal: '2026-11-18', status: 'Menunggu' },
    { id: 's2', jenis: 'masuk', nomor: '127/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Narasumber MAKESTA', pihak: 'PAC Pogalan', tanggal: '2026-11-17', status: 'Diproses' },
    { id: 's3', jenis: 'masuk', nomor: '126/PC-A/IPNU-TGL/XI/2026', perihal: 'Pemberitahuan Perubahan Jadwal PKLT', pihak: 'PW IPNU Jawa Timur', tanggal: '2026-11-15', status: 'Selesai' },
    { id: 's4', jenis: 'masuk', nomor: '125/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Data Keanggotaan', pihak: 'Kemenag Trenggalek', tanggal: '2026-11-14', status: 'Selesai' },
    { id: 's5', jenis: 'masuk', nomor: '124/PC-A/IPNU-TGL/XI/2026', perihal: 'Undangan Harlah NU ke-100', pihak: 'PCNU Trenggalek', tanggal: '2026-11-12', status: 'Selesai' },
    { id: 's6', jenis: 'masuk', nomor: '123/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Izin Kegiatan', pihak: 'PAC Watulimo', tanggal: '2026-11-11', status: 'Diproses' },
    { id: 's7', jenis: 'masuk', nomor: '122/PC-A/IPNU-TGL/XI/2026', perihal: 'Surat Edaran Administrasi', pihak: 'PW IPPNU Jawa Timur', tanggal: '2026-11-09', status: 'Selesai' },
    { id: 's8', jenis: 'masuk', nomor: '121/PC-A/IPNU-TGL/XI/2026', perihal: 'Undangan Musyawarah Anak Cabang', pihak: 'PAC Karangan', tanggal: '2026-11-07', status: 'Menunggu' },
    { id: 's9', jenis: 'masuk', nomor: '120/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Kerja Sama Pelatihan', pihak: 'SMKN 1 Trenggalek', tanggal: '2026-11-05', status: 'Selesai' },
    { id: 's10', jenis: 'masuk', nomor: '119/PC-A/IPNU-TGL/XI/2026', perihal: 'Undangan Peringatan Hari Santri', pihak: 'Pemkab Trenggalek', tanggal: '2026-11-03', status: 'Selesai' },
    { id: 's11', jenis: 'keluar', nomor: '096/PC-A/IPNU-TGL/XI/2026', perihal: 'Balasan Undangan Rapat Kerja', pihak: 'PC IPNU Kab. Tulungagung', tanggal: '2026-11-18', status: 'Selesai' },
    { id: 's12', jenis: 'keluar', nomor: '095/PC-A/IPNU-TGL/XI/2026', perihal: 'Pengantar Data Anggota 2026', pihak: 'Kemenag Trenggalek', tanggal: '2026-11-16', status: 'Selesai' },
    { id: 's13', jenis: 'keluar', nomor: '094/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Tempat MAKESTA', pihak: 'SMKN 1 Trenggalek', tanggal: '2026-11-14', status: 'Diproses' },
    { id: 's14', jenis: 'keluar', nomor: '093/PC-A/IPNU-TGL/XI/2026', perihal: 'Undangan Rapat Pleno', pihak: 'PAC se-Trenggalek', tanggal: '2026-11-12', status: 'Selesai' },
    { id: 's15', jenis: 'keluar', nomor: '092/PC-A/IPNU-TGL/XI/2026', perihal: 'Laporan Kegiatan LAKMUD IX', pihak: 'PW IPNU Jawa Timur', tanggal: '2026-11-10', status: 'Selesai' },
    { id: 's16', jenis: 'keluar', nomor: '091/PC-A/IPNU-TGL/XI/2026', perihal: 'Permohonan Rekomendasi', pihak: 'PCNU Trenggalek', tanggal: '2026-11-08', status: 'Menunggu' },
];

// Domisili contoh hanya diketahui sampai kecamatan. Jangan mengarang desa.
// Status lama hanya metadata contoh. Pengkaderan dibaca dari relasi peserta.
export const seedAnggota = [
    { id: 'a1', nama: 'Ahmad Fauzan Hidayat', gender: 'L', addressId: 'addr-350301', demoStatus: 'Aktif', joined: 2019 },
    { id: 'a2', nama: 'M. Rizal Fahmi', gender: 'L', addressId: 'addr-350302', demoStatus: 'Aktif', joined: 2021 },
    { id: 'a3', nama: 'Agus Setiawan', gender: 'L', addressId: 'addr-350303', demoStatus: 'Aktif', joined: 2018 },
    { id: 'a4', nama: 'Nur Kholis Majid', gender: 'L', addressId: 'addr-350304', demoStatus: 'Aktif', joined: 2022 },
    { id: 'a5', nama: 'Bagus Dwi Prasetyo', gender: 'L', addressId: 'addr-350305', demoStatus: 'Aktif', joined: 2016 },
    { id: 'a6', nama: 'Syaiful Anam', gender: 'L', addressId: 'addr-350307', demoStatus: 'Aktif', joined: 2017 },
    { id: 'a7', nama: 'M. Fahmi Idris', gender: 'L', addressId: 'addr-350308', demoStatus: 'Non-aktif', joined: 2019 },
    { id: 'a8', nama: 'Dimas Arya Putra', gender: 'L', addressId: 'addr-350309', demoStatus: 'Aktif', joined: 2023 },
    { id: 'a9', nama: 'Nabila Putri Ramadhani', gender: 'P', addressId: 'addr-350301', demoStatus: 'Aktif', joined: 2020 },
    { id: 'a10', nama: 'Siti Nur Aisyah', gender: 'P', addressId: 'addr-350302', demoStatus: 'Aktif', joined: 2022 },
    { id: 'a11', nama: 'Dewi Anggraini', gender: 'P', addressId: 'addr-350303', demoStatus: 'Aktif', joined: 2018 },
    { id: 'a12', nama: 'Lailatul Fitriyah', gender: 'P', addressId: 'addr-350304', demoStatus: 'Aktif', joined: 2021 },
    { id: 'a13', nama: 'Rina Maulida', gender: 'P', addressId: 'addr-350310', demoStatus: 'Aktif', joined: 2023 },
    { id: 'a14', nama: 'Umi Kulsum', gender: 'P', addressId: 'addr-350313', demoStatus: 'Cuti', joined: 2017 },
    { id: 'a15', nama: 'Frida Aulia Rahma', gender: 'P', addressId: 'addr-350312', demoStatus: 'Aktif', joined: 2015 },
    { id: 'a16', nama: 'Ayu Wulandari', gender: 'P', addressId: 'addr-350311', demoStatus: 'Non-aktif', joined: 2022 },
];

export const seedNomorAnggota = [
    ['a1', 'IPNU', '2019.01.00123'],
    ['a2', 'IPNU', '2021.01.00421'],
    ['a3', 'IPNU', '2018.01.00087'],
    ['a4', 'IPNU', '2022.01.00564'],
    ['a5', 'IPNU', '2020.01.00298'],
    ['a6', 'IPNU', '2017.01.00064'],
    ['a7', 'IPNU', '2019.01.00156'],
    ['a8', 'IPNU', '2023.01.00712'],
    ['a9', 'IPPNU', '2020.02.00311'],
    ['a10', 'IPPNU', '2022.02.00602'],
    ['a11', 'IPPNU', '2018.02.00104'],
    ['a12', 'IPPNU', '2021.02.00488'],
    ['a13', 'IPPNU', '2023.02.00745'],
    ['a14', 'IPPNU', '2017.02.00059'],
    ['a15', 'IPPNU', '2019.02.00237'],
    ['a16', 'IPPNU', '2022.02.00519'],
].map(([anggotaId, type, nomor]) => ({ id: `nia-${anggotaId}`, anggotaId, type, nomor }));

export const agenda = [
    { day: '20', month: 'Nov', title: 'Rapat Pleno Pengurus', meta: '19.30 WIB · Sekretariat PC', tone: 'brand' },
    { day: '22', month: 'Nov', title: 'LAKMUD', meta: '20–22 Nov · Aula PCNU', tone: 'accent' },
    { day: '28', month: 'Nov', title: 'Pelantikan PAC Pogalan', meta: '09.00 WIB · Kantor Kecamatan', tone: 'info' },
    { day: '12', month: 'Des', title: 'MAKESTA', meta: '12–14 Des · SMKN 1 Trenggalek', tone: 'brand' },
];

export const notifications = [
    { icon: 'ph-envelope-simple', tone: 'brand', title: '2 surat menunggu disposisi', meta: 'Sekretariat · 10 menit lalu' },
    { icon: 'ph-graduation-cap', tone: 'accent', title: 'Pendaftaran MAKESTA dibuka', meta: 'Kaderisasi · 1 jam lalu' },
    { icon: 'ph-user-plus', tone: 'info', title: '12 anggota baru terverifikasi', meta: 'Keanggotaan · Kemarin' },
];
