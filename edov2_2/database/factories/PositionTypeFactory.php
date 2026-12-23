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
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => null,
            'parent_id' => null,
            'organization_code' => Organization::factory(),
            'code' => fake()->unique()->slug(2),
            'name' => fake()->jobTitle(),
            'category' => fake()->randomElement(PositionType::CATEGORIES),
            'type' => 'Pengurus',
            'allows_multiple_holders' => false,
            'restricted_to_village_or_institution_units' => false,
            'allowed_levels' => null,
            'is_active' => true,
        ];
    }

    /**
     * Jadikan jabatan sebagai sub-jabatan dari induk.
     */
    public function childOf(PositionType $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->getKey(),
            'organization_code' => $parent->organization_code,
            'category' => $parent->category,
        ]);
    }

    /**
     * Batasi jabatan ke tingkat pimpinan tertentu.
     *
     * @param  list<string>  $levels
     */
    public function forLevels(array $levels): static
    {
        return $this->state(fn (array $attributes): array => [
            'allowed_levels' => $levels,
        ]);
    }

    /**
     * Jabatan anggota yang boleh dipegang beberapa orang dan terbatas untuk PR/PK.
     */
    public function memberPosition(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => 'Anggota',
            'type' => 'Anggota',
            'allows_multiple_holders' => true,
            'restricted_to_village_or_institution_units' => true,
            'allowed_levels' => ['pk', 'pr'],
        ]);
    }
}
