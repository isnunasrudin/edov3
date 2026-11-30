import { readonly, shallowReactive } from 'vue';
import { KANAL_KONTAK, MENIT_VERIFIKASI, normalisasiKontak } from '@/utils/kontakAnggota';

const JENIS_KONTAK = Object.keys(KANAL_KONTAK);
const KOSONG = Object.freeze({});

export function buatStoreKontakAnggota({ anggotaById }) {
    const daftarKontak = shallowReactive(new Map());
    const tantangan = new Map();
    let urutan = 0;
    let urutanOtp = Math.floor(Math.random() * 900000);
    const kunci = (anggotaId, jenis) => `${anggotaId}:${jenis}`;

    function kontak(id) {
        return readonly(daftarKontak.get(id) ?? KOSONG);
    }

    function nilaiDipakai(anggotaId, jenis, nilai) {
        return [...daftarKontak].some(([id, record]) => id !== anggotaId && record[jenis]?.nilai === nilai);
    }

    function simpanEmail(anggotaId, input) {
        if (!anggotaById(anggotaId)) return { error: 'Akun demo tidak tersedia.' };
        const nilai = normalisasiKontak('email', input);
        if (nilai === null) return { error: KANAL_KONTAK.email.error };
        if (nilai && nilaiDipakai(anggotaId, 'email', nilai)) return { error: 'Email ini sudah dipakai akun demo lain.' };

        const sebelumnya = kontak(anggotaId);
        if ((sebelumnya.email?.nilai ?? '') === nilai) return { kontak: sebelumnya };
        const berikutnya = { ...sebelumnya };
        if (nilai) berikutnya.email = { nilai, terverifikasiPada: null };
        else delete berikutnya.email;
        tantangan.delete(kunci(anggotaId, 'email'));
        if (Object.keys(berikutnya).length) daftarKontak.set(anggotaId, berikutnya);
        else daftarKontak.delete(anggotaId);
        return { kontak: kontak(anggotaId) };
    }

    function buatTiket(anggotaId, jenis, data) {
        const tiket = Object.freeze({ anggotaId, jenis, ...data, kedaluwarsaPada: Date.now() + MENIT_VERIFIKASI * 60_000 });
        tantangan.set(kunci(anggotaId, jenis), tiket);
        return { tiket };
    }

    function kirimOtpEmailDemo(anggotaId, input) {
        if (!anggotaById(anggotaId)) return { error: 'Verifikasi tidak tersedia.' };
        const email = normalisasiKontak('email', input);
        if (!email) return { error: KANAL_KONTAK.email.error };
        if (nilaiDipakai(anggotaId, 'email', email)) return { error: 'Email ini sudah dipakai akun demo lain.' };
        const lama = kontak(anggotaId).email;
        if (lama?.nilai === email && lama.terverifikasiPada) return { error: 'Email ini sudah terverifikasi.' };

        // Hanya simulasi; gunakan kode baru setiap kirim ulang.
        const kode = String(100000 + urutanOtp++ % 900000);
        return buatTiket(anggotaId, 'email', { email, kode });
    }

    function siapkanPesanWhatsApp(anggotaId) {
        if (!anggotaById(anggotaId)) return { error: 'Verifikasi tidak tersedia.' };
        const kode = (++urutan).toString(36).toUpperCase().padStart(6, '0');
        return buatTiket(anggotaId, 'whatsapp', { tujuan: KANAL_KONTAK.whatsapp.tujuan, pesan: `EDO VERIFIKASI ${kode}` });
    }

    function batalkan(tiket) {
        if (!tiket) return;
        const id = kunci(tiket.anggotaId, tiket.jenis);
        if (tantangan.get(id) === tiket) tantangan.delete(id);
    }

    function aktif(tiket) {
        return !!tiket && tantangan.get(kunci(tiket.anggotaId, tiket.jenis)) === tiket &&
            Date.now() < tiket.kedaluwarsaPada && !!anggotaById(tiket.anggotaId);
    }

    function catatTerverifikasi(tiket, nilai) {
        if (nilaiDipakai(tiket.anggotaId, tiket.jenis, nilai)) return { error: 'Kontak ini sudah dipakai akun demo lain.' };
        const berikutnya = { nilai, terverifikasiPada: new Date().toISOString() };
        daftarKontak.set(tiket.anggotaId, { ...kontak(tiket.anggotaId), [tiket.jenis]: berikutnya });
        batalkan(tiket);
        return { kontak: readonly(berikutnya) };
    }

    function periksaOtpEmail(tiket, kode) {
        if (!aktif(tiket) || tiket.jenis !== 'email') return { error: 'OTP tidak berlaku lagi. Kirim ulang kode.' };
        if (kode !== tiket.kode) return { error: 'Kode OTP salah. Cek Kotak Masuk Demo dan coba lagi.', cobaLagi: true };
        return catatTerverifikasi(tiket, tiket.email);
    }

    // Penerima pesan mencari tiket dari kode pesan dan memperoleh nomor dari metadata pengirim.
    function tangkapPesanWhatsAppDemo({ pengirim, tujuan, pesan }) {
        const tiket = [...tantangan.values()].find((item) => item.jenis === 'whatsapp' && item.pesan === pesan);
        if (!aktif(tiket)) return { error: 'Pesan tidak cocok dengan permintaan aktif. Buat pesan baru.' };
        const nomor = normalisasiKontak('whatsapp', pengirim);
        if (!nomor || tujuan !== tiket.tujuan) return { error: 'Pengirim atau tujuan pesan tidak valid.' };
        return catatTerverifikasi(tiket, nomor);
    }

    function kirimPesanWhatsAppDemo(tiket) {
        if (!aktif(tiket) || tiket.jenis !== 'whatsapp') return { error: 'Pesan tidak berlaku lagi. Buat pesan baru.' };
        // Rentang nomor fiktif 202-555-0100 sampai 0199, tanpa pengiriman ke jaringan.
        const pengirim = Array.from({ length: 100 }, (_, i) => `+120255501${String(i).padStart(2, '0')}`)
            .find((nomor) => !nilaiDipakai(null, 'whatsapp', nomor));
        if (!pengirim) return { error: 'Tidak ada nomor pengirim demo yang tersedia.' };
        return tangkapPesanWhatsAppDemo({ pengirim, tujuan: tiket.tujuan, pesan: tiket.pesan });
    }

    function hapus(anggotaId) {
        daftarKontak.delete(anggotaId);
        for (const jenis of JENIS_KONTAK) tantangan.delete(kunci(anggotaId, jenis));
    }

    return { kontak, simpanEmail, kirimOtpEmailDemo, periksaOtpEmail, siapkanPesanWhatsApp, kirimPesanWhatsAppDemo, batalkan, hapus };
}
