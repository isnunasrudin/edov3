<?php

namespace App\Models;

use Database\Factories\LetterAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['letter_id', 'file_id', 'role'])]
class LetterAttachment extends Model
{
    /** @use HasFactory<LetterAttachmentFactory> */
    use HasFactory, HasUlids;

    /**
     * Peran berkas pada surat.
     *
     * @var list<string>
     */
    public const ROLES = ['FINAL_PDF', 'SCAN', 'ATTACHMENT'];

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
     * Surat pemilik berkas.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }

    /**
     * Metadata berkas di object storage.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'file_id');
    }
}
