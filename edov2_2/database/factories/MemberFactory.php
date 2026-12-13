<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'address_id' => null,
            'photo_file_id' => null,
            'name' => fake()->name(),
            'gender' => fake()->randomElement(array_keys(Member::GENDERS)),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-35 years', '-17 years'),
            'joined_year' => fake()->numberBetween(2015, 2026),
            'neighborhood_unit_code' => '01',
            'community_unit_code' => '02',
            'hamlet' => fake()->streetName(),
            'hobbies' => fake()->word(),
            'marital_status' => fake()->randomElement(['belum_menikah', 'menikah']),
            'occupation' => fake()->jobTitle(),
            'archived_at' => null,
        ];
    }

    /**
     * Anggota yang tertaut ke akun login.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->id,
        ]);
    }
}
