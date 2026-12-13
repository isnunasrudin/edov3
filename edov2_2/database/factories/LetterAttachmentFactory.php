<?php

namespace Database\Factories;

use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterAttachment>
 */
class LetterAttachmentFactory extends Factory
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
            'file_id' => StoredFile::factory(),
            'role' => 'ATTACHMENT',
        ];
    }

    /**
     * PDF final hasil penerbitan.
     */
    public function finalPdf(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'FINAL_PDF',
        ]);
    }

    /**
     * Pindaian surat masuk.
     */
    public function scan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'SCAN',
        ]);
    }
}
