<?php

namespace App\Models;

use Database\Factories\LetterNumberSequenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organizational_unit_id',
    'leadership_term_id',
    'direction',
    'reset_key',
    'sequence_key',
    'last_sequence_number',
])]
class LetterNumberSequence extends Model
{
    /** @use HasFactory<LetterNumberSequenceFactory> */
    use HasFactory, HasUlids;

    /**
     * Arah surat yang memakai penghitung.
     *
     * @var list<string>
     */
    public const DIRECTIONS = ['INCOMING', 'OUTGOING'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_sequence_number' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Unit pemilik seri.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Periode kepengurusan saat seri dimulai (null untuk reset tahunan).
     *
     * @return BelongsTo<LeadershipTerm, $this>
     */
    public function leadershipTerm(): BelongsTo
    {
        return $this->belongsTo(LeadershipTerm::class);
    }
}
