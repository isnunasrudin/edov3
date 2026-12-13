<?php

namespace Database\Factories;

use App\Models\CertificateNumberingRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateNumberingRule>
 */
class CertificateNumberingRuleFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_code' => 'IPNU',
            'version' => 1,
            'number_format' => '{urut}/SERT/{kegiatan}/{banom}/{bulan_romawi}/{tahun}',
            'reset_policy' => CertificateNumberingRule::RESET_YEAR,
            'minimum_digits' => 3,
        ];
    }
}
