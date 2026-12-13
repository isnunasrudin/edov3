<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterArchiveEntry>
 */
class LetterArchiveEntryFactory extends Factory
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
            'sent_or_received_date' => now()->toDateString(),
            'status' => 'ARCHIVED',
            'local_reference_number' => null,
            'notes' => null,
            'archived_at' => now(),
        ];
    }

    /**
     * Entri surat masuk.
     */
    public function incoming(): static
    {
        return $this->state(fn (array $attributes): array => [
            'direction' => 'INCOMING',
        ]);
    }
}
