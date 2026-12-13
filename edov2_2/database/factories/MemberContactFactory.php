<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\MemberContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberContact>
 */
class MemberContactFactory extends Factory
{
    /**
     * Definisikan state bawaan model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'channel' => 'email',
            'normalized_value' => fake()->unique()->safeEmail(),
            'verified_at' => null,
        ];
    }

    /**
     * Kontak yang nomornya sudah terverifikasi.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'verified_at' => now(),
        ]);
    }
}
