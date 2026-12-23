export const MENIT_VERIFIKASI = 5;

export const KANAL_KONTAK = {
    email: {
        label: 'Email', icon: 'ph-envelope-simple', tipeInput: 'email', autocomplete: 'email',
        contoh: 'nama@example.com', pengirimDemo: 'verifikasi@edo.example', error: 'Masukkan alamat email yang valid.',
    },
    whatsapp: {
        label: 'No. WhatsApp', icon: 'ph-whatsapp-logo', tujuan: 'Kotak WhatsApp Demo EDO', error: 'Masukkan nomor WhatsApp yang valid.',
    },
};

// Kosong berarti tidak dipasang; null berarti format tidak valid.
export function normalisasiKontak(jenis, input) {
    if (!Object.hasOwn(KANAL_KONTAK, jenis)) return null;
    const nilai = typeof input === 'string' ? input.trim() : '';
    if (!nilai) return '';
    if (jenis === 'email') {
        return nilai.length <= 254 && /^[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+$/.test(nilai) ? nilai.toLowerCase() : null;
    }

    const rapat = nilai.replace(/[\s()-]/g, '');
    const nomor = rapat.startsWith('0') ? `+62${rapat.slice(1)}` : rapat.startsWith('62') ? `+${rapat}` : rapat;
    return /^\+[1-9]\d{7,14}$/.test(nomor) && !nomor.startsWith('+620') ? nomor : null;
}

export function samarkanKontak(jenis, nilai) {
    return jenis === 'email' ? `${nilai[0]}•••@${nilai.split('@')[1]}` : `•••• ${nilai.slice(-4)}`;
}
