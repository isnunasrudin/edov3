<?php

namespace Database\Factories;

use App\Models\OrganizationalUnit;
use App\Models\TrainingEvent;
use App\Models\TrainingOrganizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingOrganizer>
 */
class TrainingOrganizerFactory extends Factory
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
            'organizational_unit_id' => OrganizationalUnit::factory(),
        ];
    }
}
