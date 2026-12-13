<?php

namespace App\Models;

use Database\Factories\PositionTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'role_id',
    'organization_code',
    'code',
    'name',
    'category',
    'type',
    'allows_multiple_holders',
    'restricted_to_village_or_institution_units',
    'is_active',
    'sort_order',
    'is_default',
])]
class PositionType extends Model
{
    /** @use HasFactory<PositionTypeFactory> */
    use HasFactory, HasUlids;

    /**
     * Kategori jabatan, mengikuti Master Data prototipe.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['Pengurus Harian', 'Departemen', 'Lembaga', 'Badan', 'Anggota'];

    /**
     * Jenis jabatan: `Pengurus` (satu kursi) atau `Anggota` (boleh jamak).
     *
     * @var list<string>
     */
    public const TYPES = ['Pengurus', 'Anggota'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allows_multiple_holders' => 'boolean',
            'restricted_to_village_or_institution_units' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Peran aplikasi yang diberikan jabatan ini, jika ada.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Badan otonom pemilik jenis jabatan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_code', 'code');
    }

    /**
     * Batasi query ke jenis jabatan yang masih dipakai.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Jabatan anggota bawaan badan otonom; dipakai untuk mengisi
     * jabatan pada unit PK/PR dan tidak ditampilkan sebagai kursi kepengurusan.
     */
    public function scopeDefaultMember(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    /**
     * Keanggotaan yang memakai jenis jabatan ini.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }
}
