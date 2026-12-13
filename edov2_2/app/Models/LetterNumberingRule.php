<?php

namespace App\Models;

use Database\Factories\LetterNumberingRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'index_code_id',
    'scope',
    'number_format',
    'sequence_scope',
    'reset_policy',
    'minimum_digits',
    'version',
])]
class LetterNumberingRule extends Model
{
    /** @use HasFactory<LetterNumberingRuleFactory> */
    use HasFactory, HasUlids;

    /**
     * Tabel ini hanya menyimpan `created_at`.
     */
    public const UPDATED_AT = null;

    /**
     * Lingkup aturan: per banom atau per kode indeks Surat Bersama.
     *
     * @var list<string>
     */
    public const SCOPES = ['IPNU', 'IPPNU', 'JOINT'];

    /**
     * Cakupan penghitung seri.
     *
     * @var list<string>
     */
    public const SEQUENCE_SCOPES = ['COMBINED', 'CATEGORY', 'INDEX_CODE'];

    /**
     * Kapan seri dimulai ulang.
     *
     * @var list<string>
     */
    public const RESET_POLICIES = ['YEAR', 'TERM'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minimum_digits' => 'integer',
            'version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kode indeks untuk aturan Surat Bersama; null untuk aturan banom.
     *
     * @return BelongsTo<LetterIndexCode, $this>
     */
    public function indexCode(): BelongsTo
    {
        return $this->belongsTo(LetterIndexCode::class);
    }

    /**
     * Aturan berlaku untuk satu banom.
     */
    public function scopeForScope(Builder $query, string $scope): Builder
    {
        return $query->where('scope', $scope);
    }

    /**
     * Aturan banom (tanpa kode indeks).
     */
    public function scopeForBanom(Builder $query, string $banom): Builder
    {
        return $query->where('scope', $banom)->whereNull('index_code_id');
    }
}
