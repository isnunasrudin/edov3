<?php

namespace Database\Factories;

use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingType>
 */
class TrainingTypeFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('TYPE-####')),
            'type' => TrainingType::TYPE_FORMAL,
            'name' => 'Pengkaderan '.fake()->words(2, true),
        ];
    }

    /**
     * Jadikan jenis pengkaderan non-formal.
     */
    public function nonFormal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TrainingType::TYPE_NONFORMAL,
        ]);
    }
}
