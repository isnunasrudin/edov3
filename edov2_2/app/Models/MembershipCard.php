<?php

namespace App\Models;

use Database\Factories\MembershipCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Versi kartu tanda anggota untuk satu NIA.
 *
 * `display_snapshot` menyimpan data yang dipakai saat kartu terbit agar
 * perubahan profil tidak mengubah kartu versi lama.
 */
#[Fillable([
    'member_number_id',
    'version',
    'status',
    'verification_code',
    'display_snapshot',
    'file_id',
    'issued_at',
])]
class MembershipCard extends Model
{
    /** @use HasFactory<MembershipCardFactory> */
    use HasFactory, HasUlids;

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_ISSUED = 'ISSUED';

    public const STATUS_REVOKED = 'REVOKED';

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'display_snapshot' => 'array',
            'issued_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * NIA yang menjadi dasar kartu.
     *
     * @return BelongsTo<MemberNumber, $this>
     */
    public function memberNumber(): BelongsTo
    {
        return $this->belongsTo(MemberNumber::class);
    }

    /**
     * Berkas PDF kartu, bila ada.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class);
    }

    /**
     * Pengajuan yang menghasilkan kartu ini.
     *
     * @return HasMany<MembershipCardRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(MembershipCardRequest::class);
    }

    /**
     * Batasi query ke kartu terbit.
     *
     * @param  Builder<MembershipCard>  $query
     * @return Builder<MembershipCard>
     */
    public function scopeIssued(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ISSUED);
    }
}
