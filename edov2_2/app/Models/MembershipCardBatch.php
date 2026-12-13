<?php

namespace App\Models;

use Database\Factories\MembershipCardBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Batch pencetakan kartu anggota.
 */
#[Fillable(['code', 'status', 'printed_at'])]
class MembershipCardBatch extends Model
{
    /** @use HasFactory<MembershipCardBatchFactory> */
    use HasFactory, HasUlids;

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_PRINTED = 'PRINTED';

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'printed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Kartu dalam batch.
     *
     * @return HasMany<MembershipCardBatchItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MembershipCardBatchItem::class, 'batch_id');
    }
}
