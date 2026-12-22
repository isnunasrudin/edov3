import { computed, reactive } from 'vue';
import { AGGREGATES } from '@/data/aggregates';
import { PAC_DATA, seedAnggota, seedNomorAnggota } from '@/data/dashboard';
import { buatStoreKaderisasi } from './kaderisasi';
import { buatStoreKontakAnggota } from './kontakAnggota';
import { buatStorePersuratan } from './persuratan';
import { seedPimpinan } from '@/data/pimpinan';
import { seedJabatan, seedPendidikan, seedPeriode } from '@/data/relations';
import { seedAlamat, seedJenisJabatan } from '@/data/reference';
import { banomFromGender, biodataAnggota, PERNIKAHAN_OPTIONS } from '@/utils/anggota';
import { TINGKAT_PENDIDIKAN, tingkatKampus } from '@/utils/pendidikan';
import { todayISO } from '@/utils/format';
import { BANOM_PIMPINAN, bisaAnggotaBiasa, identitasPimpinan, jabatanBisaJamak, labelPeriode, romawiKepengurusan } from '@/utils/pimpinan';
import { pascalCase } from '@/utils/normalize';

const CONTACT_DEFAULTS = {
    sekretariat: '',
    picture: '',
    website: '',
    instagram: '',
    facebook: '',
    x: '',
    youtube: '',
    tiktok: '',
    email: '',
    telepon: '',
};

const SEED_CONTACTS = {
    'pim-07': {
        website: 'https://pcipnu-trenggalek.or.id',
        instagram: '@pcipnutrenggalek',
        facebook: 'PC IPNU Trenggalek',
        youtube: '@pcipnutrenggalek',
        tiktok: '@pcipnutrenggalek',
        email: 'sekretariat@pcipnu-trenggalek.or.id',
        telepon: '0822-3344-1765',
    },
    'pim-08': {
        website: 'https://pcippnu-trenggalek.or.id',
        instagram: '@pcippnutrenggalek',
        facebook: 'PC IPPNU Trenggalek',
        youtube: '@pcippnutrenggalek',
        tiktok: '@pcippnutrenggalek',
        email: 'sekretariat@pcippnu-trenggalek.or.id',
        telepon: '0822-3344-1766',
    },
};

const pimpinanRecords = reactive(seedPimpinan.map((row) => ({
    ...CONTACT_DEFAULTS,
    ...SEED_CONTACTS[row.id],
    id: row.id,
    org: row.org,
    addressId: row.addressId ?? null,
    sekretariat: row.alamat ?? '',
    // PP/PCI lama belum punya node wilayah pada master lokal.
    legacyIdentity: !row.addressId ? { level: row.level, nama: row.nama, region: row.region } : null,
})));

// Proyeksi kompatibel untuk pembaca lama; identitas tidak disimpan ulang di record.
const pimpinanViews = computed(() => pimpinanRecords.map(({ legacyIdentity, ...row }) => {
    const address = alamatById(row.addressId);
    const identity = identitasPimpinan(address, row.org) ?? legacyIdentity;
    const active = periodeAktif(row.id);
    const latest = periodePimpinan(row.id)[0];

    return {
        ...row,
        ...identity,
        parent: alamatById(address?.parentId)?.nama ?? '—',
        status: active ? 'Aktif' : !latest ? 'Belum ada periode' : latest.selesai < todayISO() ? 'Periode Berakhir' : 'Belum aktif',
    };
}));

function keanggotaanFixture({ nama, mulai, selesai, status, ...row }) {
    const org = seedPimpinan.find((pimpinan) => pimpinan.id === row.pimpinanId)?.org;
    const role = seedJenisJabatan.find((item) => item.org === org && item.nama === nama);

    return {
        ...row,
        roleId: role?.id ?? null,
        status: status === 'Aktif' ? 'OK' : status === 'Selesai' ? 'ALUMNI' : 'SUBMITTED',
    };
}

export const dashboard = reactive({
    anggota: seedAnggota.map(({ id, demoStatus, ...profile }) => ({
        id,
        ...biodataAnggota({ tempatLahir: 'Trenggalek', rt: '01', rw: '02', ...profile }),
        demoStatus,
    })),
    nomorAnggota: seedNomorAnggota.map((item) => ({ ...item })),
    get pimpinan() { return pimpinanViews.value; },
    periode: seedPeriode.map(({ nama, status, skBerkas, ...row }) => ({
        ...row,
        isActive: status === 'Aktif',
        urutanKepengurusan: row.urutanKepengurusan ?? null,
        suratPengesahan: null,
    })),
    jabatan: seedJabatan.map(keanggotaanFixture),
    pendidikan: seedPendidikan.map(({ jenjang, institusi, status, alamat, ...row }) => ({
        ...row,
        tingkat: jenjang === 'SMA/SMK/MA' ? 'SLTA' : jenjang,
        nama: institusi,
        statusContoh: status,
        alamatContoh: alamat,
    })),
    pacData: PAC_DATA,
    jenisJabatan: seedJenisJabatan.map((item) => ({ ...item })),
    alamat: seedAlamat.map((item) => ({ ...item })),
});

export const kontakAnggota = buatStoreKontakAnggota({ anggotaById });

export const persuratan = buatStorePersuratan({
    pimpinanById,
    pimpinanByAlamat: (addressId, banom) => dashboard.pimpinan.find((row) => row.addressId === addressId && row.org === banom),
    alamatRantai,
    periodePimpinan,
    programById: (id) => kaderisasi.programById(id),
    daftarPenyelenggara: (id) => kaderisasi.daftarPenyelenggara(id),
    daftarPeserta: (id) => kaderisasi.daftarPeserta(id),
});
export const kaderisasi = buatStoreKaderisasi({
    anggotaById,
    pimpinanById,
    punyaNomorSertifikat: persuratan.punyaNomorSertifikat,
    nomorSertifikatPeserta: persuratan.nomorSertifikatPeserta,
    bolehUbahPenyelenggaraSertifikat: persuratan.bolehUbahPenyelenggaraSertifikat,
});

export const totalAnggota = AGGREGATES.anggota;
export const totalSuratMasuk = AGGREGATES.suratMasuk;
export const totalSuratKeluar = AGGREGATES.suratKeluar;

export const pendingSurat = computed(
    () => persuratan.arsip.filter((item) => item.status === 'Menunggu').length,
);

export const totalPimpinan = computed(() => dashboard.pimpinan.length);
export const totalPimpinanAgregat = AGGREGATES.pimpinan;
export const totalPeriode = computed(() => dashboard.periode.length);
export const totalJabatan = computed(() => dashboard.jabatan.length);
export const totalPendidikan = computed(() => dashboard.pendidikan.length);
export const totalJenisJabatan = computed(() => dashboard.jenisJabatan.length);
export const totalAlamat = computed(() => dashboard.alamat.length);

let structureSequence = 0;
function structureId(prefix) {
    return `${prefix}-${Date.now()}-${++structureSequence}`;
}

function insert(list, payload, prefix) {
    const item = { id: `${prefix}-${Date.now()}`, ...payload };
    list.unshift(item);
    return item;
}

function update(list, id, payload) {
    const index = list.findIndex((item) => item.id === id);
    if (index === -1) return null;

    const item = { ...list[index], ...payload, id };
    list[index] = item;
    return item;
}

function remove(list, id) {
    const index = list.findIndex((item) => item.id === id);
    if (index === -1) return false;

    list.splice(index, 1);
    return true;
}

/* ============================ JENIS JABATAN ============================ */
export function jenisJabatanById(id) {
    return dashboard.jenisJabatan.find((item) => item.id === id) ?? null;
}

export function addJenisJabatan(payload) {
    return insert(dashboard.jenisJabatan, { ...payload, nama: pascalCase(payload.nama), id: structureId('jj') }, 'jj');
}

export function jenisJabatanDipakai(id) {
    return dashboard.jabatan.some((row) => row.roleId === id);
}

export function updateJenisJabatan(id, payload) {
    const previous = jenisJabatanById(id);
    if (!previous) return null;

    const normalized = { ...payload, nama: pascalCase(payload.nama) };

    if (previous.default && (normalized.nama !== previous.nama || !normalized.aktif)) return null;
    if ((previous.default || jenisJabatanDipakai(id)) && ['org', 'kode', 'tipe', 'hanyaPrPk'].some((key) => normalized[key] !== previous[key])) return null;

    return update(dashboard.jenisJabatan, id, normalized);
}

export function deleteJenisJabatan(id) {
    const item = jenisJabatanById(id);
    if (!item || item.default || jenisJabatanDipakai(id)) return false;

    return remove(dashboard.jenisJabatan, id);
}

/* ============================ ALAMAT ============================ */
export function alamatById(id) {
    return dashboard.alamat.find((item) => item.id === id) ?? null;
}

export function alamatChildren(parentId) {
    return dashboard.alamat.filter((item) => item.parentId === parentId);
}

export function alamatRantai(id) {
    const nodes = [];
    let current = alamatById(id);

    while (current) {
        nodes.unshift(current);
        current = current.parentId ? alamatById(current.parentId) : null;
    }

    return nodes;
}

export function alamatPath(id) {
    return alamatRantai(id).map((node) => node.nama);
}

export function addAlamat(payload) {
    return insert(dashboard.alamat, { ...payload, nama: pascalCase(payload.nama) }, 'addr');
}

export function updateAlamat(id, payload) {
    return update(dashboard.alamat, id, { nama: pascalCase(payload.nama), kode: payload.kode });
}

export function alamatDipakai(id) {
    return dashboard.anggota.some((row) => row.addressId === id) ||
        pimpinanRecords.some((row) => row.addressId === id);
}

export function deleteAlamat(id) {
    if (alamatChildren(id).length || alamatDipakai(id)) return false;

    return remove(dashboard.alamat, id);
}

/* ============================ ANGGOTA ============================ */
export function niaAnggota(id) {
    return dashboard.nomorAnggota.find((row) =>
        row.anggotaId === id && ['IPNU', 'IPPNU'].includes(row.type),
    )?.nomor ?? null;
}

export function ringkasanAnggota(anggota) {
    return {
        banom: banomFromGender(anggota.gender),
        nia: niaAnggota(anggota.id),
        kecamatan: alamatRantai(anggota.addressId).find((row) => row.tingkat === 'kecamatan') ?? null,
    };
}

export function alasanGenderTerkunci(id) {
    if (!id) return '';
    const hasMembership = dashboard.jabatan.some((row) => row.anggotaId === id);
    const hasNumber = dashboard.nomorAnggota.some((row) => row.anggotaId === id);

    if (hasMembership && hasNumber) return 'keanggotaan dan nomor anggota';
    if (hasMembership) return 'keanggotaan';
    if (hasNumber) return 'nomor anggota';
    return '';
}

export function simpanBiodataAnggota(input, id = null) {
    const previous = id === null ? null : anggotaById(id);
    if (id !== null && !previous) return { errors: { form: 'Data anggota tidak ditemukan.' } };

    const payload = biodataAnggota(input);
    const errors = {};

    if (!payload.nama || payload.nama.length > 60) errors.nama = 'Isi nama lengkap, maksimal 60 karakter.';
    if (!banomFromGender(payload.gender)) {
        errors.gender = 'Pilih jenis kelamin.';
    } else if (previous && previous.gender !== payload.gender && alasanGenderTerkunci(id)) {
        errors.gender = 'Jenis kelamin tidak dapat diubah dari biodata setelah ada keanggotaan atau nomor anggota.';
    }
    if (payload.nik && !/^\d{16}$/.test(payload.nik)) errors.nik = 'NIK harus terdiri dari 16 digit.';

    const currentYear = Number(todayISO().slice(0, 4));
    if (payload.joined !== null && (!Number.isInteger(payload.joined) || payload.joined < 1954 || payload.joined > currentYear)) {
        errors.joined = `Isi tahun masuk antara 1954 dan ${currentYear}, atau kosongkan.`;
    }

    const address = alamatById(payload.addressId);
    const unchangedLegacyAddress = address?.tingkat === 'kecamatan' && previous?.addressId === payload.addressId;
    if (address?.tingkat !== 'desa' && !unchangedLegacyAddress) {
        errors.addressId = 'Pilih domisili sampai desa/kelurahan.';
    }

    for (const key of ['rt', 'rw']) {
        if (payload[key] && !/^\d{1,2}$/.test(payload[key])) errors[key] = 'Isi 1–2 digit angka.';
    }
    if (payload.pernikahan && !PERNIKAHAN_OPTIONS.some((option) => option.value === payload.pernikahan)) {
        errors.pernikahan = 'Pilih status pernikahan yang tersedia.';
    }

    if (Object.keys(errors).length) return { errors };

    return { anggota: previous ? update(dashboard.anggota, id, payload) : insert(dashboard.anggota, payload, 'a') };
}

export function buatAkunDemo({ nama, gender, programId = null }) {
    // Registrasi baru hanya menginisialisasi identitas; domisili dilengkapi di Profil Saya.
    const payload = biodataAnggota({ nama, gender });
    if (!payload.nama || payload.nama.length > 60 || !banomFromGender(payload.gender)) {
        return { error: 'Lengkapi nama dan jenis kelamin sebelum mendaftar.' };
    }
    const anggota = insert(dashboard.anggota, { ...payload, id: structureId('a') }, 'a');
    if (programId !== null) {
        const result = kaderisasi.daftarMandiri(programId, anggota.id);
        if (result.error) {
            remove(dashboard.anggota, anggota.id);
            return { error: result.error };
        }
    }
    return { anggota };
}

export function deleteAnggota(id) {
    if (!anggotaById(id) || kaderisasi.alasanAnggotaTerkait(id) || !kaderisasi.lepasPesertaAnggota(id)) return false;

    dashboard.pendidikan = dashboard.pendidikan.filter((item) => item.anggotaId !== id);
    dashboard.jabatan = dashboard.jabatan.filter((item) => item.anggotaId !== id);
    dashboard.nomorAnggota = dashboard.nomorAnggota.filter((item) => item.anggotaId !== id);
    kontakAnggota.hapus(id);
    return remove(dashboard.anggota, id);
}

/* ============================ PENDIDIKAN ============================ */
export function pendidikanAnggota(anggotaId) {
    return dashboard.pendidikan.filter((row) => row.anggotaId === anggotaId)
        .sort((a, b) => b.tahunSelesai - a.tahunSelesai || b.tahunMulai - a.tahunMulai);
}

export function simpanPendidikan(anggotaId, input, id = null) {
    const previous = pendidikanAnggota(anggotaId).find((row) => row.id === id);
    if (!anggotaById(anggotaId) || (id !== null && !previous)) return { errors: { form: 'Riwayat pendidikan tidak ditemukan.' } };

    const tingkat = input.tingkat;
    const knownLevel = TINGKAT_PENDIDIKAN.some((option) => option.value === tingkat);
    const legacyLevel = !knownLevel && previous?.tingkat === tingkat && !!tingkat;
    const payload = {
        anggotaId, tingkat,
        nama: pascalCase(input.nama),
        jurusan: tingkatKampus(tingkat) || tingkat === 'SLTA' || legacyLevel ? pascalCase(input.jurusan) : '',
        tahunMulai: Number(input.tahunMulai),
        tahunSelesai: Number(input.tahunSelesai),
    };
    const errors = {};
    if (!knownLevel && !legacyLevel) errors.tingkat = 'Pilih tingkat pendidikan.';
    if (!payload.nama) errors.nama = 'Isi nama institusi.';
    if (tingkatKampus(tingkat) && !payload.jurusan) errors.jurusan = 'Jurusan wajib untuk perguruan tinggi.';
    for (const key of ['tahunMulai', 'tahunSelesai']) {
        if (!/^\d{4}$/.test(String(input[key] ?? '')) || payload[key] < 1000) errors[key] = 'Isi tahun empat digit.';
    }
    if (!errors.tahunMulai && !errors.tahunSelesai && payload.tahunSelesai <= payload.tahunMulai) {
        errors.tahunSelesai = 'Tahun selesai harus setelah tahun mulai.';
    }
    if (Object.keys(errors).length) return { errors };
    const education = previous ? update(dashboard.pendidikan, id, payload) : insert(dashboard.pendidikan, { id: structureId('pend'), ...payload }, 'pend');
    return { education };
}

export function hapusPendidikan(anggotaId, id) {
    return pendidikanAnggota(anggotaId).some((row) => row.id === id) && remove(dashboard.pendidikan, id);
}

/* ============================ PIMPINAN ============================ */
export function buatPimpinan({ addressId, isKomisariat, komisariatName, banoms }) {
    const parent = alamatById(addressId);
    const organisations = Array.isArray(banoms) ? [...new Set(banoms)] : [];
    const instansi = pascalCase(komisariatName);
    const errors = {};

    if (!identitasPimpinan(parent, 'IPNU') || parent.tingkat === 'komisariat') errors.addressId = 'Pilih wilayah dari master alamat.';
    if (!organisations.length || organisations.some((org) => !BANOM_PIMPINAN.includes(org))) errors.banoms = 'Pilih IPNU, IPPNU, atau keduanya.';
    if (isKomisariat && (!instansi || instansi.length > 120)) errors.komisariatName = 'Isi nama instansi, maksimal 120 karakter.';
    if (Object.keys(errors).length) return { errors };

    let address = isKomisariat
        ? alamatChildren(parent.id).find((node) => node.tingkat === 'komisariat' && node.nama.toLowerCase() === instansi.toLowerCase())
        : parent;

    const duplicates = address ? organisations.filter((org) =>
        pimpinanRecords.some((row) => row.addressId === address.id && row.org === org),
    ) : [];
    if (duplicates.length) return { errors: { banoms: `Pimpinan ${duplicates.join(' dan ')} sudah terdaftar untuk wilayah atau instansi ini.` } };

    if (!address) {
        const id = structureId('addr-kom');
        address = addAlamat({ id, parentId: parent.id, tingkat: 'komisariat', nama: instansi, kode: `${parent.kode}-${id}` });
    }

    const ids = organisations.map((org) => {
        const id = structureId('pim');
        pimpinanRecords.unshift({ ...CONTACT_DEFAULTS, id, org, addressId: address.id });
        return id;
    });

    return { pimpinans: ids.map(pimpinanById) };
}

export function simpanInformasiPimpinan(id, input) {
    const payload = Object.fromEntries(Object.keys(CONTACT_DEFAULTS).map((key) => [key, String(input[key] ?? '').trim()]));
    payload.sekretariat = pascalCase(payload.sekretariat);
    payload.facebook = pascalCase(payload.facebook);
    const saved = update(pimpinanRecords, id, payload);
    return saved ? pimpinanById(id) : null;
}

export function pimpinanDipakai(id) {
    return kaderisasi.punyaPenyelenggara(id) || persuratan.merujukPimpinan(id);
}

export function deletePimpinan(id) {
    if (pimpinanDipakai(id) || !remove(pimpinanRecords, id)) return false;

    dashboard.periode = dashboard.periode.filter((row) => row.pimpinanId !== id);
    dashboard.jabatan = dashboard.jabatan.filter((row) => row.pimpinanId !== id);
    return true;
}

/* ============================ PERIODE (KONTEKS PIMPINAN) ============================ */
export function periodePimpinan(pimpinanId) {
    return dashboard.periode.filter((row) => row.pimpinanId === pimpinanId)
        .sort((a, b) => b.mulai.localeCompare(a.mulai));
}

function tanggalValid(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const date = new Date(`${value}T00:00:00Z`);
    return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

export function simpanPeriode(pimpinanId, { mulai, selesai, suratPengesahan, urutanKepengurusan }, id = null) {
    const previous = id === null ? null : periodeById(id);
    if (!pimpinanById(pimpinanId) || (id !== null && previous?.pimpinanId !== pimpinanId)) {
        return { errors: { form: 'Periode ini tidak tersedia untuk pimpinan tersebut.' } };
    }

    const errors = {};
    const inputUrutan = urutanKepengurusan === undefined ? previous?.urutanKepengurusan : urutanKepengurusan;
    const kosong = inputUrutan == null || inputUrutan === '';
    if (!kosong && !romawiKepengurusan(inputUrutan)) errors.urutanKepengurusan = 'Isi urutan kepengurusan dengan bilangan bulat 1–3999.';
    if (!tanggalValid(mulai)) errors.mulai = 'Pilih tanggal mulai yang valid.';
    if (!tanggalValid(selesai) || selesai < mulai) errors.selesai = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    if (suratPengesahan != null && (typeof File === 'undefined' || !(suratPengesahan instanceof File) ||
        !['application/pdf', 'image/jpeg', 'image/png'].includes(suratPengesahan.type) || suratPengesahan.size > 5 * 1024 * 1024)) {
        errors.suratPengesahan = 'Gunakan PDF, JPG, atau PNG dengan ukuran maksimal 5 MB.';
    }
    if (Object.keys(errors).length) return { errors };

    const periods = periodePimpinan(pimpinanId).filter((row) => row.id !== id);
    const urutan = kosong ? null : Number(inputUrutan);
    if (urutan !== null && periods.some((row) => row.urutanKepengurusan === urutan)) {
        return { errors: { urutanKepengurusan: `Kepengurusan ke-${urutan} sudah tercatat pada periode lain di pimpinan ini.` } };
    }
    const label = labelPeriode({ mulai, selesai });
    if (periods.some((row) => labelPeriode(row) === label)) {
        return { errors: { mulai: `Periode ${label} sudah terdaftar.` } };
    }
    const overlap = periods.find((row) => mulai <= row.selesai && selesai >= row.mulai);
    if (overlap) return { errors: { mulai: `Rentang beririsan dengan periode ${labelPeriode(overlap)}.` } };

    const payload = { mulai, selesai, urutanKepengurusan: urutan, suratPengesahan: suratPengesahan ?? null };
    return {
        periode: previous
            ? update(dashboard.periode, id, payload)
            : insert(dashboard.periode, { ...payload, id: structureId('per'), pimpinanId, isActive: false }, 'per'),
    };
}

export function aktifkanPeriode(pimpinanId, id) {
    const target = periodeById(id);
    if (!target || target.pimpinanId !== pimpinanId || target.isActive) return false;

    for (const period of periodePimpinan(pimpinanId)) period.isActive = period.id === id;
    for (const row of dashboard.jabatan) {
        if (row.pimpinanId !== pimpinanId) continue;
        const periode = periodeById(row.periodeId);
        if (row.status === 'OK' && periode && periode.mulai < target.mulai) row.status = 'ALUMNI';
        else if (row.status === 'ALUMNI' && row.periodeId === id) row.status = 'OK';
    }

    return true;
}

export function detachPeriode(id) {
    if (dashboard.jabatan.some((row) => row.periodeId === id)) return false;

    return remove(dashboard.periode, id);
}

/* ============================ JABATAN (RELASI) ============================ */
function validasiKeanggotaan(row, rows, previousRoleId = null) {
    const anggota = anggotaById(row.anggotaId);
    const pimpinan = pimpinanById(row.pimpinanId);
    const periode = periodeById(row.periodeId);
    const role = jenisJabatanById(row.roleId);
    const errors = {};

    if (!anggota) errors.anggotaId = 'Pilih anggota.';
    if (!pimpinan) errors.pimpinanId = 'Pilih pimpinan.';
    else if (anggota && banomFromGender(anggota.gender) !== pimpinan.org) errors.form = 'Banom anggota dan pimpinan harus sama.';
    if (!periode || periode.pimpinanId !== row.pimpinanId) errors.periodeId = 'Pilih periode milik pimpinan tersebut.';
    if (!role || role.org !== pimpinan?.org || (!role.aktif && role.id !== previousRoleId)) errors.roleId = 'Pilih jabatan yang tersedia untuk banom pimpinan.';
    else if ((role.tipe === 'Anggota' || role.hanyaPrPk) && !bisaAnggotaBiasa(pimpinan)) errors.roleId = 'Jabatan ini hanya dapat dipakai di PR/PK.';
    if (Object.keys(errors).length) return errors;

    const others = rows.filter((other) => other.id !== row.id && other.pimpinanId === row.pimpinanId && other.periodeId === row.periodeId);
    if (others.some((other) => other.anggotaId === row.anggotaId)) {
        errors.form = `${anggota.nama} sudah tercatat pada pimpinan dan periode tersebut.`;
    } else if (!jabatanBisaJamak(role)) {
        const occupant = others.find((other) => other.roleId === role.id);
        if (occupant) errors.roleId = `${role.nama} pada periode ini sudah diisi oleh ${anggotaById(occupant.anggotaId)?.nama ?? occupant.namaEksternal ?? 'pengurus lain'}.`;
    }

    return errors;
}

export function simpanKeanggotaan(input, id = null) {
    const previous = id === null ? null : dashboard.jabatan.find((row) => row.id === id);
    if (id !== null && !previous?.anggotaId) return { errors: { form: 'Keanggotaan ini tidak dapat diubah.' } };

    const row = previous ? { ...previous, roleId: input.roleId } : {
        anggotaId: input.anggotaId,
        pimpinanId: input.pimpinanId,
        periodeId: input.periodeId,
        roleId: input.roleId,
        status: 'SUBMITTED',
    };
    const errors = validasiKeanggotaan(row, dashboard.jabatan, previous?.roleId);
    if (Object.keys(errors).length) return { errors };

    return { keanggotaan: previous ? update(dashboard.jabatan, id, row) : insert(dashboard.jabatan, { ...row, id: structureId('jab') }, 'jab') };
}

export function ubahStatusKeanggotaan(pimpinanId, id, action) {
    const row = dashboard.jabatan.find((item) => item.id === id && item.pimpinanId === pimpinanId && item.anggotaId);
    if (!row) return null;

    if (action === 'approve' && ['SUBMITTED', 'INVITED'].includes(row.status)) {
        const active = periodeAktif(pimpinanId);
        const periode = periodeById(row.periodeId);
        if (!periode || periode.pimpinanId !== pimpinanId) return null;
        row.status = active && periode.mulai < active.mulai ? 'ALUMNI' : 'OK';
    } else if (action === 'submit' && row.status === 'OK') {
        row.status = 'SUBMITTED';
    } else return null;

    return row;
}

export function pindahKeanggotaan(pimpinanId, sourceId, targetId, ids) {
    const source = periodeById(sourceId);
    const target = periodeById(targetId);
    if (!source || !target || source.pimpinanId !== pimpinanId || target.pimpinanId !== pimpinanId || sourceId === targetId) {
        return { error: 'Periode asal dan tujuan harus berbeda dan milik pimpinan yang sama.' };
    }

    const selected = new Set(ids);
    const members = dashboard.jabatan.filter((row) => selected.has(row.id) && row.pimpinanId === pimpinanId && row.periodeId === sourceId && row.anggotaId);
    if (!members.length || members.length !== selected.size) return { error: 'Pilihan sudah berubah. Pilih kembali pengurus atau anggota dari periode asal.' };

    const others = dashboard.jabatan.filter((row) => row.periodeId === targetId);
    for (const member of members) {
        const candidate = { ...member, periodeId: targetId };
        const errors = validasiKeanggotaan(candidate, others, member.roleId);
        if (Object.keys(errors).length) return { error: Object.values(errors)[0] };
        others.push(candidate);
    }

    dashboard.jabatan = dashboard.jabatan.map((row) => selected.has(row.id) ? { ...row, periodeId: targetId } : row);
    return { count: members.length };
}

export function detachJabatan(id) {
    if (!dashboard.jabatan.some((row) => row.id === id && row.anggotaId)) return false;

    return remove(dashboard.jabatan, id);
}

/* ============================ HELPERS ============================ */
export function anggotaById(id) {
    return dashboard.anggota.find((item) => item.id === id) ?? null;
}

export function pimpinanById(id) {
    return dashboard.pimpinan.find((item) => item.id === id) ?? null;
}

export function periodeById(id) {
    return dashboard.periode.find((item) => item.id === id) ?? null;
}

export function periodeAktif(pimpinanId) {
    return dashboard.periode.find((row) => row.pimpinanId === pimpinanId && row.isActive) ?? null;
}

function namaPengurusHarian(periodeId, kodeJabatan) {
    const periode = periodeById(periodeId);
    const pimpinan = periode && pimpinanById(periode.pimpinanId);
    if (!pimpinan) return '—';

    const code = `${pimpinan.org.toLowerCase()}.ph.${kodeJabatan}`;
    const row = dashboard.jabatan.find((row) => row.periodeId === periodeId &&
        (row.status === 'OK' || (!periode.isActive && row.status === 'ALUMNI')) &&
        jenisJabatanById(row.roleId)?.kode === code,
    );

    return anggotaById(row?.anggotaId)?.nama ?? row?.namaEksternal ?? '—';
}

export function ketuaPeriode(periodeId) {
    return namaPengurusHarian(periodeId, 'ketua');
}

export function sekretarisPeriode(periodeId) {
    return namaPengurusHarian(periodeId, 'sekretaris');
}

export function jumlahPengurusPeriode(periodeId) {
    return dashboard.jabatan.filter((row) => row.periodeId === periodeId).length;
}

export function ketuaPimpinan(pimpinanId) {
    const periode = periodeAktif(pimpinanId);
    return periode ? ketuaPeriode(periode.id) : '—';
}

export function sekretarisPimpinan(pimpinanId) {
    const periode = periodeAktif(pimpinanId);
    return periode ? sekretarisPeriode(periode.id) : '—';
}

export function jumlahPengurusPimpinan(pimpinanId) {
    const periode = periodeAktif(pimpinanId);
    return periode ? jumlahPengurusPeriode(periode.id) : 0;
}

export function labelPeriodePimpinan(pimpinanId) {
    return labelPeriode(periodeAktif(pimpinanId));
}
