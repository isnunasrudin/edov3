<?php

namespace App\Models;

use Database\Factories\LetterIndexCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'category', 'scope', 'name', 'is_active'])]
class LetterIndexCode extends Model
{
    /** @use HasFactory<LetterIndexCodeFactory> */
    use HasFactory, HasUlids;

    /**
     * Banom pemilik kode indeks; `JOINT` untuk Surat Bersama.
     *
     * @var list<string>
     */
    public const SCOPES = ['IPNU', 'IPPNU', 'JOINT'];

    /**
     * Kategori kode indeks. `JOINT` hanya dipakai bersama scope `JOINT`.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['GENERAL', 'SPECIAL', 'JOINT'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Template yang memakai kode indeks ini.
     *
     * @return HasMany<LetterTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class, 'index_code_id');
    }

    /**
     * Aturan penomoran yang memakai kode ini.
     *
     * @return HasMany<LetterNumberingRule, $this>
     */
    public function numberingRules(): HasMany
    {
        return $this->hasMany(LetterNumberingRule::class, 'index_code_id');
    }

    /**
     * Surat yang memakai kode ini saat terbit.
     *
     * @return HasMany<Letter, $this>
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class, 'index_code_id');
    }

    /**
     * Batasi kueri ke kode indeks yang masih aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
