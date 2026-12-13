<?php

namespace Database\Factories;

use App\Models\CertificateNumber;
use App\Models\TrainingEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateNumber>
 */
class CertificateNumberFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * Nomor manual (tanpa seri) agar tidak bentrok dengan alokasi otomatis.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => TrainingEnrollment::factory(),
            'organization_code' => 'IPNU',
            'numbering_rule_id' => null,
            'number_sequence_id' => null,
            'number' => 'MANUAL/'.fake()->unique()->numerify('####').'/SERT/IPNU',
            'issue_date' => now()->toDateString(),
            'sequence_number' => null,
            'voided_at' => null,
        ];
    }
}
