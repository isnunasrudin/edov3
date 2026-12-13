<?php

namespace App\Models;

use Database\Factories\CertificateNumberSequenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penghitung nomor sertifikat per banom, jenis pengkaderan, dan kunci reset.
 */
#[Fillable([
    'organization_code',
    'training_type_id',
    'leadership_term_id',
    'reset_key',
    'last_sequence_number',
])]
class CertificateNumberSequence extends Model
{
    /** @use HasFactory<CertificateNumberSequenceFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_sequence_number' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan pemilik seri.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /**
     * Periode kepengurusan yang dipakai saat reset per periode.
     *
     * @return BelongsTo<LeadershipTerm, $this>
     */
    public function leadershipTerm(): BelongsTo
    {
        return $this->belongsTo(LeadershipTerm::class);
    }
}
