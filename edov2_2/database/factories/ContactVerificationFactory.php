<?php

namespace Database\Factories;

use App\Models\ContactVerification;
use App\Models\MemberContact;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContactVerification>
 */
class ContactVerificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => MemberContact::factory(),
            'destination_snapshot' => fake()->safeEmail(),
            'token_hash' => hash('sha256', Str::random(32)),
            'attempt_count' => 0,
            'expires_at' => now()->addMinutes(10),
            'consumed_at' => null,
        ];
    }

    /**
     * Tantangan yang sudah kedaluwarsa.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
