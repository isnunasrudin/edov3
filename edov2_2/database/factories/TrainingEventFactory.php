<?php

namespace Database\Factories;

use App\Models\TrainingEvent;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingEvent>
 */
class TrainingEventFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->addDays(20);

        return [
            'training_type_id' => TrainingType::factory(),
            'start_date' => $startDate->toDateString(),
            'start_time' => '08:00',
            'duration_days' => 3,
            'location' => fake()->streetAddress(),
            'logo_file_id' => null,
            'external_organizer_name' => null,
            'registration_start_date' => now()->addDays(5)->toDateString(),
            'registration_end_date' => $startDate->copy()->subDays(5)->toDateString(),
            'force_registration_open' => false,
            'internal_capacity' => 20,
            'external_capacity' => 10,
            'grade_bands_snapshot' => [],
        ];
    }

    /**
     * Event dengan jadwal pendaftaran tetap terbuka.
     */
    public function forceOpenRegistration(): static
    {
        return $this->state(fn (array $attributes): array => [
            'force_registration_open' => true,
        ]);
    }
}
