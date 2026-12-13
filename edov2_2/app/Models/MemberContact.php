<?php

namespace App\Models;

use Database\Factories\MemberContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['member_id', 'channel', 'normalized_value', 'verified_at'])]
class MemberContact extends Model
{
    /** @use HasFactory<MemberContactFactory> */
    use HasFactory, HasUlids;

    /**
     * Kanal kontak yang dikenal aplikasi.
     *
     * @var list<string>
     */
    public const CHANNELS = ['email', 'telepon', 'whatsapp'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Anggota pemilik kontak.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Riwayat tantangan verifikasi untuk kanal ini.
     *
     * @return HasMany<ContactVerification, $this>
     */
    public function verifications(): HasMany
    {
        return $this->hasMany(ContactVerification::class, 'contact_id');
    }
}
