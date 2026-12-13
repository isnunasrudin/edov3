<?php

namespace App\Models;

use Database\Factories\RegisteredLetterNumberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['letter_id', 'organizational_unit_id', 'direction', 'normalized_number'])]
class RegisteredLetterNumber extends Model
{
    /** @use HasFactory<RegisteredLetterNumberFactory> */
    use HasFactory, HasUlids;

    /**
     * Tabel ini hanya menyimpan `created_at`.
     */
    public const UPDATED_AT = null;

    /**
     * Arah nomor yang dicatat.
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
            'created_at' => 'datetime',
        ];
    }

    /**
     * Surat pemilik nomor.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Pimpinan yang mencatat nomor.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }
}
