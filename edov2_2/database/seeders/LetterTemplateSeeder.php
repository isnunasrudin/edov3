<?php

namespace Database\Seeders;

use App\Models\LetterIndexCode;
use App\Models\LetterTemplate;
use Illuminate\Database\Seeder;
use RuntimeException;

class LetterTemplateSeeder extends Seeder
{
    /**
     * Template admin contoh dari `seedTemplateSurat`.
     *
     * Fixture prototipe memakai klasifikasi `umum:A` yang tidak menyebut banom,
     * sedangkan tabel menyimpan satu `index_code_id`. Contoh ini diikat ke
     * kode indeks `IPNU:A`; padanan IPPNU dapat dibuat lewat UI.
     */
    public function run(): void
    {
        $indexCode = LetterIndexCode::query()
            ->where('scope', 'IPNU')
            ->where('code', 'A')
            ->first();

        if ($indexCode === null) {
            throw new RuntimeException('Kode indeks IPNU:A belum tersedia untuk template contoh.');
        }

        $name = 'Contoh Surat Undangan';

        LetterTemplate::query()->updateOrCreate(
            ['scope' => 'ADMIN', 'normalized_name' => LetterTemplate::normalizeName($name)],
            [
                'owner_user_id' => null,
                'index_code_id' => $indexCode->getKey(),
                'name' => $name,
                'document' => [
                    'title' => $name,
                    'pages' => [[
                        'id' => 'undangan-1',
                        'html' => '<p>Nomor: [Nomor surat]</p>'
                            .'<p>Perihal: Undangan [Nama kegiatan]</p>'
                            .'<p>Yth. [Nama penerima]<br>di tempat</p>'
                            .'<p>Dengan hormat,</p>'
                            .'<p>Kami mengundang Bapak/Ibu/Saudara untuk menghadiri [Nama kegiatan] yang akan dilaksanakan pada:</p>'
                            .'<p>Hari/tanggal: [Hari dan tanggal]<br>Waktu: [Waktu]<br>Tempat: [Tempat kegiatan]</p>'
                            .'<p>Atas perhatian dan kehadirannya, kami mengucapkan terima kasih.</p>'
                            .'<p>Hormat kami,</p><p>[Nama dan jabatan penanda tangan]</p>',
                    ]],
                    'settings' => [
                        'size' => 'A4',
                        'orientation' => 'portrait',
                        'headerHtml' => '<p style="text-align:center"><strong>[Nama organisasi]</strong><br>[Alamat sekretariat]</p><hr>',
                    ],
                ],
                'archived_at' => null,
            ],
        );
    }
}
