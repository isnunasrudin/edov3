<?php

namespace Database\Factories;

use App\Models\CertificateNumberSequence;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateNumberSequence>
 */
class CertificateNumberSequenceFactory extends Factory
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
            'training_type_id' => TrainingType::factory(),
            'leadership_term_id' => null,
            'reset_key' => 'YEAR:'.now()->format('Y'),
            'last_sequence_number' => 0,
        ];
    }
}
