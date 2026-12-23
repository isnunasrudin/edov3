<?php

namespace App\Models;

use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'leadership_term_id',
    'member_id',
    'position_type_id',
    'historical_name',
    'status',
])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * Status keanggotaan yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const STATUSES = ['OK', 'ALUMNI', 'SUBMITTED'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Periode kepengurusan pemilik baris.
     *
     * @return BelongsTo<LeadershipTerm, $this>
     */
    public function leadershipTerm(): BelongsTo
    {
        return $this->belongsTo(LeadershipTerm::class);
    }

    /**
     * Anggota yang memegang jabatan; null untuk pengurus eksternal.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Jenis jabatan yang dipegang.
     *
     * @return BelongsTo<PositionType, $this>
     */
    public function positionType(): BelongsTo
    {
        return $this->belongsTo(PositionType::class);
    }

    /**
     * Batasi query ke keanggotaan berstatus OK.
     */
    public function scopeEffective(Builder $query): Builder
    {
        return $query->where('status', 'OK');
    }

    /**
     * Pengurus eksternal tidak punya akun anggota.
     */
    public function isExternal(): bool
    {
        return $this->member_id === null;
    }
}
