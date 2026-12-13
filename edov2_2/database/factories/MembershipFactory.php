<?php

namespace Database\Factories;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PositionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'leadership_term_id' => LeadershipTerm::factory(),
            'member_id' => Member::factory(),
            'position_type_id' => PositionType::factory(),
            'historical_name' => null,
            'status' => 'OK',
        ];
    }

    /**
     * Pengurus eksternal tanpa profil anggota.
     */
    public function external(): static
    {
        return $this->state(fn (array $attributes): array => [
            'member_id' => null,
            'historical_name' => fake()->name(),
        ]);
    }

    /**
     * Kaitkan ke periode tertentu.
     */
    public function forTerm(LeadershipTerm $term): static
    {
        return $this->state(fn (array $attributes): array => [
            'leadership_term_id' => $term->getKey(),
        ]);
    }
}
