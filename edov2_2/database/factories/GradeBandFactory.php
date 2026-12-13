<?php

namespace Database\Factories;

use App\Models\GradeBand;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeBand>
 */
class GradeBandFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $minimum = fake()->randomFloat(3, 0, 70);

        return [
            'training_type_id' => TrainingType::factory(),
            'minimum_score' => $minimum,
            'maximum_score' => min(100, $minimum + fake()->randomFloat(3, 10, 30)),
            'name' => fake()->randomElement(['Kurang', 'Cukup', 'Baik', 'Sangat Baik']),
        ];
    }

    /**
     * Kaitkan ke jenis pengkaderan tertentu.
     */
    public function forType(TrainingType $type): static
    {
        return $this->state(fn (array $attributes): array => [
            'training_type_id' => $type->getKey(),
        ]);
    }
}
