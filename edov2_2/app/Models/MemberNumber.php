<?php

namespace App\Models;

use Database\Factories\MemberNumberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nomor Induk Anggota (NIA) milik seorang anggota.
 *
 * Nomor unik per banom; satu anggota hanya boleh punya satu nomor aktif.
 * Nomor yang dicabut tetap disimpan sebagai riwayat.
 */
#[Fillable(['member_id', 'organization_code', 'number', 'source', 'issued_at', 'revoked_at'])]
class MemberNumber extends Model
{
    /** @use HasFactory<MemberNumberFactory> */
    use HasFactory, HasUlids;

    /** Nomor yang diterbitkan manual oleh pengurus. */
    public const SOURCE_MANUAL = 'MANUAL';

    /** Nomor hasil impor data lama. */
    public const SOURCE_IMPORT = 'IMPORT';

    /** Nomor hasil sinkronisasi. */
    public const SOURCE_SYNC = 'SYNC';

    /**
     * Sumber nomor yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const SOURCES = [self::SOURCE_MANUAL, self::SOURCE_IMPORT, self::SOURCE_SYNC];

    public const UPDATED_AT = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Anggota pemilik nomor.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Banom penerbit nomor.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_code', 'code');
    }

    /**
     * Batasi query ke nomor yang masih aktif.
     *
     * @param  Builder<MemberNumber>  $query
     * @return Builder<MemberNumber>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
