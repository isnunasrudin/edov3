<?php

namespace App\Models;

use Database\Factories\LeadershipTermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organizational_unit_id',
    'start_date',
    'end_date',
    'term_number',
    'is_active',
    'approval_letter_number',
    'approval_letter_file_id',
])]
class LeadershipTerm extends Model
{
    /** @use HasFactory<LeadershipTermFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'term_number' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Unit pemilik periode.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Kepengurusan periode ini.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Berkas SK yang mengesahkan periode.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function approvalLetter(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'approval_letter_file_id');
    }

    /**
     * Batasi query ke periode aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Apakah tanggal berada dalam rentang periode ini.
     */
    public function covers(string $date): bool
    {
        return $this->start_date->toDateString() <= $date
            && $this->end_date->toDateString() >= $date;
    }
}
