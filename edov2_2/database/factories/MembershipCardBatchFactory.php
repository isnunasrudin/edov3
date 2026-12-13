<?php

namespace Database\Factories;

use App\Models\MembershipCardBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipCardBatch>
 */
class MembershipCardBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'BATCH-'.strtoupper(fake()->unique()->bothify('####-????')),
            'status' => MembershipCardBatch::STATUS_DRAFT,
            'printed_at' => null,
        ];
    }
}
