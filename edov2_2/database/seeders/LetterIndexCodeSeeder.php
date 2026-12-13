<?php

namespace Database\Seeders;

use App\Models\LetterIndexCode;
use Illuminate\Database\Seeder;

class LetterIndexCodeSeeder extends Seeder
{
    /**
     * Katalog kode indeks hasil impor `seedKodeSurat`.
     *
     * Kolom: [scope, kode, kategori, nama, aktif]. Scope `JOINT` untuk Surat
     * Bersama, sesuai aturan `(scope = 'JOINT') = (category = 'JOINT')`.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: bool}>
     */
    private const INDEX_CODES = [
        ['IPNU', 'A', 'GENERAL', 'Internal IPNU', true],
        ['IPNU', 'B', 'GENERAL', 'Eksternal IPNU', true],
        ['IPNU', 'C', 'GENERAL', 'NU, banom, dan lembaga NU', true],
        ['IPNU', 'SK', 'SPECIAL', 'Surat Keputusan', true],
        ['IPNU', 'SP', 'SPECIAL', 'Surat Pengesahan', true],
        ['IPNU', 'SPk', 'SPECIAL', 'Surat Pengangkatan', true],
        ['IPNU', 'SPh', 'SPECIAL', 'Surat Pemberhentian', true],
        ['IPNU', 'SRP', 'SPECIAL', 'Surat Rekomendasi Pengesahan', true],
        ['IPNU', 'SR', 'SPECIAL', 'Surat Rekomendasi', true],
        ['IPNU', 'SM', 'SPECIAL', 'Surat Mandat', true],
        ['IPNU', 'SPt', 'SPECIAL', 'Surat Pengantar', true],
        ['IPNU', 'ST', 'SPECIAL', 'Surat Tugas', true],
        ['IPNU', 'SKt', 'SPECIAL', 'Surat Keterangan', true],
        ['IPNU', 'SPi', 'SPECIAL', 'Surat Peringatan', true],
        ['IPNU', 'SI', 'SPECIAL', 'Surat Instruksi', true],
        ['IPNU', 'SPy', 'SPECIAL', 'Surat Pernyataan', true],
        ['IPNU', 'SE', 'SPECIAL', 'Surat Edaran', true],
        ['IPNU', 'SKu', 'SPECIAL', 'Surat Kuasa', true],
        ['IPPNU', 'A', 'GENERAL', 'Internal IPPNU', true],
        ['IPPNU', 'B', 'GENERAL', 'Eksternal IPPNU', true],
        ['IPPNU', 'C', 'GENERAL', 'NU, banom, dan lembaga NU', true],
        ['IPPNU', 'SK', 'SPECIAL', 'Surat Keputusan', true],
        ['IPPNU', 'SP', 'SPECIAL', 'Surat Pengesahan', true],
        ['IPPNU', 'SPk', 'SPECIAL', 'Surat Pengangkatan', true],
        ['IPPNU', 'SPh', 'SPECIAL', 'Surat Pemberhentian', true],
        ['IPPNU', 'SRP', 'SPECIAL', 'Surat Rekomendasi Pengesahan', true],
        ['IPPNU', 'SR', 'SPECIAL', 'Surat Rekomendasi', true],
        ['IPPNU', 'SM', 'SPECIAL', 'Surat Mandat', true],
        ['IPPNU', 'SPt', 'SPECIAL', 'Surat Pengantar', true],
        ['IPPNU', 'S.Ket', 'SPECIAL', 'Surat Keterangan', true],
        ['IPPNU', 'Sk', 'SPECIAL', 'Surat Kuasa', true],
        ['IPPNU', 'S.Ins. PP', 'SPECIAL', 'Instruksi PP', true],
        ['IPPNU', 'S.Ins. PW', 'SPECIAL', 'Instruksi PW', true],
        ['IPPNU', 'S.Ins. PC', 'SPECIAL', 'Instruksi PC', true],
        ['IPPNU', 'S.Ins. PAC', 'SPECIAL', 'Instruksi PAC', true],
        ['IPPNU', 'Si. PP', 'SPECIAL', 'Siaran PP', true],
        ['IPPNU', 'Si. PW', 'SPECIAL', 'Siaran PW', true],
        ['IPPNU', 'Si. PC', 'SPECIAL', 'Siaran PC', true],
        ['IPPNU', 'Si. PAC', 'SPECIAL', 'Siaran PAC', true],
        ['IPPNU', 'Si. PR', 'SPECIAL', 'Siaran PR', true],
        ['IPPNU', 'Si. PK', 'SPECIAL', 'Siaran PK', true],
        ['IPPNU', 'Si. PCI', 'SPECIAL', 'Siaran PCI', true],
        ['JOINT', 'SB', 'JOINT', 'Surat Bersama', true],
        ['JOINT', 'SKB', 'JOINT', 'Surat Keputusan Bersama', true],
    ];

    /**
     * Isi katalog kode indeks. Unik pada pasangan scope + kode.
     */
    public function run(): void
    {
        foreach (self::INDEX_CODES as [$scope, $code, $category, $name, $isActive]) {
            LetterIndexCode::query()->updateOrCreate(
                ['scope' => $scope, 'code' => $code],
                ['category' => $category, 'name' => $name, 'is_active' => $isActive],
            );
        }
    }
}
