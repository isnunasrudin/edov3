<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\PositionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PositionType>
 */
class PositionTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => null,
            'organization_code' => Organization::factory(),
            'code' => fake()->unique()->slug(2),
            'name' => fake()->jobTitle(),
            'category' => fake()->randomElement(PositionType::CATEGORIES),
            'type' => 'Pengurus',
            'allows_multiple_holders' => false,
            'restricted_to_village_or_institution_units' => false,
            'is_active' => true,
        ];
    }

    /**
     * Jabatan anggota yang boleh diisi banyak orang dan hanya untuk PR/PK.
     */
    public function memberPosition(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => 'Anggota',
            'type' => 'Anggota',
            'allows_multiple_holders' => true,
            'restricted_to_village_or_institution_units' => true,
        ]);
    }
}
