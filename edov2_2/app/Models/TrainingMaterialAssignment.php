<?php

namespace App\Models;

use Database\Factories\TrainingMaterialAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Materi yang ditugaskan pada satu event pengkaderan.
 *
 * `material_snapshot` menyalin kode, nama, dan komponen penilaian saat
 * penugasan dibuat agar perubahan katalog tidak mengubah riwayat.
 */
#[Fillable(['training_event_id', 'training_material_id', 'sort_order', 'material_snapshot', 'is_required'])]
class TrainingMaterialAssignment extends Model
{
    /** @use HasFactory<TrainingMaterialAssignmentFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'material_snapshot' => 'array',
            'is_required' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Event pemilik penugasan.
     *
     * @return BelongsTo<TrainingEvent, $this>
     */
    public function trainingEvent(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class);
    }

    /**
     * Katalog materi asal.
     *
     * @return BelongsTo<TrainingMaterial, $this>
     */
    public function trainingMaterial(): BelongsTo
    {
        return $this->belongsTo(TrainingMaterial::class);
    }

    /**
     * Nilai peserta pada penugasan ini.
     *
     * @return HasMany<MaterialScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(MaterialScore::class, 'material_assignment_id');
    }
}
