<?php

namespace App\Models;

use Database\Factories\LetterTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'owner_user_id',
    'index_code_id',
    'scope',
    'name',
    'normalized_name',
    'document',
    'archived_at',
])]
class LetterTemplate extends Model
{
    /** @use HasFactory<LetterTemplateFactory> */
    use HasFactory, HasUlids;

    /**
     * Template admin dimiliki aplikasi; template privat dimiliki satu akun.
     *
     * @var list<string>
     */
    public const SCOPES = ['ADMIN', 'PRIVATE'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document' => 'array',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Pemilik template privat.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * Kode indeks yang terhubung ke template ini.
     *
     * @return BelongsTo<LetterIndexCode, $this>
     */
    public function indexCode(): BelongsTo
    {
        return $this->belongsTo(LetterIndexCode::class);
    }

    /**
     * Batasi kueri ke template yang belum diarsipkan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Bentuk normal nama template untuk keunikan per lingkup.
     */
    public static function normalizeName(string $name): string
    {
        return Str::of($name)->lower()->squish()->value();
    }
}
