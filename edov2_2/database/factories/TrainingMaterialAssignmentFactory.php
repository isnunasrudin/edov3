<?php

namespace Database\Factories;

use App\Models\TrainingEvent;
use App\Models\TrainingMaterial;
use App\Models\TrainingMaterialAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingMaterialAssignment>
 */
class TrainingMaterialAssignmentFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'training_event_id' => TrainingEvent::factory(),
            'training_material_id' => TrainingMaterial::factory(),
            'sort_order' => 1,
            'is_required' => false,
            'material_snapshot' => [
                'code' => 'MAT-01',
                'name' => 'Materi contoh',
                'names_by_gender' => ['L' => 'Materi contoh', 'P' => 'Materi contoh'],
                'components' => [
                    ['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100],
                ],
            ],
        ];
    }

    /**
     * Penugasan materi wajib.
     */
    public function required(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_required' => true,
        ]);
    }
}
