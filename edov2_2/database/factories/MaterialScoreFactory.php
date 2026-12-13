<?php

namespace Database\Factories;

use App\Models\MaterialScore;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterialAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialScore>
 */
class MaterialScoreFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $score = fake()->randomFloat(2, 60, 100);

        return [
            'training_event_id' => TrainingEvent::factory(),
            'enrollment_id' => TrainingEnrollment::factory(),
            'material_assignment_id' => TrainingMaterialAssignment::factory(),
            'component_scores' => ['nilai' => $score],
            'calculated_score' => $score,
        ];
    }
}
