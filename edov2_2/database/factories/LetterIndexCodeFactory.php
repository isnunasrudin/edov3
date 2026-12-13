<?php

namespace Database\Factories;

use App\Models\LetterIndexCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterIndexCode>
 */
class LetterIndexCodeFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => fake()->randomElement(['IPNU', 'IPPNU']),
            'category' => fake()->randomElement(['GENERAL', 'SPECIAL']),
            'code' => fake()->unique()->lexify('??'),
            'name' => 'Index '.fake()->words(2, true),
            'is_active' => true,
        ];
    }

    /**
     * Kode indeks Surat Bersama.
     */
    public function joint(): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope' => 'JOINT',
            'category' => 'JOINT',
        ]);
    }
}
