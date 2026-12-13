<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationalUnit>
 */
class OrganizationalUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_code' => Organization::factory(),
            'address_id' => null,
            'parent_id' => null,
            'level' => 'pc',
            'legacy_name' => 'PC '.fake()->city(),
            'secretariat_address' => fake()->streetAddress(),
            'logo_file_id' => null,
            'official_channels' => [],
            'archived_at' => null,
        ];
    }

    /**
     * Unit dengan node wilayah, tanpa nama lawas.
     */
    public function withAddress(Address $address, string $level = 'pac'): static
    {
        return $this->state(fn (array $attributes): array => [
            'address_id' => $address->id,
            'level' => $level,
            'legacy_name' => null,
        ]);
    }

    /**
     * Unit yang berada di bawah unit lain.
     */
    public function childOf(OrganizationalUnit $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->id,
            'organization_code' => $parent->organization_code,
        ]);
    }
}
