<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\LetterNumberAllocation;
use App\Models\LetterNumberingRule;
use App\Models\LetterNumberSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterNumberAllocation>
 */
class LetterNumberAllocationFactory extends Factory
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
            'number_sequence_id' => LetterNumberSequence::factory(),
            'numbering_rule_id' => LetterNumberingRule::factory(),
            'sequence_number' => fake()->numberBetween(1, 999),
            'full_number_snapshot' => fake()->numerify('###/PC/A//####'),
        ];
    }
}
