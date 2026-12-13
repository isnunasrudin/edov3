<?php

namespace App\Models;

use Database\Factories\TrainingTypeMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keterkaitan katalog materi dengan jenis pengkaderan.
 *
 * Tabel ini memakai PK komposit `(training_type_id, training_material_id)`,
 * sehingga pakai `assign()` / `revoke()` untuk menulis.
 */
#[Fillable(['training_type_id', 'training_material_id', 'created_at'])]
class TrainingTypeMaterial extends Model
{
    /** @use HasFactory<TrainingTypeMaterialFactory> */
    use HasFactory;

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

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
     * Jenis pengkaderan.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /**
     * Katalog materi.
     *
     * @return BelongsTo<TrainingMaterial, $this>
     */
    public function trainingMaterial(): BelongsTo
    {
        return $this->belongsTo(TrainingMaterial::class);
    }

    /**
     * Tautkan materi ke jenis pengkaderan (idempoten).
     */
    public static function assign(string $trainingTypeId, string $trainingMaterialId): void
    {
        static::query()->updateOrInsert(
            [
                'training_type_id' => $trainingTypeId,
                'training_material_id' => $trainingMaterialId,
            ],
            ['created_at' => now()],
        );
    }

    /**
     * Lepas materi dari jenis pengkaderan.
     */
    public static function revoke(string $trainingTypeId, string $trainingMaterialId): int
    {
        return static::query()
            ->where('training_type_id', $trainingTypeId)
            ->where('training_material_id', $trainingMaterialId)
            ->delete();
    }
}
