<?php

namespace Database\Factories;

use App\Models\AssessmentSchema;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentSchema>
 */
class AssessmentSchemaFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'training_type_id' => TrainingType::factory(),
            'training_material_id' => null,
            'components' => [
                ['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100],
            ],
        ];
    }
}
