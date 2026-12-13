<?php

namespace App\Models;

use Database\Factories\MembershipCardBatchItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kartu pada satu slot batch cetak.
 */
#[Fillable(['batch_id', 'membership_card_id', 'slot', 'created_at'])]
class MembershipCardBatchItem extends Model
{
    /** @use HasFactory<MembershipCardBatchItemFactory> */
    use HasFactory;

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Batch pemilik slot.
     *
     * @return BelongsTo<MembershipCardBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(MembershipCardBatch::class, 'batch_id');
    }

    /**
     * Kartu pada slot.
     *
     * @return BelongsTo<MembershipCard, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }
}
