<?php

namespace App\Models;

use Database\Factories\LetterPartyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['letter_id', 'organizational_unit_id', 'party_role', 'name_snapshot'])]
class LetterParty extends Model
{
    /** @use HasFactory<LetterPartyFactory> */
    use HasFactory, HasUlids;

    /**
     * Peran pihak surat.
     *
     * @var list<string>
     */
    public const ROLES = ['SENDER', 'RECIPIENT'];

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
     * Surat pemilik pihak ini.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Pimpinan asal atau tujuan; null untuk pihak manual.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Apakah pihak ini ditulis manual tanpa unit.
     */
    public function isManual(): bool
    {
        return $this->organizational_unit_id === null;
    }
}
