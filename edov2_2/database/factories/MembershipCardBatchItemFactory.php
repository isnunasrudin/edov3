<?php

namespace Database\Factories;

use App\Models\MembershipCard;
use App\Models\MembershipCardBatch;
use App\Models\MembershipCardBatchItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipCardBatchItem>
 */
class MembershipCardBatchItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_id' => MembershipCardBatch::factory(),
            'membership_card_id' => MembershipCard::factory(),
            'slot' => 1,
        ];
    }
}
