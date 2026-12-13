<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Letter>
 */
class LetterFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => null,
            'created_by_user_id' => User::factory(),
            'draft_organizational_unit_id' => OrganizationalUnit::factory(),
            'status' => 'DRAFT',
            'document' => [
                'title' => 'Draft surat',
                'pages' => [['id' => 'page-1', 'html' => '<p>Isi surat</p>']],
                'settings' => ['size' => 'A4', 'orientation' => 'portrait'],
            ],
            'draft_form_data' => null,
            'number_override' => null,
            'sequence_number_override' => null,
            'issued_at' => null,
            'deleted_at' => null,
            'index_code_id' => null,
            'number_source' => null,
            'issuance_idempotency_key' => null,
            'full_number' => null,
            'index_code_snapshot' => null,
            'subject' => null,
            'letter_date' => null,
            'letterhead' => null,
        ];
    }

    /**
     * Draf milik satu pimpinan.
     */
    public function forUnit(OrganizationalUnit $unit): static
    {
        return $this->state(fn (array $attributes): array => [
            'draft_organizational_unit_id' => $unit->getKey(),
        ]);
    }

    /**
     * Surat yang sudah terbit dengan nomor manual.
     */
    public function issued(string $number = '001/TEST/2026'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ISSUED',
            'subject' => 'Perihal surat uji',
            'letter_date' => now()->toDateString(),
            'number_source' => 'MANUAL',
            'full_number' => $number,
            'issued_at' => now(),
        ]);
    }
}
