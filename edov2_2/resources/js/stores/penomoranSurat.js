import { reactive, readonly } from 'vue';
import { seedKodeSurat } from '@/data/kodeSurat';
import { BANOM_PIMPINAN, labelPeriode, romawiKepengurusan } from '@/utils/pimpinan';
import { KELOMPOK_KODE, LINGKUP_KODE, TEMPLATE_SURAT_BERSAMA, formatNomorSurat, formatNomorSuratBersama, tanggalSuratValid, templateNomorDefault, validasiTemplateNomor } from '@/utils/nomorSurat';

export function buatPenomoranSurat({ pimpinanById, periodePimpinan, nextId, kodeDirujukArsip, nomorDirujukArsip }) {
    const state = reactive({
        katalog: seedKodeSurat.map((row) => ({ ...row })),
        aturan: Object.fromEntries(BANOM_PIMPINAN.map((banom) => [banom, {
            template: templateNomorDefault(banom), urutan: 'gabungan', reset: 'periode', digit: 3,
        }])),
        formatBersama: new Map(),
        terbit: [],
    });
    const kodeById = (id) => state.katalog.find((row) => row.id === id) ?? null;
    const kodeDipakai = (id) => kodeDirujukArsip(id) || state.terbit.some((row) => row.kodeId === id);
    const formatBersama = (kodeId) => state.formatBersama.get(kodeId) ?? TEMPLATE_SURAT_BERSAMA;

    function simpanKode(banom, input, id = null) {
        const previous = kodeById(id);
        if (!Object.hasOwn(LINGKUP_KODE, banom) || (id !== null && previous?.banom !== banom)) return { error: 'Kode tidak tersedia pada banom ini.' };
        const kode = String(input.kode ?? '').trim();
        const nama = String(input.nama ?? '').trim();
        const { kelompok } = input;
        if (!/^[a-z\d][a-z\d. -]{0,23}$/i.test(kode)) return { error: 'Kode harus berisi 1–24 huruf/angka, titik, spasi, atau tanda hubung.' };
        if (!nama || nama.length > 100 || !Object.hasOwn(KELOMPOK_KODE, kelompok)) return { error: 'Isi nama (maksimal 100 karakter) dan pilih kelompok kode.' };
        if ((banom === 'BERSAMA') !== (kelompok === 'bersama')) return { error: 'Kode bersama hanya dikelola di katalog Bersama (IPNU–IPPNU).' };
        // Kapitalisasi identitas penting: SK dan Sk adalah kode berbeda.
        if (state.katalog.some((row) => row.id !== id && row.banom === banom && row.kode === kode)) return { error: `Kode ${kode} sudah ada di ${banom}.` };
        if (previous && kodeDipakai(id) && (kode !== previous.kode || kelompok !== previous.kelompok)) return { error: 'Kode yang sudah dipakai tidak dapat diganti kode atau kelompoknya. Nonaktifkan jika perlu.' };
        const next = { id: id ?? nextId('kode'), banom, kode, nama, kelompok, aktif: Boolean(input.aktif) };
        if (previous) state.katalog = state.katalog.map((row) => row.id === id ? next : row);
        else state.katalog.push(next);
        return { kode: next };
    }

    function hapusKode(id) {
        if (!kodeById(id) || kodeDipakai(id)) return false;
        state.katalog = state.katalog.filter((row) => row.id !== id);
        state.formatBersama.delete(id);
        return true;
    }

    function simpanAturan(banom, input) {
        const { urutan, reset } = input;
        const digit = Number(input.digit);
        const template = String(input.template ?? '').trim();
        if (!BANOM_PIMPINAN.includes(banom) || !['gabungan', 'kelompok', 'kode'].includes(urutan) || !['tahun', 'periode'].includes(reset)) return { error: 'Pilih cara pengurutan dan aturan reset.' };
        if (!Number.isInteger(digit) || digit < 1 || digit > 6) return { error: 'Isi lebar nomor urut antara 1–6 digit.' };
        const error = validasiTemplateNomor(template, reset);
        if (error) return { error };
        state.aturan[banom] = { template, urutan, reset, digit };
        return { saved: true };
    }

    function simpanFormatBersama(kodeId, input) {
        if (kodeById(kodeId)?.banom !== 'BERSAMA') return { error: 'Pilih jenis surat dari katalog bersama.' };
        const template = String(input ?? '').trim();
        const error = validasiTemplateNomor(template, null, 'bersama');
        if (error) return { error };
        state.formatBersama.set(kodeId, template);
        return { saved: true };
    }

    function konteksSeri(penerbit, kode, tanggalSurat, memakaiUrutan, jenis = 'keluar') {
        const { id: penerbitId } = penerbit;
        const aturan = state.aturan[penerbit.org];
        const periode = periodePimpinan(penerbitId).find((row) => row.mulai <= tanggalSurat && tanggalSurat <= row.selesai);
        if ((aturan.reset === 'periode' || memakaiUrutan) && !periode) {
            return { field: 'tanggalSurat', error: `Tanggal surat harus berada dalam masa khidmat/bakti ${penerbit.nama}.` };
        }
        const urutanKepengurusan = periode?.urutanKepengurusan ?? null;
        if (memakaiUrutan && !romawiKepengurusan(urutanKepengurusan)) {
            return { field: 'nomor', error: `Isi urutan kepengurusan ${penerbit.nama} (${labelPeriode(periode)}) di Detail Pimpinan → Periode.` };
        }
        const tahun = tanggalSurat.slice(0, 4);
        const periodeId = periode?.id ?? null;
        const issued = state.terbit.filter((row) => row.penerbitId === penerbitId && (row.jenis ?? 'keluar') === jenis);
        const terakhir = issued.reduce((max, row) => {
            const samaWaktu = aturan.reset === 'tahun' ? row.tahun === tahun : row.periodeId === periodeId;
            const samaSeri = aturan.urutan === 'gabungan' || (aturan.urutan === 'kelompok' ? row.kelompok === kode.kelompok : row.kodeId === kode.id);
            return samaWaktu && samaSeri ? Math.max(max, row.urut) : max;
        }, 0);
        return {
            aturan, urutanKepengurusan, terakhir, reserved: new Set(issued.map((row) => row.nomor)),
            jenis, penerbitId, kodeId: kode.id, kelompok: kode.kelompok, tahun, periodeId,
        };
    }

    function nomorTersedia(seri, nomor) {
        return !seri.reserved.has(nomor) && !nomorDirujukArsip(seri.penerbitId, nomor, seri.jenis);
    }

    function alokasikan({ jenis, penerbitId, kodeId, kelompok, tahun, periodeId, aturan, urutanKepengurusan }, urut) {
        return { jenis, penerbitId, kodeId, kelompok, tahun, periodeId, digit: aturan.digit, urutanKepengurusan, urut };
    }

    function rencanaBersama({ pasangan, kode, tanggalSurat, urut }) {
        const ipnu = pimpinanById(pasangan.IPNU);
        const ippnu = pimpinanById(pasangan.IPPNU);
        if (ipnu?.org !== 'IPNU' || ippnu?.org !== 'IPPNU') return { field: 'pengirim', error: 'Pilih satu penerbit IPNU dan satu penerbit IPPNU dari daftar pengirim.' };
        if (!ipnu.addressId || ipnu.addressId !== ippnu.addressId || ipnu.level !== ippnu.level) {
            return { field: 'nomor', error: 'Surat Bersama otomatis membutuhkan penerbit setingkat dan sewilayah atau seinstansi. Untuk pasangan lain, gunakan nomor manual.' };
        }
        const seriIpnu = konteksSeri(ipnu, kode, tanggalSurat, true);
        const seriIppnu = konteksSeri(ippnu, kode, tanggalSurat, true);
        if (seriIpnu.error) return seriIpnu;
        if (seriIppnu.error) return seriIppnu;

        const template = formatBersama(kode.id);
        if (urut !== null) {
            const kiri = alokasikan(seriIpnu, urut);
            const kanan = alokasikan(seriIppnu, urut);
            const nomor = formatNomorSuratBersama(template, { ipnu: kiri, ippnu: kanan, tingkat: ipnu.level, kode: kode.kode, tanggal: tanggalSurat });
            if (nomor.length > 160) return { field: 'urut', error: 'Hasil format melebihi 160 karakter.' };
            if (!nomorTersedia(seriIpnu, nomor) || !nomorTersedia(seriIppnu, nomor)) return { field: 'urut', error: 'Nomor hasil urutan ini sudah dipakai.' };
            return { nomor, kodeId: kode.id, alokasi: [kiri, kanan] };
        }
        for (let offset = 1; Math.max(seriIpnu.terakhir, seriIppnu.terakhir) + offset <= 999999; offset++) {
            const kiri = alokasikan(seriIpnu, seriIpnu.terakhir + offset);
            const kanan = alokasikan(seriIppnu, seriIppnu.terakhir + offset);
            const nomor = formatNomorSuratBersama(template, { ipnu: kiri, ippnu: kanan, tingkat: ipnu.level, kode: kode.kode, tanggal: tanggalSurat });
            if (nomor.length > 160) return { field: 'nomor', error: 'Hasil format melebihi 160 karakter. Persingkat struktur di pengaturan.' };
            if (nomorTersedia(seriIpnu, nomor) && nomorTersedia(seriIppnu, nomor)) return { nomor, kodeId: kode.id, alokasi: [kiri, kanan] };
        }
        return { field: 'nomor', error: 'Nomor urut pada salah satu seri sudah habis.' };
    }

    function rencana({ penerbitId, pasangan, kodeId, tanggalSurat, jenis = 'keluar', urut: inputUrut }) {
        const kode = kodeById(kodeId);
        if (!kode?.aktif || (kode.banom === 'BERSAMA') !== !!pasangan) return { field: 'kodeId', error: pasangan ? 'Pilih kode aktif dari katalog Bersama.' : 'Pilih kode aktif sesuai banom penerbit.' };
        if (!tanggalSuratValid(tanggalSurat)) return { field: 'tanggalSurat', error: 'Isi tanggal surat untuk menghitung nomor.' };
        const manual = inputUrut !== '' && inputUrut != null;
        const urutManual = Number(inputUrut);
        if (manual && (!Number.isInteger(urutManual) || urutManual < 1 || urutManual > 999999)) {
            return { field: 'urut', error: 'Isi nomor urut antara 1 dan 999999.' };
        }
        if (pasangan) return rencanaBersama({ pasangan, kode, tanggalSurat, urut: manual ? urutManual : null });

        const penerbit = pimpinanById(penerbitId);
        if (!penerbit || !BANOM_PIMPINAN.includes(penerbit.org)) return { field: 'penerbitId', error: 'Pilih pimpinan penerbit dari daftar pengirim.' };
        if (kode.banom !== penerbit.org) return { field: 'kodeId', error: 'Pilih kode aktif sesuai banom penerbit.' };
        const aturan = state.aturan[penerbit.org];
        const seri = konteksSeri(penerbit, kode, tanggalSurat, aturan.template.includes('{periode}'), jenis);
        if (seri.error) return seri;
        const batas = manual ? urutManual : 999999;
        for (let urut = manual ? urutManual : seri.terakhir + 1; urut <= batas; urut++) {
            const nomor = formatNomorSurat(aturan, {
                urut, tingkat: penerbit.level, kode: kode.kode, banom: penerbit.org, tanggal: tanggalSurat,
                urutanKepengurusan: seri.urutanKepengurusan,
            });
            if (nomor.length > 160) return { field: 'nomor', error: 'Hasil format melebihi 160 karakter. Persingkat struktur di pengaturan.' };
            if (nomorTersedia(seri, nomor)) return { nomor, ...alokasikan(seri, urut) };
        }
        return { field: 'urut', error: manual ? 'Nomor hasil urutan ini sudah dipakai.' : 'Nomor urut pada cakupan ini sudah habis.' };
    }

    return {
        daftarKode: () => readonly(state.katalog),
        aturanBanom: (banom) => readonly(state.aturan[banom]),
        kodeById, kodeDipakai, simpanKode, hapusKode, simpanAturan, formatBersama, simpanFormatBersama, rencana,
        catat: (hasil) => state.terbit.push(...(hasil.alokasi ?? [hasil]).map((row) => ({ ...row, nomor: hasil.nomor }))),
    };
}
