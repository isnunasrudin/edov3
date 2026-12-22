const ACRONYMS = {
    ipnu: 'IPNU', ippnu: 'IPPNU', nu: 'NU',
    pc: 'PC', pac: 'PAC', pk: 'PK', pr: 'PR', pw: 'PW', pp: 'PP', pci: 'PCI',
    sk: 'SK', sb: 'SB', skb: 'SKB', kta: 'KTA', nia: 'NIA', nik: 'NIK', rt: 'RT', rw: 'RW',
    sd: 'SD', smp: 'SMP', sma: 'SMA', smk: 'SMK', smkn: 'SMKN', sman: 'SMAN', mi: 'MI', mts: 'MTs', ma: 'MA',
    makesta: 'MAKESTA', lakmud: 'LAKMUD', lakut: 'LAKUT', latin: 'LATIN', latinas: 'LATINAS',
    latpel: 'LATPEL', latpelnas: 'LATPELNAS', osis: 'OSIS', pkk: 'PKK', bkk: 'BKK',
    bem: 'BEM', hmi: 'HMI', pmii: 'PMII',
};

/**
 * Normalisasi teks pengguna menjadi Pascal Case (kapital di awal setiap kata).
 * Singkatan umum organisasi/instansi dipertahankan kapitalisasinya.
 */
export function pascalCase(value) {
    const text = String(value ?? '').replace(/\s+/g, ' ').trim();
    if (!text) return '';

    return text.replace(/[\p{L}\p{N}]+(?:['’\-][\p{L}\p{N}]+)*/gu, (word) => {
        const key = word.toLocaleLowerCase('id-ID');
        if (Object.hasOwn(ACRONYMS, key)) return ACRONYMS[key];

        return key.replace(/(^|-)(\p{L})/gu, (_, prefix, letter) => prefix + letter.toLocaleUpperCase('id-ID'));
    });
}

/**
 * Normalkan RT/RW satu atau dua digit menjadi tepat dua digit.
 */
export function normalizeRtRw(value) {
    const text = String(value ?? '').trim();
    if (!text) return '';

    return /^\d{1,2}$/.test(text) ? text.padStart(2, '0') : text;
}
