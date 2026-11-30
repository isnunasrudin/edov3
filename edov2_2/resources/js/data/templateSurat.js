export const seedTemplateSurat = [
    {
        id: 'contoh-undangan',
        jenis: 'admin',
        klasifikasi: 'umum:A',
        pemilikId: null,
        updatedAt: null,
        dokumen: {
            title: 'Contoh Surat Undangan',
            pages: [{
                id: 'undangan-1',
                html: `<p>Nomor: [Nomor surat]</p>
                    <p>Perihal: Undangan [Nama kegiatan]</p>
                    <p>Yth. [Nama penerima]<br>di tempat</p>
                    <p>Dengan hormat,</p>
                    <p>Kami mengundang Bapak/Ibu/Saudara untuk menghadiri [Nama kegiatan] yang akan dilaksanakan pada:</p>
                    <p>Hari/tanggal: [Hari dan tanggal]<br>Waktu: [Waktu]<br>Tempat: [Tempat kegiatan]</p>
                    <p>Atas perhatian dan kehadirannya, kami mengucapkan terima kasih.</p>
                    <p>Hormat kami,</p><p>[Nama dan jabatan penanda tangan]</p>`,
            }],
            settings: {
                size: 'A4',
                orientation: 'portrait',
                headerHtml: '<p style="text-align:center"><strong>[Nama organisasi]</strong><br>[Alamat sekretariat]</p><hr>',
            },
        },
    },
];
