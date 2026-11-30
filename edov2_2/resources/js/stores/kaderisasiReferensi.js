import { reactive, readonly } from 'vue';
import { seedKatalogMateri, snapshotMateri } from '@/data/kaderisasi';
import { formalPengkaderan } from '@/data/reference';

export const ADMIN_TYPES = [
    { value: 'tor', label: 'TOR' },
    { value: 'lpj', label: 'LPJ' },
    { value: 'photo', label: 'Dokumentasi' },
    { value: 'other', label: 'Berkas lain' },
];
export const singleAdminFile = (type) => type === 'tor' || type === 'lpj';
export const adminFileKey = (type, session = '') => `${type}:${singleAdminFile(type) ? '' : session.trim().toLowerCase()}`;

const defaults = [
    { key: 'afektif', label: 'Afektif', weight: 33.33, maxScore: 100 },
    { key: 'kognitif', label: 'Kognitif', weight: 33.33, maxScore: 100 },
    { key: 'psikomotorik', label: 'Psikomotorik', weight: 33.34, maxScore: 100 },
];
const defaultTemplate = [
    { key: 'tor', label: 'TOR Kegiatan', type: 'tor', sessionName: '', perMaterial: false },
    { key: 'lpj', label: 'LPJ Kegiatan', type: 'lpj', sessionName: '', perMaterial: false },
    { key: 'opening', label: 'Foto Pembukaan', type: 'photo', sessionName: 'Pembukaan', perMaterial: false },
    { key: 'material', label: 'Foto Materi', type: 'photo', sessionName: '', perMaterial: true },
    { key: 'closing', label: 'Foto Penutupan', type: 'photo', sessionName: 'Penutupan', perMaterial: false },
    { key: 'baiat', label: 'Foto Baiat', type: 'photo', sessionName: 'Baiat', perMaterial: false },
];
const round2 = (value) => Math.round(value * 100) / 100;
const text = (value) => typeof value === 'string' ? value.trim() : '';
const asNumber = (value) => typeof value === 'number' || text(value) ? Number(value) : NaN;
const slug = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const cloneRows = (rows) => rows.map((row) => ({ ...row }));

function normalizeComponents(draft) {
    if (!Array.isArray(draft) || !draft.length) return { error: 'Isi minimal satu komponen nilai.' };
    const keys = new Set();
    const rows = [];
    for (const input of draft) {
        const row = { key: text(input.key), label: text(input.label), weight: round2(asNumber(input.weight)), maxScore: round2(asNumber(input.maxScore)) };
        if (row.key.length > 64 || !slug.test(row.key) || keys.has(row.key)) return { error: 'Key komponen harus unik: gunakan huruf kecil, angka, dan tanda hubung.' };
        if (!row.label || row.label.length > 255) return { error: 'Isi nama setiap komponen, maksimal 255 karakter.' };
        if (!Number.isFinite(row.weight) || !Number.isFinite(row.maxScore) || row.weight <= 0 || row.maxScore <= 0) return { error: 'Bobot dan nilai maksimum setiap komponen harus lebih besar dari nol.' };
        keys.add(row.key);
        rows.push(row);
    }
    if (rows.reduce((sum, row) => sum + Math.round(row.weight * 100), 0) !== 10000) return { error: 'Total bobot harus tepat 100%.' };
    return { rows };
}

export function buatReferensiKaderisasi({ countAssignments, newId, namaNonformal }) {
    const state = reactive({
        catalog: seedKatalogMateri.map((row, index) => ({ ...snapshotMateri(row), id: row.id, active: row.active, order: index + 1, trainingCodes: [...row.trainingCodes] })),
        assessments: new Map(),
        predicates: new Map(),
        templates: new Map(),
    });
    const daftarKatalog = () => state.catalog.slice().sort((a, b) => a.order - b.order || a.nama.localeCompare(b.nama, 'id'));
    const skemaJenjang = (code) => cloneRows(state.assessments.get(code) ?? defaults);
    const predikatJenjang = (code) => cloneRows(state.predicates.get(code) ?? []);
    const templateJenjang = (code) => cloneRows(state.templates.get(code) ?? defaultTemplate);

    function simpanKatalog(input, id = null) {
        if (id !== null && !state.catalog.some((row) => row.id === id)) return { error: 'Materi katalog tidak ditemukan.' };
        const kode = text(input.kode);
        const nama = text(input.nama);
        const nameByGender = { L: text(input.nameByGender?.L), P: text(input.nameByGender?.P) };
        const order = asNumber(input.order);
        const trainingCodes = [...new Set(input.trainingCodes ?? [])];
        if (!kode || kode.length > 64 || !nama || nama.length > 255) return { error: 'Isi kode (maks. 64 karakter) dan nama materi (maks. 255 karakter).' };
        if (Object.values(nameByGender).some((name) => name.length > 255)) return { error: 'Nama materi per jenis kelamin maksimal 255 karakter.' };
        if (state.catalog.some((row) => row.id !== id && row.kode.toLowerCase() === kode.toLowerCase())) return { error: 'Kode materi sudah dipakai.' };
        if (!trainingCodes.length || trainingCodes.some((code) => formalPengkaderan(code)?.shortname !== code)) return { error: 'Pilih minimal satu jenjang formal yang valid.' };
        if (!Number.isSafeInteger(order) || order < 0) return { error: 'Isi urutan sebagai bilangan bulat minimal 0.' };
        const components = normalizeComponents(input.components);
        if (components.error) return components;
        const material = { id: id ?? newId('kat'), kode, nama, nameByGender, description: text(input.description), trainingCodes, order, active: !!input.active, components: components.rows };
        state.catalog = state.catalog.filter((row) => row.id !== id).concat(material);
        return { material };
    }

    function hapusKatalog(id) {
        if (countAssignments(id) > 0 || !state.catalog.some((row) => row.id === id)) return false;
        state.catalog = state.catalog.filter((row) => row.id !== id);
        return true;
    }

    function simpanSkemaJenjang(code, draft) {
        if (formalPengkaderan(code)?.shortname !== code) return { error: 'Pilih jenjang formal.' };
        const result = normalizeComponents(draft);
        if (!result.error) state.assessments.set(code, result.rows);
        return result;
    }

    function simpanPredikat(code, draft) {
        if (formalPengkaderan(code)?.shortname !== code) return { error: 'Pilih jenjang formal.' };
        const rows = (draft ?? []).map((row) => ({ label: text(row.label), min: round2(asNumber(row.min)), max: round2(asNumber(row.max)) }));
        if (rows.some(({ label, min, max }) => !label || label.length > 100 || !Number.isFinite(min) || !Number.isFinite(max) || min < 0 || max > 100 || max < min)) {
            return { error: 'Isi nama predikat dan rentang yang valid antara 0 dan 100.' };
        }
        rows.sort((a, b) => a.min - b.min);
        if (rows.length && (rows[0].min !== 0 || rows.at(-1).max !== 100 || rows.some((row, index) => index > 0 && row.min !== round2(rows[index - 1].max + 0.01)))) {
            return { error: 'Rentang wajib mencakup 0–100 tanpa tumpang tindih atau celah. Mulai rentang berikutnya 0,01 setelah batas atas sebelumnya.' };
        }
        state.predicates.set(code, rows);
        return { rows };
    }

    function simpanTemplate(code, draft) {
        if (!(formalPengkaderan(code)?.shortname === code || namaNonformal().includes(code))) return { error: 'Pilih jenis atau nama event.' };
        const keys = new Set();
        const fileKeys = new Set();
        const rows = [];
        for (const input of draft) {
            const key = text(input.key);
            const label = text(input.label);
            const type = input.type;
            if (!slug.test(key) || key.length > 100 || keys.has(key)) return { error: 'Key item harus unik: gunakan huruf kecil, angka, dan tanda hubung.' };
            if (!label || label.length > 150 || !ADMIN_TYPES.some((entry) => entry.value === type)) return { error: 'Isi nama item (maks. 150 karakter) dan pilih jenis berkas.' };
            const single = singleAdminFile(type);
            const perMaterial = !single && !!input.perMaterial;
            const sessionName = single || perMaterial ? '' : text(input.sessionName);
            if (!single && !perMaterial && (!sessionName || sessionName.length > 100 || sessionName.toLowerCase().startsWith('material:'))) {
                return { error: 'Isi nama sesi maksimal 100 karakter. Awalan material: dicadangkan untuk item per materi.' };
            }
            const fileKey = perMaterial ? `${type}:material:*` : adminFileKey(type, sessionName);
            if (fileKeys.has(fileKey)) return { error: 'Jenis dan sesi yang sama hanya boleh muncul sekali dalam template.' };
            keys.add(key);
            fileKeys.add(fileKey);
            rows.push({ key, label, type, sessionName, perMaterial });
        }
        state.templates.set(code, rows);
        return { rows };
    }

    return {
        daftarKatalog: () => readonly(daftarKatalog()), countAssignments, simpanKatalog, hapusKatalog,
        skemaJenjang, simpanSkemaJenjang, predikatJenjang, simpanPredikat, templateJenjang, simpanTemplate,
    };
}
