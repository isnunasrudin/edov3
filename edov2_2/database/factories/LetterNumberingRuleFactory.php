<?php

namespace Database\Factories;

use App\Models\LetterIndexCode;
use App\Models\LetterNumberingRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterNumberingRule>
 */
class LetterNumberingRuleFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'index_code_id' => null,
            'scope' => fake()->randomElement(['IPNU', 'IPPNU']),
            'number_format' => '{urut}/{tingkat}/{kode}/{periode}/{tahun_lahir}/{bulan_romawi}/{tahun_2}',
            'sequence_scope' => 'COMBINED',
            'reset_policy' => 'TERM',
            'minimum_digits' => 3,
            'version' => 1,
        ];
    }

    /**
     * Aturan format Surat Bersama untuk satu kode indeks.
     */
    public function joint(LetterIndexCode $indexCode): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope' => 'JOINT',
            'index_code_id' => $indexCode->getKey(),
            'number_format' => '{urut_bersama}/{tingkat}/{kode}/{periode_ipnu}-{periode_ippnu}/{bulan_romawi}/{tahun}',
        ]);
    }
}
