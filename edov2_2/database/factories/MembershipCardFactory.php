<?php

namespace Database\Factories;

use App\Models\MemberNumber;
use App\Models\MembershipCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipCard>
 */
class MembershipCardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_number_id' => MemberNumber::factory(),
            'version' => 1,
            'status' => MembershipCard::STATUS_ISSUED,
            'verification_code' => 'KTA'.strtoupper(fake()->unique()->bothify('????####')),
            'display_snapshot' => ['name' => fake()->name()],
            'file_id' => null,
            'issued_at' => now(),
        ];
    }
}
