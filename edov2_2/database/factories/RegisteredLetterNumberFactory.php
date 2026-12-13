<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegisteredLetterNumber>
 */
class RegisteredLetterNumberFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'letter_id' => Letter::factory(),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'direction' => 'OUTGOING',
            'normalized_number' => fake()->unique()->numerify('###/PC/A/####'),
        ];
    }
}
