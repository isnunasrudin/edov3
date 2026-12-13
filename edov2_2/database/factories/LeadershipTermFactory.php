<?php

namespace Database\Factories;

use App\Models\LeadershipTerm;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadershipTerm>
 */
class LeadershipTermFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->startOfYear();

        return [
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addYears(2)->subDay()->toDateString(),
            'term_number' => null,
            'is_active' => false,
            'approval_letter_number' => null,
            'approval_letter_file_id' => null,
        ];
    }

    /**
     * Periode yang berlaku sekarang.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
        ]);
    }
}
