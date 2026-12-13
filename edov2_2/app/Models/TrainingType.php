<?php

namespace App\Models;

use Database\Factories\TrainingTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jenis pengkaderan, baik formal maupun non-formal.
 *
 * Kode dipakai sebagai acuan materi dan aturan penilaian, sedangkan `name`
 * menyimpan nama panjang yang tampil di UI.
 */
#[Fillable(['code', 'type', 'name'])]
class TrainingType extends Model
{
    /** @use HasFactory<TrainingTypeFactory> */
    use HasFactory, HasUlids;

    /** Jenis pengkaderan formal (kaderisasi berjenjang). */
    public const TYPE_FORMAL = 'FORMAL';

    /** Jenis pengkaderan non-formal (misalnya sekolah kader). */
    public const TYPE_NONFORMAL = 'NONFORMAL';

    /**
     * Kelompok jenis yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const TYPES = [self::TYPE_FORMAL, self::TYPE_NONFORMAL];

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
     * Rentang predikat bawaan jenis pengkaderan ini.
     *
     * @return HasMany<GradeBand, $this>
     */
    public function gradeBands(): HasMany
    {
        return $this->hasMany(GradeBand::class);
    }

    /**
     * Katalog materi yang berlaku untuk jenis ini.
     *
     * @return BelongsToMany<TrainingMaterial, $this>
     */
    public function trainingMaterials(): BelongsToMany
    {
        return $this->belongsToMany(
            TrainingMaterial::class,
            'training_type_materials',
            'training_type_id',
            'training_material_id',
        )->withPivot('created_at');
    }

    /**
     * Checklist berkas administrasi bawaan jenis ini.
     *
     * @return HasMany<TrainingChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(TrainingChecklistItem::class)->orderBy('sort_order');
    }

    /**
     * Event pengkaderan yang memakai jenis ini.
     *
     * @return HasMany<TrainingEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(TrainingEvent::class);
    }
}
