<?php

namespace Database\Seeders;

use App\Models\LetterIndexCode;
use App\Models\LetterNumberingRule;
use Illuminate\Database\Seeder;

class LetterNumberingRuleSeeder extends Seeder
{
    /**
     * Format bawaan per banom, mengikuti `templateNomorDefault()` frontend.
     *
     * @var array<string, array{format: string, sequence: string, reset: string, digits: int}>
     */
    private const BANOM_RULES = [
        'IPNU' => [
            'format' => '{urut}/{tingkat}/{kode}/{periode}/{tahun_lahir}/{bulan_romawi}/{tahun_2}',
            'sequence' => 'COMBINED',
            'reset' => 'TERM',
            'digits' => 3,
        ],
        'IPPNU' => [
            'format' => '{urut}/{tingkat}/{kode}/{tahun_lahir}/{periode}/{bulan_romawi}/{tahun}',
            'sequence' => 'COMBINED',
            'reset' => 'TERM',
            'digits' => 3,
        ],
    ];

    /**
     * Format bawaan Surat Bersama, mengikuti `TEMPLATE_SURAT_BERSAMA`.
     */
    private const JOINT_FORMAT = '{urut_bersama}/{tingkat}/{kode}/{periode_ipnu}-{periode_ippnu}/{bulan_romawi}/{tahun}';

    /**
     * Isi aturan penomoran versi 1 untuk kedua banom dan setiap kode bersama.
     */
    public function run(): void
    {
        foreach (self::BANOM_RULES as $banom => $rule) {
            LetterNumberingRule::query()->updateOrCreate(
                ['scope' => $banom, 'index_code_id' => null, 'version' => 1],
                [
                    'number_format' => $rule['format'],
                    'sequence_scope' => $rule['sequence'],
                    'reset_policy' => $rule['reset'],
                    'minimum_digits' => $rule['digits'],
                ],
            );
        }

        $jointCodes = LetterIndexCode::query()->where('scope', 'JOINT')->get();

        foreach ($jointCodes as $indexCode) {
            LetterNumberingRule::query()->updateOrCreate(
                ['scope' => 'JOINT', 'index_code_id' => $indexCode->getKey(), 'version' => 1],
                [
                    'number_format' => self::JOINT_FORMAT,
                    'sequence_scope' => 'COMBINED',
                    'reset_policy' => 'TERM',
                    'minimum_digits' => 3,
                ],
            );
        }
    }
}
