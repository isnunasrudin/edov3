<?php

namespace App\Models;

use Database\Factories\TrainingChecklistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Item checklist berkas administrasi untuk satu jenis pengkaderan.
 *
 * TOR dan LPJ hanya punya satu berkas per event; foto dan berkas lain dapat
 * memiliki beberapa berkas dengan kunci sesi berbeda.
 */
#[Fillable(['training_type_id', 'attachment_type', 'item_name', 'is_required', 'sort_order'])]
class TrainingChecklistItem extends Model
{
    /** @use HasFactory<TrainingChecklistItemFactory> */
    use HasFactory, HasUlids;

    /** Dokumen TOR kegiatan. */
    public const TYPE_TOR = 'tor';

    /** Dokumen LPJ kegiatan. */
    public const TYPE_LPJ = 'lpj';

    /** Dokumentasi foto kegiatan. */
    public const TYPE_PHOTO = 'photo';

    /** Berkas lain di luar checklist. */
    public const TYPE_OTHER = 'other';

    /**
     * Jenis berkas yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const TYPES = [self::TYPE_TOR, self::TYPE_LPJ, self::TYPE_PHOTO, self::TYPE_OTHER];

    /**
     * Jenis berkas yang hanya boleh satu per event.
     *
     * @var list<string>
     */
    public const SINGLE_TYPES = [self::TYPE_TOR, self::TYPE_LPJ];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan pemilik checklist.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /**
     * Kunci sesi unggahan untuk item ini.
     *
     * TOR/LPJ memakai kunci tetap kosong; foto dan berkas lain memakai slug
     * nama item agar unggahan dapat dicocokkan.
     */
    public function sessionKey(): string
    {
        return in_array($this->attachment_type, self::SINGLE_TYPES, true)
            ? ''
            : Str::slug($this->item_name);
    }
}
