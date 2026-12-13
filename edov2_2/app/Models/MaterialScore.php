<?php

namespace App\Models;

use Database\Factories\MaterialScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai satu peserta pada satu penugasan materi.
 *
 * `component_scores` menyimpan nilai tiap komponen, sedangkan
 * `calculated_score` adalah hasil pembobotan yang sudah dibulatkan.
 */
#[Fillable([
    'training_event_id',
    'enrollment_id',
    'material_assignment_id',
    'component_scores',
    'calculated_score',
])]
class MaterialScore extends Model
{
    /** @use HasFactory<MaterialScoreFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'component_scores' => 'array',
            'calculated_score' => 'decimal:3',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Event asal nilai.
     *
     * @return BelongsTo<TrainingEvent, $this>
     */
    public function trainingEvent(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class);
    }

    /**
     * Pendaftaran yang dinilai.
     *
     * @return BelongsTo<TrainingEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(TrainingEnrollment::class);
    }

    /**
     * Penugasan materi yang dinilai.
     *
     * @return BelongsTo<TrainingMaterialAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TrainingMaterialAssignment::class, 'material_assignment_id');
    }
}
