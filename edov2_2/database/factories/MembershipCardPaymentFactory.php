<?php

namespace Database\Factories;

use App\Models\MembershipCardPayment;
use App\Models\MembershipCardRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipCardPayment>
 */
class MembershipCardPaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'membership_card_request_id' => MembershipCardRequest::factory(),
            'amount_idr' => 0,
            'status' => 'PAID',
            'receipt_file_id' => null,
        ];
    }
}
