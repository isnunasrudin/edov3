import { reactive, readonly } from 'vue';
import { BANOM_PIMPINAN, labelPeriode, romawiKepengurusan } from '@/utils/pimpinan';
import { kunciJenisPengkaderan } from '@/utils/kaderisasi';
import { TEMPLATE_SERTIFIKAT_DEFAULT, formatNomorSurat, tanggalSuratValid, validasiTemplateNomor } from '@/utils/nomorSurat';

export function buatPenomoranSertifikat({ cabangByBanom, periodePimpinan, programById, nomorTercatat }) {
    const state = reactive({
        aturan: Object.fromEntries(BANOM_PIMPINAN.map((banom) => [banom, {
            template: TEMPLATE_SERTIFIKAT_DEFAULT, reset: 'tahun', digit: 3,
        }])),
        terbit: [],
    });

    function simpanAturan(banom, input) {
        const { reset } = input;
        const digit = Number(input.digit);
        const template = String(input.template ?? '').trim();
        if (!BANOM_PIMPINAN.includes(banom) || !['tahun', 'periode'].includes(reset)) return { error: 'Pilih aturan reset yang valid.' };
        if (!Number.isInteger(digit) || digit < 1 || digit > 6) return { error: 'Isi lebar nomor urut antara 1–6 digit.' };
        const error = validasiTemplateNomor(template, reset, 'sertifikat');
        if (error) return { error };
        state.aturan[banom] = { template, reset, digit };
        return { saved: true };
    }

    const normalize = (value) => value.toLowerCase();
    const nomorDicadangkan = (banom, nomor) => state.terbit.some((row) => row.banom === banom && normalize(row.nomor) === normalize(nomor));

    function rencana({ banom, programId, tanggalTerbit }) {
        const program = programById(programId);
        if (!BANOM_PIMPINAN.includes(banom) || !program) return { field: 'nomor', error: 'Kegiatan atau banom tidak tersedia.' };
        if (!tanggalSuratValid(tanggalTerbit)) return { field: 'tanggalTerbit', error: 'Isi tanggal terbit yang valid.' };

        const aturan = state.aturan[banom];
        const cabang = cabangByBanom(banom);
        const periode = cabang ? periodePimpinan(cabang.id).find((row) => row.mulai <= tanggalTerbit && tanggalTerbit <= row.selesai) : null;
        const memakaiUrutan = aturan.template.includes('{periode}');
        if ((aturan.reset === 'periode' || memakaiUrutan) && !periode) {
            return { field: 'tanggalTerbit', error: `Tanggal terbit harus berada dalam masa khidmat/bakti PC ${banom} Trenggalek.` };
        }
        const urutanKepengurusan = periode?.urutanKepengurusan ?? null;
        if (memakaiUrutan && !romawiKepengurusan(urutanKepengurusan)) {
            return { field: 'nomor', error: `Isi urutan kepengurusan PC ${banom} Trenggalek untuk periode ${labelPeriode(periode)} di Detail Pimpinan terlebih dahulu.` };
        }

        const tahun = tanggalTerbit.slice(0, 4);
        const periodeId = periode?.id ?? null;
        // Seri ditentukan dari jenjang atau nama jenis, bukan ID event maupun penyelenggara.
        const jenisKegiatan = kunciJenisPengkaderan(program.nama);
        const issued = state.terbit.filter((row) => row.banom === banom);
        const terakhir = issued.reduce((max, row) => {
            const samaWaktu = aturan.reset === 'tahun' ? row.tahun === tahun : row.periodeId === periodeId;
            return samaWaktu && row.jenisKegiatan === jenisKegiatan ? Math.max(max, row.urut) : max;
        }, 0);
        const reserved = new Set([...issued, ...nomorTercatat(banom)].map((row) => normalize(row.nomor)));
        const kegiatan = jenisKegiatan.replace(/[\/\s]+/g, '-');
        for (let urut = terakhir + 1; urut <= 999999; urut++) {
            const nomor = formatNomorSurat(aturan, {
                urut, tingkat: 'PC', urutanKepengurusan, banom, tanggal: tanggalTerbit, kegiatan, idKegiatan: programId,
            });
            if (nomor.length > 160) return { field: 'nomor', error: 'Hasil format melebihi 160 karakter. Persingkat struktur di pengaturan.' };
            if (!reserved.has(normalize(nomor))) return { nomor, urut, banom, programId, jenisKegiatan, tahun, periodeId };
        }
        return { field: 'nomor', error: 'Nomor urut pada cakupan ini sudah habis.' };
    }

    return {
        aturanBanom: (banom) => readonly(state.aturan[banom]),
        simpanAturan, rencana, nomorDicadangkan,
        catat: (nomorTerbit) => state.terbit.push({ ...nomorTerbit }),
    };
}
