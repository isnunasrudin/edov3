export const PRIBADI_PATH = '/dashboard/pribadi';

export const BAGIAN_PRIBADI = {
    beranda: { href: '/dashboard', label: 'Beranda Pribadi', icon: 'ph-house', description: 'Lihat ringkasan data Anda dan pilih Pimpinan yang ingin diwakili.' },
    profil: { href: `${PRIBADI_PATH}/profil`, label: 'Profil Saya', icon: 'ph-user', description: 'Kelola biodata, kontak, dan domisili akun Anda.' },
    pendidikan: { href: `${PRIBADI_PATH}/profil?tab=pendidikan`, label: 'Pendidikan Saya', icon: 'ph-student', description: 'Catat riwayat pendidikan Anda.' },
    pengkaderan: { href: `${PRIBADI_PATH}/pengkaderan`, label: 'Pengkaderan Saya', icon: 'ph-graduation-cap', description: 'Lihat riwayat kegiatan dan daftar kegiatan yang masih terbuka.' },
    keanggotaan: { href: `${PRIBADI_PATH}/keanggotaan`, label: 'Keanggotaan Saya', icon: 'ph-users-three', description: 'Lihat keanggotaan, ajukan keanggotaan baru, atau gunakan jabatan aktif Anda.' },
    kta: { href: `${PRIBADI_PATH}/kta`, label: 'KTA Saya', icon: 'ph-identification-badge', description: 'Lihat Nomor Induk Anggota dan pratinjau kartu milik Anda.' },
};

export const DATA_SAYA = Object.entries(BAGIAN_PRIBADI).filter(([key]) => !['beranda', 'pendidikan'].includes(key)).map(([, bagian]) => bagian);

export function isRuangPribadi(url) {
    const path = String(url ?? '').split(/[?#]/, 1)[0];
    return path === PRIBADI_PATH || path.startsWith(`${PRIBADI_PATH}/`);
}
