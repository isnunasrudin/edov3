import { reactive, readonly } from 'vue';
import { seedSurat } from '@/data/dashboard';
import { BANOM_PIMPINAN } from '@/utils/pimpinan';
import { ARSIP_SURAT, STATUS_SURAT, labelKodeSurat, validasiBerkasSurat } from '@/utils/persuratan';
import { penerbitNomorSurat, tanggalSuratValid } from '@/utils/nomorSurat';
import { buatPenomoranSurat } from './penomoranSurat';
import { buatPenomoranSertifikat } from './penomoranSertifikat';

const CABANG_TRENGGALEK_ADDRESS_ID = 'addr-3503';
const TINGKAT_BAWAH_CABANG = ['PAC', 'PR', 'PK'];
const text = (value) => typeof value === 'string' ? value.trim() : '';

function arsipContoh({ pihak, tanggal, ...item }) {
    // Fixture lama hanya mencatat satu pihak dan tanggal arsip. Jangan menebak pihak lain atau tanggal surat.
    const lawanSurat = { jenis: 'manual', nama: pihak };
    return {
        ...item,
        klasifikasi: item.nomor.match(/\/[A-Z]+-([ABC])\//)?.[1] ?? '',
        pengirim: item.jenis === 'masuk' ? lawanSurat : null,
        penerima: item.jenis === 'keluar' ? lawanSurat : null,
        tanggalSurat: '',
        tanggalArsip: tanggal,
        kop: '',
        keterangan: '',
        berkas: null,
    };
}

export function buatStorePersuratan({ pimpinanById, pimpinanByAlamat, alamatRantai, periodePimpinan, programById, daftarPenyelenggara, daftarPeserta }) {
    const state = reactive({ arsip: seedSurat.map(arsipContoh), nomorPerPeserta: new Map() });
    let sequence = 0;
    const nextId = (prefix) => `${prefix}-${Date.now()}-${++sequence}`;
    const penomoran = buatPenomoranSurat({
        pimpinanById, periodePimpinan, nextId,
        kodeDirujukArsip: (id) => state.arsip.some((row) => row.indeks?.id === id),
        nomorDirujukArsip: (penerbitId, nomor) => state.arsip.some((row) => row.jenis === 'keluar' && row.nomor === nomor &&
            (row.penomoran ? penerbitNomorSurat(row.penomoran).includes(penerbitId)
                : row.pengirim?.jenis !== 'pimpinan' || row.pengirim.pimpinanIds.includes(penerbitId))),
    });
    const penomoranSertifikat = buatPenomoranSertifikat({
        cabangByBanom: (banom) => pimpinanByAlamat(CABANG_TRENGGALEK_ADDRESS_ID, banom),
        periodePimpinan, programById,
        nomorTercatat: (banom) => [...state.nomorPerPeserta.values()].filter((row) => row.banom === banom),
    });

    function namaPihak(pihak) {
        if (!pihak) return '—';
        if (pihak.jenis === 'manual') return pihak.nama;
        return pihak.pimpinanIds.map((id) => pimpinanById(id)?.nama ?? 'Pimpinan tidak tersedia').join('; ');
    }

    function cocokArsip(surat, query) {
        return [surat.nomor, labelKodeSurat(surat), surat.perihal, surat.kop, namaPihak(surat.pengirim), namaPihak(surat.penerima)]
            .join(' ').toLowerCase().includes(query.trim().toLowerCase());
    }

    function merujukPimpinan(id) {
        return state.arsip.some(({ pengirim, penerima }) => [pengirim, penerima]
            .some((pihak) => pihak?.jenis === 'pimpinan' && pihak.pimpinanIds.includes(id)));
    }

    function normalisasiPihak(input) {
        if (input?.jenis === 'pimpinan' && Array.isArray(input.pimpinanIds)) {
            const pimpinanIds = [...new Set(input.pimpinanIds)];
            if (pimpinanIds.length && pimpinanIds.every((id) => pimpinanById(id))) return { jenis: 'pimpinan', pimpinanIds };
        }
        const nama = text(input?.nama);
        if (input?.jenis === 'manual' && nama && nama.length <= 255) return { jenis: 'manual', nama };
        return null;
    }

    function simpanArsip(input, id = null) {
        const previous = state.arsip.find((row) => row.id === id);
        const { jenis, status } = input;
        if (!Object.hasOwn(ARSIP_SURAT, jenis) || (id !== null && previous?.jenis !== jenis)) {
            return { errors: { form: 'Arsip tidak tersedia di daftar ini.' } };
        }

        const terkunci = previous?.penomoran ?? null;
        const kodeId = terkunci?.kodeId ?? input.kodeId;
        const referensi = kodeId ? penomoran.kodeById(kodeId) : null;
        const indeksLama = previous?.indeks?.id === kodeId ? previous?.indeks : null;
        const indeks = indeksLama ?? (referensi?.aktif ? { ...referensi } : null);
        const otomatis = !previous && jenis === 'keluar' && ['otomatis', 'otomatis-bersama'].includes(input.modeNomor);
        const pasangan = input.modeNomor === 'otomatis-bersama' ? input.pasangan ?? {} : null;
        const next = {
            id: id ?? nextId('s'), jenis, status, indeks, penomoran: terkunci,
            klasifikasi: indeks ? '' : previous?.klasifikasi ?? '',
            nomor: terkunci?.nomor ?? text(input.nomor), perihal: text(input.perihal),
            tanggalSurat: terkunci ? previous.tanggalSurat : text(input.tanggalSurat), tanggalArsip: text(input.tanggalArsip),
            pengirim: normalisasiPihak(input.pengirim), penerima: normalisasiPihak(input.penerima),
            kop: text(input.kop), keterangan: text(input.keterangan), berkas: input.berkas ?? null,
        };
        const errors = {};
        if (!otomatis && (!next.nomor || next.nomor.length > 160)) errors.nomor = 'Isi nomor surat (maksimal 160 karakter).';
        if (kodeId && !indeks) errors.kodeId = 'Kode tidak aktif atau tidak tersedia.';
        if (!next.perihal || next.perihal.length > 255) errors.perihal = 'Isi perihal (maksimal 255 karakter).';
        if (!STATUS_SURAT.includes(status)) errors.status = 'Pilih status arsip.';
        if (!tanggalSuratValid(next.tanggalSurat)) errors.tanggalSurat = 'Isi tanggal surat yang valid.';
        if (!tanggalSuratValid(next.tanggalArsip)) errors.tanggalArsip = `${ARSIP_SURAT[jenis].labelTanggal} wajib diisi.`;
        for (const key of ['pengirim', 'penerima']) {
            if (!next[key]) errors[key] = input[key]?.jenis === 'manual'
                ? 'Isi nama pihak (maksimal 255 karakter).'
                : 'Pilih minimal satu pimpinan yang terdaftar.';
        }
        const sisiPimpinan = jenis === 'keluar' ? 'pengirim' : 'penerima';
        if (previous?.[sisiPimpinan]?.jenis !== 'manual' && next[sisiPimpinan]?.jenis !== 'pimpinan') {
            errors[sisiPimpinan] = `Pilih Pimpinan terdaftar sebagai ${sisiPimpinan}.`;
        }
        if (otomatis || terkunci) {
            const penerbitIds = terkunci ? penerbitNomorSurat(terkunci)
                : pasangan ? BANOM_PIMPINAN.map((banom) => pasangan[banom]) : [input.penerbitId];
            if (next.pengirim?.jenis !== 'pimpinan' || !penerbitIds.every((id) => next.pengirim.pimpinanIds.includes(id))) {
                errors.pengirim = terkunci ? 'Pengirim harus tetap mencakup semua pimpinan penerbit.'
                    : pasangan ? 'Pilih penerbit IPNU dan IPPNU dari daftar pengirim.' : 'Pilih pimpinan penerbit dari daftar pengirim.';
            } else if (otomatis && !errors.tanggalSurat && !errors.kodeId) {
                const hasil = penomoran.rencana({ penerbitId: input.penerbitId, pasangan, kodeId, tanggalSurat: next.tanggalSurat });
                if (hasil.error) errors[hasil.field] = hasil.error;
                else Object.assign(next, { nomor: hasil.nomor, penomoran: hasil });
            }
        }
        if (next.berkas || !previous || previous.berkas) {
            const error = validasiBerkasSurat(next.berkas);
            if (error) errors.berkas = error;
        }
        if (Object.keys(errors).length) return { errors };

        if (previous) state.arsip = state.arsip.map((row) => row.id === id ? next : row);
        else state.arsip.unshift(next);
        if (otomatis) penomoran.catat(next.penomoran);
        return { surat: next };
    }

    function hapusArsip(id) {
        state.arsip = state.arsip.filter((row) => row.id !== id);
    }

    function banomPenyelenggaraSertifikat(pimpinans) {
        if (pimpinans.some((row) => !row || !BANOM_PIMPINAN.includes(row.org) ||
            !TINGKAT_BAWAH_CABANG.includes(row.level) ||
            !alamatRantai(row.addressId).some((address) => address.id === CABANG_TRENGGALEK_ADDRESS_ID))) return [];

        return [...new Set(pimpinans.map((row) => row.org))];
    }

    function banomSertifikatEvent(programId) {
        const program = programById(programId);
        if (!program || program.externalPelaksana) return [];
        return banomPenyelenggaraSertifikat(daftarPenyelenggara(programId));
    }

    function nomorSertifikatPeserta(pesertaId) {
        const row = state.nomorPerPeserta.get(pesertaId);
        return row ? readonly(row) : null;
    }

    function daftarNomorSertifikatEvent(programId) {
        return daftarPeserta(programId).map((row) => nomorSertifikatPeserta(row.id)).filter(Boolean);
    }

    function punyaNomorSertifikat(programId) {
        return daftarPeserta(programId).some((row) => state.nomorPerPeserta.has(row.id));
    }

    function bolehUbahPenyelenggaraSertifikat(programId, organizerIds) {
        const entries = daftarNomorSertifikatEvent(programId);
        if (!entries.length) return true;
        const banoms = banomPenyelenggaraSertifikat(organizerIds.map(pimpinanById));
        return entries.every((row) => banoms.includes(row.banom));
    }

    function simpanNomorSertifikat(input) {
        const { programId, pesertaId, banom } = input;
        if (!banomSertifikatEvent(programId).includes(banom)) {
            return { errors: { form: `Kegiatan ini tidak memenuhi syarat untuk ${banom}.` } };
        }
        const peserta = daftarPeserta(programId).find((row) => row.id === pesertaId);
        if (!peserta) return { errors: { form: 'Peserta tidak terdaftar pada kegiatan ini.' } };

        const previous = state.nomorPerPeserta.get(pesertaId);
        if (previous && previous.banom !== banom) {
            return { errors: { form: `Peserta ini sudah memiliki nomor di tab ${previous.banom}.` } };
        }
        if (!previous && peserta.status !== 'OK') {
            return { errors: { form: 'Setujui pendaftaran peserta sebelum mencatat nomor sertifikat.' } };
        }

        if (previous?.otomatis) return { errors: { form: 'Nomor otomatis yang sudah dicatat tidak dapat diubah.' } };

        const tanggalTerbit = text(input.tanggalTerbit);
        if (!tanggalSuratValid(tanggalTerbit)) return { errors: { tanggalTerbit: 'Isi tanggal terbit yang valid.' } };
        const otomatis = !previous && input.modeNomor === 'otomatis';
        let nomor = text(input.nomor);
        let alokasi = null;
        if (otomatis) {
            alokasi = penomoranSertifikat.rencana({ banom, programId, tanggalTerbit });
            if (alokasi.error) return { errors: { [alokasi.field]: alokasi.error } };
            nomor = alokasi.nomor;
        } else {
            if (!nomor || nomor.length > 160) return { errors: { nomor: 'Isi nomor sertifikat (maksimal 160 karakter).' } };
            const dipakai = [...state.nomorPerPeserta.values()].some((row) => row.pesertaId !== pesertaId && row.banom === banom && row.nomor.toLowerCase() === nomor.toLowerCase());
            if (dipakai || penomoranSertifikat.nomorDicadangkan(banom, nomor)) {
                return { errors: { nomor: `Nomor ini sudah tercatat atau pernah dipakai di ${banom}.` } };
            }
        }

        // Kunci berdasarkan pendaftaran, termasuk untuk kegiatan bersama dua banom.
        const next = { pesertaId, banom, nomor, tanggalTerbit, otomatis };
        state.nomorPerPeserta.set(pesertaId, next);
        if (alokasi) penomoranSertifikat.catat(alokasi);
        return { sertifikat: next };
    }

    function hapusNomorSertifikat(pesertaId, banom) {
        if (state.nomorPerPeserta.get(pesertaId)?.banom !== banom) return false;
        return state.nomorPerPeserta.delete(pesertaId);
    }

    return {
        get arsip() { return readonly(state.arsip); },
        penomoran, penomoranSertifikat,
        namaPihak, cocokArsip, merujukPimpinan, simpanArsip, hapusArsip,
        banomSertifikatEvent, nomorSertifikatPeserta, daftarNomorSertifikatEvent, punyaNomorSertifikat, bolehUbahPenyelenggaraSertifikat,
        simpanNomorSertifikat, hapusNomorSertifikat,
    };
}
