<?php

namespace App\Models;

use Database\Factories\CertificateNumberingRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Aturan format nomor sertifikat untuk satu banom.
 *
 * Versi baru boleh ditambahkan; nomor yang sudah terbit tetap menyimpan
 * referensi ke aturan versi yang dipakai.
 */
#[Fillable(['organization_code', 'version', 'number_format', 'reset_policy', 'minimum_digits'])]
class CertificateNumberingRule extends Model
{
    /** @use HasFactory<CertificateNumberingRuleFactory> */
    use HasFactory, HasUlids;

    /** Reset penghitung setiap tahun. */
    public const RESET_YEAR = 'YEAR';

    /** Reset penghitung setiap periode kepengurusan. */
    public const RESET_TERM = 'TERM';

    /** Hanya `created_at` yang disimpan untuk aturan. */
    public const UPDATED_AT = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'minimum_digits' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Banom pemilik aturan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_code', 'code');
    }

    /**
     * Nomor sertifikat yang memakai aturan ini.
     *
     * @return HasMany<CertificateNumber, $this>
     */
    public function numbers(): HasMany
    {
        return $this->hasMany(CertificateNumber::class, 'numbering_rule_id');
    }
}
