<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\MemberNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberNumber>
 */
class MemberNumberFactory extends Factory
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
            'organization_code' => 'IPNU',
            'number' => now()->format('Y').'.01.'.fake()->unique()->numerify('#####'),
            'source' => MemberNumber::SOURCE_MANUAL,
            'issued_at' => now(),
            'revoked_at' => null,
        ];
    }
}
