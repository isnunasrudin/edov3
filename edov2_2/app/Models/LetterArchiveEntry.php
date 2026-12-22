<?php

namespace App\Models;

use Database\Factories\LetterArchiveEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'letter_id',
    'organizational_unit_id',
    'direction',
    'sent_or_received_date',
    'status',
    'local_reference_number',
    'notes',
    'archived_at',
])]
class LetterArchiveEntry extends Model
{
    /** @use HasFactory<LetterArchiveEntryFactory> */
    use HasFactory, HasUlids;

    /**
     * Arah arsip: surat masuk atau surat keluar.
     *
     * @var list<string>
     */
    public const DIRECTIONS = ['INCOMING', 'OUTGOING'];

    public const STATUS_LABELS = [
        'PENDING' => 'Menunggu',
        'PROCESSING' => 'Diproses',
        'ISSUED' => 'Selesai',
    ];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_or_received_date' => 'date',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Surat yang diarsipkan.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Pimpinan pemilik entri arsip.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Batasi kueri ke entri yang belum diarsipkan.
     */
    public function scopeUnarchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Apakah entri ini surat keluar.
     */
    public function isOutgoing(): bool
    {
        return $this->direction === 'OUTGOING';
    }
}
