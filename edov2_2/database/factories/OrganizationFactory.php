<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('ORG???')),
            'name' => 'Organisasi '.fake()->city(),
        ];
    }

    /**
     * Badan otonom yang dikenali aplikasi.
     */
    public function autonomousBody(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => $attributes['code'] ?? 'IPNU',
            'name' => $attributes['name'] ?? 'Ikatan Pelajar Nahdlatul Ulama',
        ]);
    }
}
