import { readonly, shallowReactive } from 'vue';
import { seedTemplateSurat } from '@/data/templateSurat';
import { BATAS_NAMA_TEMPLATE_SURAT } from '@/utils/persuratan';
import { persuratan } from './dashboard';
import { adminTemplateSuratDemo, akunMasukDemo } from './sessionDemo';

// Editor Surat Baru memuat maksimal 100 halaman. Tolak simpan jika tidak bisa dimuat utuh.
const BATAS_HALAMAN = 100;
const templates = shallowReactive(new Map(seedTemplateSurat.map((row) => [row.id, row])));
const drafSalinan = shallowReactive(new Map());
let sequence = 0;
const kunciNama = (nama) => nama.normalize('NFC').trim().replace(/\s+/g, ' ').toLowerCase();
// Katalog global, tetapi salinan tidak muncul pada akun demo lain atau pada tamu setelah keluar.
const kunciDraf = (id) => `${id}:${akunMasukDemo.value?.id ?? 'tamu'}`;
const baca = (map, id) => map.has(id) ? readonly(map.get(id)) : null;
const byId = (id) => baca(templates, id);
const drafById = (id) => baca(drafSalinan, kunciDraf(id));

function salinDokumen(input, title) {
    if (!Array.isArray(input?.pages) || !input.pages.length || input.pages.length > BATAS_HALAMAN ||
        input.pages.some((page) => typeof page?.id !== 'string' || typeof page.html !== 'string') ||
        !input.settings || typeof input.settings !== 'object' || Array.isArray(input.settings)) return null;

    return {
        title,
        pages: input.pages.map(({ id, html, manualBreak }) => ({ id, html, manualBreak: manualBreak === true })),
        settings: JSON.parse(JSON.stringify(input.settings)),
    };
}

function daftar(jenis = 'admin') {
    const pemilikId = akunMasukDemo.value?.id ?? null;
    return [...templates.values()]
        .filter((row) => row.jenis === jenis && (jenis === 'admin' || row.pemilikId === pemilikId))
        .sort((a, b) => (b.updatedAt ?? 0) - (a.updatedAt ?? 0))
        .map((row) => readonly(row));
}

function bolehKelola(template) {
    if (!template) return false;
    return template.jenis === 'admin'
        ? adminTemplateSuratDemo.value
        : !!akunMasukDemo.value && template.pemilikId === akunMasukDemo.value.id;
}

function klasifikasiTersedia() {
    const pilihan = new Map();
    for (const { aktif, kode, nama, kelompok } of persuratan.penomoran.daftarKode()) {
        if (!aktif) continue;
        const value = `${kelompok}:${kode}`;
        if (!pilihan.has(value)) pilihan.set(value, { value, label: `${kode} — ${nama}` });
    }
    return [...pilihan.values()];
}

function simpan(dokumen, id = null, jenis = 'admin') {
    const pemilikId = jenis === 'saya' ? akunMasukDemo.value?.id ?? null : null;
    if (!['admin', 'saya'].includes(jenis) || (jenis === 'admin' && !adminTemplateSuratDemo.value) || (jenis === 'saya' && !pemilikId)) {
        return { error: jenis === 'saya' ? 'Masuk ke akun demo untuk menyimpan Template Saya.' : 'Template yang disediakan admin hanya dapat dikelola oleh Admin Demo.' };
    }
    const previous = id === null ? null : templates.get(id);
    if (id !== null && (!previous || !bolehKelola(previous) || previous.jenis !== jenis)) return { error: 'Template tidak tersedia atau tidak dapat Anda kelola.' };

    const nama = typeof dokumen?.title === 'string' ? dokumen.title.normalize('NFC').trim() : '';
    if (!nama || nama.length > BATAS_NAMA_TEMPLATE_SURAT) {
        return { error: `Isi nama template (maksimal ${BATAS_NAMA_TEMPLATE_SURAT} karakter).`, field: 'title' };
    }
    if ([...templates.values()].some((row) => row.id !== id && row.jenis === jenis && row.pemilikId === pemilikId && kunciNama(row.dokumen.title) === kunciNama(nama))) {
        return { error: 'Nama ini sudah digunakan pada daftar template Anda.', field: 'title' };
    }

    const klasifikasi = dokumen.klasifikasi;
    if (!klasifikasiTersedia().some((opsi) => opsi.value === klasifikasi)) {
        return { error: 'Pilih klasifikasi surat yang aktif.', field: 'klasifikasi' };
    }

    const snapshot = salinDokumen(dokumen, nama);
    if (!snapshot) return { error: `Template harus berisi 1–${BATAS_HALAMAN} halaman yang dapat dibuka di editor.` };
    const record = { id: id ?? `tmpl-surat-${Date.now()}-${++sequence}`, jenis, pemilikId, klasifikasi, dokumen: snapshot, updatedAt: Date.now() };
    templates.set(record.id, record);
    return { template: byId(record.id) };
}

function bukaDokumen(id, gunakanDraf = false) {
    const template = templates.get(id);
    if (!template) return null;
    const sumber = (gunakanDraf ? drafSalinan.get(kunciDraf(id))?.dokumen : null) ?? template.dokumen;
    return salinDokumen(sumber, sumber.title);
}

function simpanDrafSalinan(id, dokumen) {
    const template = templates.get(id);
    if (!template) return { error: 'Template asal tidak lagi tersedia.' };
    const judul = (typeof dokumen?.title === 'string' ? dokumen.title.trim().slice(0, 180) : '') || template.dokumen.title;
    const snapshot = salinDokumen(dokumen, judul);
    if (!snapshot) return { error: `Draf harus berisi 1–${BATAS_HALAMAN} halaman yang dapat dibuka di editor.` };
    drafSalinan.set(kunciDraf(id), { dokumen: snapshot, updatedAt: Date.now() });
    return { draf: drafById(id) };
}

const hapusDrafSalinan = (id) => drafSalinan.delete(kunciDraf(id));

function hapus(id) {
    const template = templates.get(id);
    if (!bolehKelola(template) || !templates.delete(id)) return false;
    for (const key of drafSalinan.keys()) {
        if (key.startsWith(`${id}:`)) drafSalinan.delete(key);
    }
    return true;
}

export const templateSurat = { daftar, klasifikasiTersedia, byId, drafById, simpan, hapus, bolehKelola, bukaDokumen, simpanDrafSalinan, hapusDrafSalinan };
