<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingEnrollment>
 */
class TrainingEnrollmentFactory extends Factory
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
            'status' => TrainingEnrollment::STATUS_SUBMITTED,
            'is_external' => null,
            'certificate_file_id' => null,
        ];
    }

    /**
     * Pendaftaran yang sudah diterima sebagai peserta.
     */
    public function accepted(bool $isExternal = false): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TrainingEnrollment::STATUS_OK,
            'is_external' => $isExternal,
        ]);
    }
}
