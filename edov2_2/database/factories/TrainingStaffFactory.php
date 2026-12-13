<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\TrainingEvent;
use App\Models\TrainingStaff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingStaff>
 */
class TrainingStaffFactory extends Factory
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
            'member_id' => Member::factory(),
            'role' => TrainingStaff::ROLE_TRAINER,
        ];
    }
}
