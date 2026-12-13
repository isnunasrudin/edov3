<?php

namespace App\Models;

use Database\Factories\CertificateNumberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nomor sertifikat yang terbit untuk satu pendaftaran.
 *
 * Nomor yang dibatalkan tetap tersimpan (`voided_at`), sehingga hanya satu
 * nomor aktif per pendaftaran dan nomor lama tetap unik.
 */
#[Fillable([
    'enrollment_id',
    'organization_code',
    'numbering_rule_id',
    'number_sequence_id',
    'number',
    'issue_date',
    'sequence_number',
    'voided_at',
])]
class CertificateNumber extends Model
{
    /** @use HasFactory<CertificateNumberFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'sequence_number' => 'integer',
            'voided_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Pendaftaran yang menerima nomor.
     *
     * @return BelongsTo<TrainingEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(TrainingEnrollment::class);
    }

    /**
     * Aturan format yang dipakai saat nomor dibuat.
     *
     * @return BelongsTo<CertificateNumberingRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(CertificateNumberingRule::class, 'numbering_rule_id');
    }

    /**
     * Seri penghitung yang dipakai saat nomor dibuat.
     *
     * @return BelongsTo<CertificateNumberSequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(CertificateNumberSequence::class, 'number_sequence_id');
    }

    /**
     * Batasi query ke nomor yang masih aktif.
     *
     * @param  Builder<CertificateNumber>  $query
     * @return Builder<CertificateNumber>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }
}
