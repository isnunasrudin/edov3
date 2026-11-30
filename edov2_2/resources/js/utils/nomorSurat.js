import { romawiKepengurusan } from './pimpinan';

export const KELOMPOK_KODE = { umum: 'Umum', khusus: 'Khusus', bersama: 'Bersama' };
export const LINGKUP_KODE = { IPNU: 'IPNU', IPPNU: 'IPPNU', BERSAMA: 'Bersama (IPNU–IPPNU)' };
export const TOKEN_SURAT_BERSAMA = {
    urut_bersama: 'Nomor IPNU lalu IPPNU; jika sama, tampil satu kali', tingkat: 'Tingkat kedua penerbit', kode: 'Kode indeks',
    periode_ipnu: 'Urutan kepengurusan IPNU dalam angka Romawi', periode_ippnu: 'Urutan kepengurusan IPPNU dalam angka Romawi',
    bulan: 'Bulan angka', bulan_romawi: 'Bulan Romawi', tahun: 'Tahun empat digit', tahun_2: 'Dua digit terakhir tahun',
};
export const TEMPLATE_SURAT_BERSAMA = '{urut_bersama}/{tingkat}/{kode}/{periode_ipnu}-{periode_ippnu}/{bulan_romawi}/{tahun}';
const TOKEN_UMUM = {
    urut: 'Nomor urut', tingkat: 'Tingkat penerbit (PC, PAC, dst.)',
    periode: 'Urutan kepengurusan dalam angka Romawi (mis. XX)', tahun_lahir: 'Tahun lahir organisasi (7354/7455)',
    banom: 'IPNU atau IPPNU', bulan: 'Bulan angka (01–12)', bulan_romawi: 'Bulan Romawi',
    tahun: 'Tahun empat digit', tahun_2: 'Dua digit terakhir tahun',
};
export const TOKEN_NOMOR = { ...TOKEN_UMUM, kode: 'Kode indeks' };
export const TOKEN_SERTIFIKAT = {
    ...TOKEN_UMUM, kegiatan: 'Jenis pengkaderan (mis. MAKESTA)', id_kegiatan: 'ID kegiatan di EDO (opsional, bukan pembeda seri)',
};
const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
const LAHIR = { IPNU: '7354', IPPNU: '7455' };
const TOKEN_PATTERN = /\{([^{}]*)\}/g;

export function templateNomorDefault(banom) {
    return banom === 'IPPNU'
        ? '{urut}/{tingkat}/{kode}/{tahun_lahir}/{periode}/{bulan_romawi}/{tahun}'
        : '{urut}/{tingkat}/{kode}/{periode}/{tahun_lahir}/{bulan_romawi}/{tahun_2}';
}

export const TEMPLATE_SERTIFIKAT_DEFAULT = '{urut}/SERT/{kegiatan}/{banom}/{bulan_romawi}/{tahun}';

export function tanggalSuratValid(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value ?? '')) return false;
    const date = new Date(`${value}T00:00:00Z`);
    return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

export function validasiTemplateNomor(template, reset, dokumen = 'surat') {
    if (/[\r\n\t]/.test(template)) return 'Tulis format dalam satu baris.';
    const tokens = [...template.matchAll(TOKEN_PATTERN)].map((match) => match[1]);
    const tersedia = dokumen === 'bersama' ? TOKEN_SURAT_BERSAMA : dokumen === 'sertifikat' ? TOKEN_SERTIFIKAT : TOKEN_NOMOR;
    if (!template || template.length > 160 || /[{}]/.test(template.replace(TOKEN_PATTERN, '')) || tokens.some((key) => !Object.hasOwn(tersedia, key))) {
        return 'Gunakan komponen dalam kurung kurawal sesuai daftar. Panjang format maksimal 160 karakter.';
    }
    if (dokumen === 'bersama') {
        if (tokens.filter((key) => key === 'urut_bersama').length !== 1) return 'Sertakan tepat satu {urut_bersama}.';
        if (!['kode', 'periode_ipnu', 'periode_ippnu'].every((key) => tokens.includes(key)) || !tokens.some((key) => ['tahun', 'tahun_2'].includes(key))) {
            return 'Sertakan kode, periode kedua penerbit, dan tahun agar nomor tetap berbeda saat seri di-reset.';
        }
        return '';
    }
    if (tokens.filter((key) => key === 'urut').length !== 1) return 'Sertakan tepat satu {urut}.';
    if (dokumen === 'surat' && !tokens.includes('kode')) return 'Sertakan komponen {kode}.';
    if (dokumen === 'sertifikat' && !tokens.includes('kegiatan')) return 'Sertakan {kegiatan} untuk membedakan seri tiap jenis pengkaderan.';
    if (reset === 'tahun' && !tokens.some((key) => ['tahun', 'tahun_2'].includes(key))) return 'Reset tahunan membutuhkan {tahun} atau {tahun_2} di dalam format.';
    if (reset === 'periode' && !tokens.includes('periode')) return 'Reset per periode membutuhkan {periode} di dalam format.';
    return '';
}

export function formatNomorSurat(aturan, { urut, tingkat, kode, urutanKepengurusan, banom, tanggal, kegiatan, idKegiatan }) {
    const [tahun, bulan] = tanggal.split('-');
    const parts = {
        urut: String(urut).padStart(aturan.digit, '0'), tingkat, kode, periode: romawiKepengurusan(urutanKepengurusan), banom,
        tahun_lahir: LAHIR[banom], bulan, bulan_romawi: ROMAWI[Number(bulan) - 1], tahun, tahun_2: tahun.slice(-2),
        kegiatan, id_kegiatan: idKegiatan,
    };
    return aturan.template.replace(TOKEN_PATTERN, (_, key) => parts[key] ?? '');
}

export function formatNomorSuratBersama(template, { ipnu, ippnu, tingkat, kode, tanggal }) {
    const [tahun, bulan] = tanggal.split('-');
    const awal = String(ipnu.urut).padStart(ipnu.digit, '0');
    const akhir = String(ippnu.urut).padStart(ippnu.digit, '0');
    const parts = {
        urut_bersama: ipnu.urut === ippnu.urut ? awal : `${awal}-${akhir}`, tingkat, kode,
        periode_ipnu: romawiKepengurusan(ipnu.urutanKepengurusan), periode_ippnu: romawiKepengurusan(ippnu.urutanKepengurusan),
        bulan, bulan_romawi: ROMAWI[Number(bulan) - 1], tahun, tahun_2: tahun.slice(-2),
    };
    return template.replace(TOKEN_PATTERN, (_, key) => parts[key] ?? '');
}

export function penerbitNomorSurat(penomoran) {
    if (!penomoran) return [];
    return penomoran.alokasi ? penomoran.alokasi.map((row) => row.penerbitId) : [penomoran.penerbitId];
}
