<?php

namespace App\Models;

use Database\Factories\TrainingMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Katalog materi pengkaderan.
 *
 * Nama dapat berbeda per gender (mis. "Kader Putra"/"Kader Putri") dan
 * disimpan sebagai objek `names_by_gender`. Komponen penilaian tinggal di
 * `assessment_schemas`, bukan di sini.
 */
#[Fillable(['code', 'name', 'names_by_gender', 'is_active', 'is_required'])]
class TrainingMaterial extends Model
{
    /** @use HasFactory<TrainingMaterialFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'names_by_gender' => 'array',
            'is_active' => 'boolean',
            'is_required' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan yang memakai materi ini.
     *
     * @return BelongsToMany<TrainingType, $this>
     */
    public function trainingTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            TrainingType::class,
            'training_type_materials',
            'training_material_id',
            'training_type_id',
        )->withPivot('created_at');
    }

    /**
     * Skema penilaian yang tersedia untuk materi ini.
     *
     * @return HasMany<AssessmentSchema, $this>
     */
    public function assessmentSchemas(): HasMany
    {
        return $this->hasMany(AssessmentSchema::class);
    }

    /**
     * Penugasan materi pada event.
     *
     * @return HasMany<TrainingMaterialAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TrainingMaterialAssignment::class);
    }

    /**
     * Batasi query ke materi yang masih aktif.
     *
     * @param  Builder<TrainingMaterial>  $query
     * @return Builder<TrainingMaterial>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Batasi query ke materi wajib.
     */
    public function scopeRequired(Builder $query): Builder
    {
        return $query->where('is_required', true);
    }

    /**
     * Batasi query ke materi tambahan.
     */
    public function scopeAdditional(Builder $query): Builder
    {
        return $query->where('is_required', false);
    }
}
