<?php

namespace App\Models;

use Database\Factories\AssessmentSchemaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Komponen penilaian untuk satu jenis pengkaderan.
 *
 * `training_material_id` boleh kosong (berlaku untuk semua materi jenis itu);
 * komponen berupa larik `{key, label, weight, maxScore}`.
 */
#[Fillable(['training_type_id', 'training_material_id', 'components'])]
class AssessmentSchema extends Model
{
    /** @use HasFactory<AssessmentSchemaFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'components' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan pemilik skema.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /**
     * Materi yang dibatasi, jika ada.
     *
     * @return BelongsTo<TrainingMaterial, $this>
     */
    public function trainingMaterial(): BelongsTo
    {
        return $this->belongsTo(TrainingMaterial::class);
    }
}
