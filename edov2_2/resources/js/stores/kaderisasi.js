import { reactive, readonly } from 'vue';
import { seedMateriEvent, seedNilai, seedPenyelenggara, seedPeserta, seedPrograms, snapshotMateri } from '@/data/kaderisasi';
import { adminFileKey, ADMIN_TYPES, buatReferensiKaderisasi, singleAdminFile } from './kaderisasiReferensi';
import { formalPengkaderan } from '@/data/reference';
import { eventEndDate, hitungNilaiMateri, labelKlasifikasi, registrationOpen, STATUS_PESERTA, tanggalEventValid, tipeEvent } from '@/utils/kaderisasi';

export const IMAGE_ACCEPT = ['image/jpeg', 'image/png', 'image/webp'];
const DOCUMENTS = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
export const CERTIFICATE_ACCEPT = ['application/pdf', ...IMAGE_ACCEPT];
export const adminAccept = (type) => type === 'photo' ? IMAGE_ACCEPT : [...DOCUMENTS, ...IMAGE_ACCEPT];
const PAYMENT_RECEIPT_TYPE = 'certificate_payment_receipt';

const validFile = (file, types, maxMB) => typeof File !== 'undefined' && file instanceof File &&
    types.includes(file.type) && file.size > 0 && file.size <= maxMB * 1024 * 1024;
const text = (value) => typeof value === 'string' ? value.trim() : '';
const readLimit = (value) => value == null || value === '' ? null : Number(value);

export function buatStoreKaderisasi({ anggotaById, pimpinanById, punyaNomorSertifikat, nomorSertifikatPeserta, bolehUbahPenyelenggaraSertifikat }) {
    const state = reactive({
        events: seedPrograms.map((row) => ({ ...row })),
        penyelenggara: seedPenyelenggara.map((row) => ({ ...row })),
        peserta: seedPeserta.map((row) => ({ ...row })),
        materi: seedMateriEvent.map((row) => ({ ...row, snapshot: snapshotMateri(row.snapshot) })),
        predikatEvent: new Map(),
        nilai: seedNilai.map((row) => ({ ...row, components: { ...row.components } })),
        tim: [],
        pembayaran: [],
        berkas: [],
    });
    let sequence = 0;
    const newId = (prefix) => `${prefix}-${Date.now()}-${++sequence}`;

    const programById = (id) => state.events.find((row) => row.id === id) ?? null;
    const daftarPeserta = (programId) => state.peserta.filter((row) => row.programId === programId);
    const riwayatAnggota = (anggotaId) => state.peserta.filter((row) => row.anggotaId === anggotaId)
        .map((row) => ({ ...row, program: programById(row.programId) })).filter((row) => row.program)
        .sort((a, b) => b.program.tanggal.localeCompare(a.program.tanggal));
    const agendaPimpinan = (pimpinanId) => state.penyelenggara.filter((row) => row.pimpinanId === pimpinanId)
        .map((row) => programById(row.programId)).filter(Boolean).sort((a, b) => b.tanggal.localeCompare(a.tanggal));
    const daftarPenyelenggara = (programId) => state.penyelenggara.filter((row) => row.programId === programId)
        .map((row) => pimpinanById(row.pimpinanId)).filter(Boolean);
    const punyaPenyelenggara = (pimpinanId) => state.penyelenggara.some((row) => row.pimpinanId === pimpinanId);
    const labelPelaksana = (program) => program?.externalPelaksana || daftarPenyelenggara(program?.id).map((row) => row.nama).join(' & ') || '—';
    const jumlahPeserta = (programId) => daftarPeserta(programId).length;
    const pesertaPunyaNilai = (pesertaId) => state.nilai.some((row) => row.pesertaId === pesertaId);
    const materiPunyaNilai = (assignmentId) => state.nilai.some((row) => row.assignmentId === assignmentId);
    const daftarMateri = (programId) => state.materi.filter((row) => row.programId === programId).sort((a, b) => a.order - b.order);
    const daftarBerkas = (programId) => state.berkas.filter((row) => row.programId === programId && row.type !== PAYMENT_RECEIPT_TYPE);
    const nilaiByPeserta = (pesertaId) => state.nilai.filter((row) => row.pesertaId === pesertaId);
    const daftarTim = (programId) => state.tim.filter((row) => row.programId === programId);
    const pembayaranSertifikat = (programId) => state.pembayaran.find((row) => row.programId === programId) ?? null;
    const buktiPembayaran = (programId) => state.berkas.find((row) => row.programId === programId && row.type === PAYMENT_RECEIPT_TYPE) ?? null;
    const countAssignments = (id) => state.materi.filter((row) => row.materialId === id).length;
    const namaNonformal = () => [...new Set(state.events.filter((row) => tipeEvent(row) === 'nonformal').map((row) => row.nama))];
    const referensi = buatReferensiKaderisasi({ countAssignments, newId, namaNonformal });

    function alasanAnggotaTerkait(anggotaId) {
        if (state.pembayaran.some((row) => row.recipientId === anggotaId)) return 'Anggota masih menjadi penerima pembayaran sertifikat.';
        if (state.tim.some((row) => row.anggotaId === anggotaId)) return 'Anggota masih ditugaskan dalam tim pengkaderan.';
        const linked = state.peserta.filter((row) => row.anggotaId === anggotaId);
        if (linked.some((row) => nomorSertifikatPeserta(row.id))) return 'Anggota masih memiliki nomor sertifikat pengkaderan.';
        if (linked.some((row) => pesertaPunyaNilai(row.id))) return 'Anggota masih memiliki nilai pengkaderan.';
        return '';
    }

    function simpanTim(programId, { trainerIds, responsibleId }) {
        if (!programById(programId)) return { error: 'Event tidak ditemukan.' };
        if (!Array.isArray(trainerIds) || new Set(trainerIds).size !== trainerIds.length || trainerIds.some((id) => !anggotaById(id))) {
            return { error: 'Pilih instruktur atau pelatih yang valid tanpa duplikasi.' };
        }
        if (responsibleId && !anggotaById(responsibleId)) return { error: 'Penanggung jawab tidak tersedia.' };
        const rows = trainerIds.map((anggotaId) => ({ programId, anggotaId, role: 'trainer' }));
        if (responsibleId) rows.push({ programId, anggotaId: responsibleId, role: 'responsible' });
        state.tim = state.tim.filter((row) => row.programId !== programId).concat(rows);
        return { saved: true };
    }

    function simpanPembayaranSertifikat(programId, { fee, recipientId, receipt }) {
        if (!programById(programId)) return { error: 'Event tidak ditemukan.' };
        const amount = fee === '' || fee == null ? NaN : Number(fee);
        if (!Number.isSafeInteger(amount) || amount < 0) return { error: 'Isi biaya dengan nominal Rupiah bulat minimal 0.' };
        if (!anggotaById(recipientId)) return { error: 'Pilih penerima pembayaran dari Data Anggota.' };
        if (receipt != null && !validFile(receipt, CERTIFICATE_ACCEPT, 10)) return { error: 'Bukti pembayaran berupa PDF, JPG, PNG, atau WebP maksimal 10 MB.' };

        const previousReceipt = buktiPembayaran(programId);
        state.pembayaran = state.pembayaran.filter((row) => row.programId !== programId)
            .concat({ programId, fee: amount, recipientId });
        if (receipt !== undefined) {
            const remaining = state.berkas.filter((row) => row.id !== previousReceipt?.id);
            state.berkas = receipt ? remaining.concat({ id: previousReceipt?.id ?? newId('berkas'), programId, type: PAYMENT_RECEIPT_TYPE, file: receipt }) : remaining;
        }
        return { saved: true };
    }

    function jumlahAnggotaPerPengkaderan() {
        const kegiatan = new Map(state.events.map((row) => [row.id, row.nama.toUpperCase()]));
        const kelompok = new Map([['MAKESTA', new Set()], ['LAKMUD', new Set()], ['Lainnya', new Set()]]);

        for (const peserta of state.peserta) {
            const nama = kegiatan.get(peserta.programId);
            if (!nama || peserta.status !== 'OK' || !anggotaById(peserta.anggotaId)) continue;
            (kelompok.get(nama) ?? kelompok.get('Lainnya')).add(peserta.anggotaId);
        }

        return [...kelompok].map(([label, anggota]) => ({ label, value: anggota.size }));
    }

    function kuota(programId) {
        const program = programById(programId);
        const peserta = daftarPeserta(programId).filter((row) => row.status !== 'REJECTED');
        const forCategory = (external, limit) => {
            const used = peserta.filter((row) => row.isExternal === external).length;
            return { limit, used, remaining: limit == null ? null : Math.max(0, limit - used) };
        };
        return {
            internal: forCategory(false, program?.kuotaInternal ?? null),
            external: forCategory(true, program?.kuotaExternal ?? null),
            unclassified: peserta.filter((row) => row.isExternal === null).length,
        };
    }

    function simpanEvent(input, id = null) {
        const previous = programById(id);
        if (id !== null && !previous) return { errors: { form: 'Event tidak ditemukan.' } };
        const formal = input.type === 'formal' ? formalPengkaderan(input.jenjang) : null;
        const externalPelaksana = input.isExternal ? text(input.externalPelaksana) : null;
        const organizerIds = !input.isExternal && Array.isArray(input.organizerIds) ? [...new Set(input.organizerIds)] : [];
        const next = {
            id: id ?? newId('p'),
            nama: input.type === 'formal' ? formal?.shortname : text(input.nama),
            tanggal: text(input.tanggal),
            startTime: text(input.startTime),
            durasi: Number(input.durasi),
            lokasi: text(input.lokasi),
            logo: input.logo ?? null,
            externalPelaksana,
            registrationFrom: text(input.registrationFrom) || null,
            registrationUntil: text(input.registrationUntil) || null,
            registrationForced: Boolean(input.registrationForced),
            kuotaInternal: readLimit(input.kuotaInternal),
            kuotaExternal: readLimit(input.kuotaExternal),
        };
        const errors = {};
        if (!['formal', 'nonformal'].includes(input.type)) errors.form = 'Pilih tipe event.';
        if (!next.nama) errors.nama = 'Isi nama kegiatan atau pilih jenjang formal.';
        else if (input.type !== tipeEvent(next)) errors.nama = 'Nama ini adalah jenjang formal. Ubah tipe menjadi Formal.';
        if (input.isExternal && !externalPelaksana) errors.externalPelaksana = 'Isi nama penyelenggara eksternal.';
        if (!input.isExternal && (!organizerIds.length || organizerIds.some((key) => !pimpinanById(key)))) errors.organizerIds = 'Pilih minimal satu pimpinan yang terdaftar.';
        if (!tanggalEventValid(next.tanggal)) errors.tanggal = 'Pilih tanggal mulai yang valid.';
        if (next.startTime && !/^([01]\d|2[0-3]):[0-5]\d$/.test(next.startTime)) errors.tanggal = 'Waktu mulai tidak valid.';
        if (!Number.isSafeInteger(next.durasi) || next.durasi < 1 || (tanggalEventValid(next.tanggal) && !tanggalEventValid(eventEndDate(next)))) {
            errors.durasi = 'Isi durasi hari yang valid (bilangan bulat positif).';
        }
        if (next.logo !== null && !validFile(next.logo, IMAGE_ACCEPT, 2)) errors.logo = 'Gunakan JPG, PNG, atau WebP maksimal 2 MB.';
        if ((next.registrationFrom || next.registrationUntil) && (!tanggalEventValid(next.registrationFrom) || !tanggalEventValid(next.registrationUntil) || next.registrationUntil < next.registrationFrom)) {
            errors.registration = 'Isi kedua tanggal pendaftaran secara berurutan atau kosongkan keduanya.';
        }

        const counts = kuota(id);
        for (const [key, min, used] of [['kuotaInternal', 1, counts.internal.used], ['kuotaExternal', 0, counts.external.used]]) {
            const limit = next[key];
            if (limit !== null && (!Number.isSafeInteger(limit) || limit < min)) errors[key] = `Isi bilangan bulat minimal ${min}, atau kosongkan.`;
            else if (limit !== null && limit < used) errors[key] = `Kuota baru lebih kecil dari jumlah yang sudah terklasifikasi (${used}).`;
        }
        if (previous && previous.nama !== next.nama && daftarMateri(id).length) {
            errors.nama = 'Lepaskan penugasan materi sebelum mengubah tipe atau jenjang event.';
        }
        if (previous && !bolehUbahPenyelenggaraSertifikat(id, organizerIds)) {
            errors.form = 'Perubahan penyelenggara membuat event tidak lagi memenuhi syarat untuk nomor sertifikat yang tercatat.';
        }
        if (Object.keys(errors).length) return { errors };

        if (previous) state.events = state.events.map((row) => row.id === id ? next : row);
        else state.events.unshift(next);
        state.penyelenggara = state.penyelenggara.filter((row) => row.programId !== next.id)
            .concat(organizerIds.map((pimpinanId) => ({ programId: next.id, pimpinanId })));
        return { program: next };
    }

    function simpanPeserta(programId, input, id = null) {
        const peserta = daftarPeserta(programId);
        const previous = peserta.find((row) => row.id === id);
        if (!programById(programId) || (id !== null && !previous)) return { errors: { form: 'Pendaftaran tidak ditemukan di event ini.' } };
        const next = {
            id: previous?.id ?? newId('pes'), programId,
            anggotaId: previous?.anggotaId ?? input.anggotaId,
            status: previous ? input.status : 'SUBMITTED',
            isExternal: previous ? input.isExternal : null,
            certificate: Object.hasOwn(input, 'certificate') ? input.certificate ?? null : previous?.certificate ?? null,
        };
        const errors = {};
        if (!anggotaById(next.anggotaId)) errors.anggotaId = 'Pilih anggota yang terdaftar.';
        else if (peserta.some((row) => row.anggotaId === next.anggotaId && row.id !== id)) errors.anggotaId = 'Anggota ini sudah tercatat pada event tersebut.';
        if (!STATUS_PESERTA.some((row) => row.value === next.status)) errors.status = 'Pilih status peserta yang valid.';
        if (![null, false, true].includes(next.isExternal) || (next.status === 'OK' && next.isExternal === null)) errors.classification = 'Peserta harus diklasifikasikan sebelum disetujui.';
        if (next.certificate !== null && !validFile(next.certificate, CERTIFICATE_ACCEPT, 5)) errors.certificate = 'Gunakan PDF, JPG, PNG, atau WebP maksimal 5 MB.';
        if (Object.keys(errors).length) return { errors };

        if (next.isExternal !== null && next.status !== 'REJECTED') {
            const program = programById(programId);
            const limit = next.isExternal ? program.kuotaExternal : program.kuotaInternal;
            const used = peserta.filter((row) => row.id !== id && row.status !== 'REJECTED' && row.isExternal === next.isExternal).length;
            if (limit !== null && used >= limit) return { errors: { classification: `Kuota ${labelKlasifikasi(next.isExternal).toLowerCase()} penuh.` } };
        }

        if (previous) state.peserta = state.peserta.map((row) => row.id === id ? next : row);
        else state.peserta.unshift(next);
        return { peserta: next };
    }

    function daftarMandiri(programId, anggotaId) {
        const program = programById(programId);
        if (!program) return { error: 'Event tidak tersedia di sesi prototipe ini.' };
        if (!registrationOpen(program)) return { error: 'Pendaftaran event tidak sedang dibuka.' };
        const result = simpanPeserta(programId, { anggotaId });
        return result.peserta ? { peserta: result.peserta } : { error: result.errors.anggotaId ?? result.errors.form ?? 'Pendaftaran tidak dapat disimpan.' };
    }

    function alasanLepasPeserta(id) {
        if (nomorSertifikatPeserta(id)) return 'Hapus nomor sertifikat peserta di Persuratan terlebih dahulu.';
        if (pesertaPunyaNilai(id)) return 'Peserta masih memiliki nilai.';
        return '';
    }

    function hapusPeserta(programId, id) {
        if (!daftarPeserta(programId).some((row) => row.id === id) || alasanLepasPeserta(id)) return false;
        state.peserta = state.peserta.filter((row) => row.id !== id);
        return true;
    }

    function lepasPesertaAnggota(anggotaId) {
        const linked = state.peserta.filter((row) => row.anggotaId === anggotaId);
        if (linked.some((row) => alasanLepasPeserta(row.id))) return false;
        state.peserta = state.peserta.filter((row) => row.anggotaId !== anggotaId);
        return true;
    }

    function pilihanMateri(programId) {
        const program = programById(programId);
        return tipeEvent(program) === 'formal' ? referensi.daftarKatalog().filter((row) => row.active && row.trainingCodes.includes(program.nama)) : [];
    }

    function simpanMateri(programId, materialIds) {
        const program = programById(programId);
        if (!program) return { error: 'Event tidak ditemukan.' };
        if (!Array.isArray(materialIds)) return { error: 'Daftar materi tidak valid.' };
        const previous = daftarMateri(programId);
        const chosen = new Set(materialIds);
        const allowed = pilihanMateri(programId);
        const blocked = previous.find((row) => !chosen.has(row.materialId) && materiPunyaNilai(row.id));
        if (blocked) return { error: `Materi ${blocked.snapshot.nama} sudah memiliki nilai dan tidak dapat dilepas.` };
        if (chosen.size !== materialIds.length || materialIds.some((id) => !allowed.some((row) => row.id === id) && !previous.some((row) => row.materialId === id))) {
            return { error: 'Pilih materi katalog yang berlaku untuk jenjang ini tanpa duplikasi.' };
        }
        const rows = materialIds.map((materialId, index) => {
            const existing = previous.find((row) => row.materialId === materialId);
            const order = index + 1;
            if (existing) return { ...existing, order };
            return { id: newId('mat'), programId, materialId, order, snapshot: snapshotMateri(allowed.find((row) => row.id === materialId)) };
        });
        state.materi = state.materi.filter((row) => row.programId !== programId).concat(rows);
        if (!rows.length) state.predikatEvent.delete(programId);
        else if (!previous.some((row) => materiPunyaNilai(row.id))) state.predikatEvent.set(programId, referensi.predikatJenjang(program.nama));
        return { materi: rows };
    }

    function statusPredikatEvent(programId) {
        const assignments = daftarMateri(programId);
        return {
            configured: (state.predikatEvent.get(programId)?.length ?? 0) > 0,
            locked: assignments.some((row) => materiPunyaNilai(row.id)),
        };
    }

    function salinPredikatEvent(programId) {
        const program = programById(programId);
        if (!program || !daftarMateri(programId).length || statusPredikatEvent(programId).locked) return false;
        state.predikatEvent.set(programId, referensi.predikatJenjang(program.nama));
        return true;
    }

    function simpanNilai(programId, pesertaId, draft) {
        const peserta = daftarPeserta(programId).find((row) => row.id === pesertaId);
        if (!peserta || peserta.status !== 'OK') return { error: 'Hanya peserta yang disetujui pada event ini yang dapat dinilai.' };
        const assignments = daftarMateri(programId);
        const draftIds = Object.keys(draft ?? {});
        if (!assignments.length || draftIds.length !== assignments.length || assignments.some((row) => !Object.hasOwn(draft, row.id))) {
            return { error: 'Penugasan materi berubah. Buka ulang form nilai.' };
        }

        const rows = [];
        for (const assignment of assignments) {
            const values = draft[assignment.id];
            const parts = assignment.snapshot.components;
            if (!values || Object.keys(values).length !== parts.length || parts.some(({ key }) => !Object.hasOwn(values, key))) {
                return { error: `Komponen nilai ${assignment.snapshot.nama} tidak sesuai dengan materi.` };
            }
            if (Object.values(values).every((value) => value == null || value === '')) continue;
            const result = hitungNilaiMateri(parts, values);
            if (!result) return { error: `Lengkapi nilai setiap komponen ${assignment.snapshot.nama} sesuai rentangnya, atau kosongkan semuanya.` };
            rows.push({ pesertaId, assignmentId: assignment.id, ...result });
        }
        state.nilai = state.nilai.filter((row) => row.pesertaId !== pesertaId).concat(rows);
        return { saved: true };
    }

    function ringkasanNilai(programId, pesertaId) {
        const assignments = daftarMateri(programId);
        const activeIds = new Set(assignments.map((row) => row.id));
        const scores = nilaiByPeserta(pesertaId).filter((row) => activeIds.has(row.assignmentId));
        const byAssignment = Object.fromEntries(scores.map((row) => [row.assignmentId, row.score]));
        const values = assignments.map((row) => byAssignment[row.id]).filter(Number.isFinite);
        const final = assignments.length && values.length === assignments.length
            ? Math.round(values.reduce((sum, number) => sum + number, 0) / values.length * 100) / 100 : null;
        const predicate = final === null ? null : (state.predikatEvent.get(programId) ?? [])
            .find((row) => final >= row.min && final <= row.max)?.label ?? null;
        return { total: assignments.length, complete: values.length, final, predicate, byAssignment };
    }

    function kebutuhanBerkas(programId) {
        const program = programById(programId);
        if (!program) return [];
        return referensi.templateJenjang(program.nama).flatMap((row) => row.perMaterial
            ? daftarMateri(programId).map((assignment) => ({
                ...row, key: `${row.key}:${assignment.id}`, label: `${row.label}: ${assignment.snapshot.nama}`,
                sessionName: `material:${assignment.id}`,
            }))
            : [row]);
    }

    function simpanBerkas(programId, { type, sessionName, file }) {
        if (!programById(programId) || !ADMIN_TYPES.some((row) => row.value === type)) return { error: 'Pilih jenis berkas yang tersedia.' };
        const session = singleAdminFile(type) ? '' : text(sessionName);
        if (!singleAdminFile(type) && (!session || session.length > 100)) return { error: 'Isi nama sesi atau berkas, maksimal 100 karakter.' };
        const key = adminFileKey(type, session);
        if (session.toLowerCase().startsWith('material:') && !kebutuhanBerkas(programId).some((row) => adminFileKey(row.type, row.sessionName) === key)) {
            return { error: 'Item per materi tidak tersedia. Pilih item yang tercantum di checklist.' };
        }
        const imagesOnly = type === 'photo';
        if (!validFile(file, adminAccept(type), imagesOnly ? 10 : 20)) {
            return { error: imagesOnly ? 'Gunakan JPG, PNG, atau WebP maksimal 10 MB.' : 'Gunakan PDF, DOC, DOCX, JPG, PNG, atau WebP maksimal 20 MB.' };
        }
        const previous = daftarBerkas(programId).find((row) => adminFileKey(row.type, row.sessionName) === key);
        const next = { id: previous?.id ?? newId('berkas'), programId, type, sessionName: session, file };
        state.berkas = state.berkas.filter((row) => row.id !== next.id).concat(next);
        return { berkas: next };
    }

    function hapusBerkas(programId, id) {
        if (!daftarBerkas(programId).some((row) => row.id === id)) return false;
        state.berkas = state.berkas.filter((row) => row.id !== id);
        return true;
    }

    function alasanHapusEvent(id) {
        return punyaNomorSertifikat(id) ? 'Hapus catatan di Nomor Sertifikat sebelum menghapus event ini.' : '';
    }

    function hapusEvent(id) {
        if (!programById(id) || alasanHapusEvent(id)) return false;
        const registrationIds = new Set(daftarPeserta(id).map((row) => row.id));
        const assignmentIds = new Set(daftarMateri(id).map((row) => row.id));
        state.nilai = state.nilai.filter((row) => !registrationIds.has(row.pesertaId) && !assignmentIds.has(row.assignmentId));
        for (const key of ['penyelenggara', 'peserta', 'materi', 'berkas', 'tim', 'pembayaran']) state[key] = state[key].filter((row) => row.programId !== id);
        state.predikatEvent.delete(id);
        state.events = state.events.filter((row) => row.id !== id);
        return true;
    }

    return {
        get events() { return readonly(state.events); },
        programById, daftarPeserta, daftarPenyelenggara, punyaPenyelenggara, labelPelaksana, jumlahPeserta, jumlahAnggotaPerPengkaderan, kuota,
        riwayatAnggota, agendaPimpinan, daftarMandiri, alasanAnggotaTerkait,
        referensi, namaNonformal, kebutuhanBerkas, statusPredikatEvent, salinPredikatEvent,
        daftarTim, simpanTim, pembayaranSertifikat, buktiPembayaran, simpanPembayaranSertifikat,
        pesertaPunyaNilai, materiPunyaNilai, daftarMateri, daftarBerkas, nilaiByPeserta,
        simpanEvent, simpanPeserta, alasanLepasPeserta, hapusPeserta, lepasPesertaAnggota, pilihanMateri, simpanMateri, simpanNilai, ringkasanNilai,
        simpanBerkas, hapusBerkas, alasanHapusEvent, hapusEvent,
    };
}
