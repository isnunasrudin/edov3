<?php

namespace Database\Factories;

use App\Models\TrainingMaterial;
use App\Models\TrainingType;
use App\Models\TrainingTypeMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingTypeMaterial>
 */
class TrainingTypeMaterialFactory extends Factory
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
            'training_material_id' => TrainingMaterial::factory(),
        ];
    }
}
