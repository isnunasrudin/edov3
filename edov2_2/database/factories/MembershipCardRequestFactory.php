<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembershipCardRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipCardRequest>
 */
class MembershipCardRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'membership_card_id' => null,
            'status' => MembershipCardRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'processed_at' => null,
        ];
    }
}
