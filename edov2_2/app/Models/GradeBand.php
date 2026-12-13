<?php

namespace App\Models;

use Database\Factories\GradeBandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rentang predikat bawaan untuk satu jenis pengkaderan.
 *
 * Nilai ini hanya menjadi acuan; event menyimpan salinan (snapshot) saat
 * dibuat sehingga perubahan di sini tidak mengubah riwayat penilaian.
 */
#[Fillable(['training_type_id', 'minimum_score', 'maximum_score', 'name'])]
class GradeBand extends Model
{
    /** @use HasFactory<GradeBandFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minimum_score' => 'decimal:3',
            'maximum_score' => 'decimal:3',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan pemilik rentang ini.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }
}
