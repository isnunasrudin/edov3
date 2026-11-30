export const PERSURATAN_PATH = '/dashboard/persuratan';
export const EDITOR_SURAT_PATH = `${PERSURATAN_PATH}/tulis`;
export const EDITOR_SURAT_BARU_PATH = `${PERSURATAN_PATH}/tulis-baru`;
export const TEMPLATE_SURAT_PATH = `${PERSURATAN_PATH}/template-surat`;
export const EDITOR_TEMPLATE_SURAT_PATH = `${TEMPLATE_SURAT_PATH}/editor`;
export const TULIS_DARI_TEMPLATE_PATH = `${TEMPLATE_SURAT_PATH}/tulis`;
export const TEMPLATE_SURAT_PUBLIK_PATH = '/template-surat';
export const TULIS_TEMPLATE_PUBLIK_PATH = `${TEMPLATE_SURAT_PUBLIK_PATH}/tulis`;
export const JENIS_SURAT_PATH = '/dashboard/jenis-surat';
export const NOMOR_SERTIFIKAT_PATH = `${PERSURATAN_PATH}/nomor-sertifikat`;
export const PENGATURAN_SERTIFIKAT_PATH = `${NOMOR_SERTIFIKAT_PATH}/pengaturan`;
export const PENGATURAN_PERSURATAN_PATH = `${PERSURATAN_PATH}/pengaturan`;

export const ARSIP_SURAT = {
    masuk: {
        href: `${PERSURATAN_PATH}/surat-masuk`,
        label: 'Surat Masuk',
        icon: 'ph-tray',
        labelTanggal: 'Tanggal diterima',
    },
    keluar: {
        href: `${PERSURATAN_PATH}/surat-keluar`,
        label: 'Surat Keluar',
        icon: 'ph-paper-plane-tilt',
        labelTanggal: 'Tanggal dikirim',
    },
};

// Di edo-old, NomorSurat.code adalah nomor lengkap; A/B/C ada di field klasifikasi.
export const KLASIFIKASI_SURAT = { A: 'Internal', B: 'Eksternal', C: 'Banom' };
export const STATUS_SURAT = ['Menunggu', 'Diproses', 'Selesai'];
export const BATAS_PDF_SURAT_MB = 10;
export const BATAS_NAMA_TEMPLATE_SURAT = 120;

export function tautanTemplateSurat(path, templateId) {
    return templateId ? `${path}?template=${encodeURIComponent(templateId)}` : path;
}

export function kodeArsipSurat(surat) {
    return surat.indeks?.kode ?? surat.klasifikasi ?? '';
}

export function labelKodeSurat(surat) {
    const kode = kodeArsipSurat(surat);
    const nama = surat.indeks?.nama ?? KLASIFIKASI_SURAT[kode];
    return kode && nama ? `${kode} · ${nama}` : '—';
}

export function validasiBerkasSurat(file) {
    if (typeof File === 'undefined' || !(file instanceof File) || file.size === 0) return 'Pilih berkas PDF yang tidak kosong.';
    const isPdf = file.type === 'application/pdf' || (!file.type && /\.pdf$/i.test(file.name));
    if (!isPdf) return 'Berkas surat harus berupa PDF.';
    return file.size > BATAS_PDF_SURAT_MB * 1024 * 1024 ? `Ukuran PDF maksimal ${BATAS_PDF_SURAT_MB} MB.` : '';
}
