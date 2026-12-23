export const PERSURATAN_PATH = '/sh3d0w/persuratan';
export const EDITOR_SURAT_PATH = `${PERSURATAN_PATH}/tulis`;
export const EDITOR_SURAT_BARU_PATH = `${PERSURATAN_PATH}/tulis-baru`;
export const TEMPLATE_SURAT_PATH = `${PERSURATAN_PATH}/template-surat`;
export const EDITOR_TEMPLATE_SURAT_PATH = `${TEMPLATE_SURAT_PATH}/editor`;
export const TULIS_DARI_TEMPLATE_PATH = `${TEMPLATE_SURAT_PATH}/tulis`;
export const TEMPLATE_SURAT_PUBLIK_PATH = '/template-surat';
export const TULIS_TEMPLATE_PUBLIK_PATH = `${TEMPLATE_SURAT_PUBLIK_PATH}/tulis`;
export const JENIS_SURAT_PATH = '/sh3d0w/jenis-surat';
export const NOMOR_SERTIFIKAT_PATH = `${PERSURATAN_PATH}/nomor-sertifikat`;
export const PENGATURAN_SERTIFIKAT_PATH = `${NOMOR_SERTIFIKAT_PATH}/pengaturan`;
export const PENGATURAN_PERSURATAN_PATH = `${PERSURATAN_PATH}/pengaturan`;
export const PENGESAHAN_PATH = `${PERSURATAN_PATH}/pengesahan`;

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

export const DRAF_SURAT_KELUAR_KEY = 'edo-v2-draf-surat-keluar';
export const TULIS_SURAT_KELUAR_PATH = `${EDITOR_SURAT_BARU_PATH}?arsip=keluar`;

export function siapkanDokumenSurat(template, isian) {
    const escape = (value) => String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    const { perihal, pengirim, penerima, tanggal, nomor, urut, kop } = isian;
    const nilai = {
        'Nomor surat': nomor, 'Nomor urut': urut, Perihal: perihal, 'Nama penerima': penerima,
        'Nama organisasi': kop || pengirim, Pengirim: pengirim, 'Tanggal surat': tanggal,
    };
    const isiTemplate = (html = '') => html
        .replace(/Perihal:\s*Undangan \[Nama kegiatan\]/i, 'Perihal: [Perihal]')
        .replace(/\[([^\]]+)\]/g, (token, key) => Object.hasOwn(nilai, key) ? escape(nilai[key]) : token);
    const rincian = `<p>Tanggal: ${escape(tanggal)}</p><p>Nomor: ${escape(nomor)}</p><p>Perihal: ${escape(perihal)}</p><p>Yth. ${escape(penerima)}</p>`;
    if (!template) {
        return {
            title: perihal,
            pages: [{ id: 'surat-keluar-1', html: `${rincian}<p><br></p>` }],
            settings: { headerHtml: `<p style="text-align:center"><strong>${escape(kop || pengirim)}</strong></p>` },
        };
    }
    const adaTempatNomor = [template.settings.headerHtml, template.settings.footerHtml, ...template.pages.map((page) => page.html)]
        .some((html) => html?.includes('[Nomor surat]'));
    return {
        title: perihal,
        pages: template.pages.map((page, index) => ({
            ...page,
            html: (index === 0 && !adaTempatNomor ? `<p>Nomor: ${escape(nomor)}</p>` : '') + isiTemplate(page.html),
        })),
        settings: { ...template.settings, headerHtml: isiTemplate(template.settings.headerHtml), footerHtml: isiTemplate(template.settings.footerHtml) },
    };
}
