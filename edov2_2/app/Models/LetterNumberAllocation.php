<?php

namespace App\Models;

use Database\Factories\LetterNumberAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'letter_id',
    'number_sequence_id',
    'numbering_rule_id',
    'sequence_number',
    'full_number_snapshot',
])]
class LetterNumberAllocation extends Model
{
    /** @use HasFactory<LetterNumberAllocationFactory> */
    use HasFactory, HasUlids;

    /**
     * Tabel ini hanya menyimpan `created_at`.
     */
    public const UPDATED_AT = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Surat pemilik alokasi.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Penghitung seri yang dipakai.
     *
     * @return BelongsTo<LetterNumberSequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(LetterNumberSequence::class, 'number_sequence_id');
    }

    /**
     * Aturan penomoran yang dipakai.
     *
     * @return BelongsTo<LetterNumberingRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(LetterNumberingRule::class, 'numbering_rule_id');
    }
}
