<?php

namespace App\Models;

use Database\Factories\ContactVerificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'contact_id',
    'destination_snapshot',
    'token_hash',
    'attempt_count',
    'expires_at',
    'consumed_at',
])]
class ContactVerification extends Model
{
    /** @use HasFactory<ContactVerificationFactory> */
    use HasFactory, HasUlids;

    /**
     * Tabel ini hanya menyimpan `created_at`.
     */
    public const UPDATED_AT = null;

    /**
     * Batas percobaan verifikasi sebelum tantangan dianggap gagal.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kontak yang diverifikasi.
     *
     * @return BelongsTo<MemberContact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(MemberContact::class, 'contact_id');
    }

    /**
     * Tantangan masih berlaku: belum dikonsumsi, belum kedaluwarsa, dan
     * percobaan belum melewati batas.
     */
    public function isPending(): bool
    {
        return $this->consumed_at === null
            && $this->expires_at->isFuture()
            && $this->attempt_count < self::MAX_ATTEMPTS;
    }

    /**
     * Batasi kueri ke tantangan yang masih dapat dipakai.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempt_count', '<', self::MAX_ATTEMPTS);
    }
}
