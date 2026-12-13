<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\LetterParty;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterParty>
 */
class LetterPartyFactory extends Factory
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
            'party_role' => 'SENDER',
            'name_snapshot' => fake()->company(),
        ];
    }

    /**
     * Pihak yang ditulis manual tanpa unit.
     */
    public function manual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'organizational_unit_id' => null,
            'name_snapshot' => fake()->name(),
        ]);
    }

    /**
     * Pihak penerima.
     */
    public function recipient(): static
    {
        return $this->state(fn (array $attributes): array => [
            'party_role' => 'RECIPIENT',
        ]);
    }
}
