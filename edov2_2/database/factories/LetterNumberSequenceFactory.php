<?php

namespace Database\Factories;

use App\Models\LeadershipTerm;
use App\Models\LetterNumberSequence;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterNumberSequence>
 */
class LetterNumberSequenceFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'leadership_term_id' => null,
            'direction' => 'OUTGOING',
            'reset_key' => (string) now()->year,
            'sequence_key' => 'COMBINED',
            'last_sequence_number' => 0,
        ];
    }

    /**
     * Seri yang di-reset per periode kepengurusan.
     */
    public function forTerm(LeadershipTerm $term): static
    {
        return $this->state(fn (array $attributes): array => [
            'leadership_term_id' => $term->getKey(),
            'reset_key' => $term->getKey(),
        ]);
    }
}
