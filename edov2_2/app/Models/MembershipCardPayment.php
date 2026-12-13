<?php

namespace App\Models;

use Database\Factories\MembershipCardPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran pengajuan KTA. Alur pembayaran belum diaktifkan.
 */
#[Fillable(['membership_card_request_id', 'amount_idr', 'status', 'receipt_file_id'])]
class MembershipCardPayment extends Model
{
    /** @use HasFactory<MembershipCardPaymentFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Pengajuan yang dibayar.
     *
     * @return BelongsTo<MembershipCardRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(MembershipCardRequest::class, 'membership_card_request_id');
    }
}
