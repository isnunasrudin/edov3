<?php

namespace Database\Factories;

use App\Models\TrainingMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingMaterial>
 */
class TrainingMaterialFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Materi '.fake()->words(2, true);

        return [
            'code' => strtoupper(fake()->unique()->bothify('MAT-####')),
            'name' => $name,
            'names_by_gender' => ['L' => $name, 'P' => $name],
            'is_active' => true,
            'is_required' => false,
        ];
    }

    /**
     * Materi wajib untuk jenis pengkaderan.
     */
    public function required(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_required' => true,
        ]);
    }

    /**
     * Materi tambahan yang dapat dipilih manual per event.
     */
    public function additional(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_required' => false,
        ]);
    }
}
