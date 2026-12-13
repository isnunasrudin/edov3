<?php

namespace Database\Factories;

use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => fake()->unique()->numerify('35######'),
            'name' => 'Desa '.fake()->city(),
            'level' => 'desa',
        ];
    }

    /**
     * Wilayah turunan dari induk tertentu.
     */
    public function childOf(Address $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => $parent->id,
            'level' => 'kecamatan',
        ]);
    }
}
