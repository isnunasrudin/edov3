<?php

namespace App\Models;

use Database\Factories\MembershipCardRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pengajuan KTA dari anggota untuk diproses pengurus.
 */
#[Fillable(['member_id', 'membership_card_id', 'status', 'submitted_at', 'processed_at'])]
class MembershipCardRequest extends Model
{
    /** @use HasFactory<MembershipCardRequestFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Anggota pengaju.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Kartu hasil pengajuan.
     *
     * @return BelongsTo<MembershipCard, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }
}
