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
    'parent_id',
    'organization_code',
    'code',
    'name',
    'category',
    'type',
    'allows_multiple_holders',
    'restricted_to_village_or_institution_units',
    'allowed_levels',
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
            'allowed_levels' => 'array',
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
     * Induk jabatan dalam hierarki.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Sub-jabatan di bawah jabatan ini.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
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

    /**
     * Level yang ditetapkan langsung pada jabatan ini.
     *
     * Null berarti belum ditentukan (mengikuti induk atau semua level).
     *
     * @return list<string>|null
     */
    public function ownAllowedLevels(): ?array
    {
        $levels = array_values(array_unique(array_filter(
            array_map(
                fn (mixed $level): ?string => is_string($level) ? strtolower($level) : null,
                (array) ($this->allowed_levels ?? []),
            ),
            fn (?string $level): bool => $level !== null && in_array($level, OrganizationalUnit::LEVELS, true),
        )));

        if ($levels !== []) {
            return $levels;
        }

        if ($this->restricted_to_village_or_institution_units || $this->type === 'Anggota') {
            return ['pk', 'pr'];
        }

        return null;
    }

    /**
     * Level efektif setelah mewarisi batas dari induk.
     *
     * Null berarti semua level diperbolehkan.
     *
     * @return list<string>|null
     */
    public function allowedLevelSet(): ?array
    {
        $own = $this->ownAllowedLevels();

        if ($this->parent_id === null) {
            return $own;
        }

        $parent = $this->relationLoaded('parent')
            ? $this->parent
            : self::query()->find($this->parent_id);

        if ($parent === null) {
            return $own;
        }

        $parentSet = $parent->allowedLevelSet();

        if ($own === null) {
            return $parentSet;
        }

        if ($parentSet === null) {
            return $own;
        }

        return array_values(array_intersect($own, $parentSet));
    }

    /**
     * Daftar tingkat pimpinan yang boleh memakai jabatan ini.
     *
     * Kosong berarti semua tingkat.
     *
     * @return list<string>
     */
    public function effectiveAllowedLevels(): array
    {
        return $this->allowedLevelSet() ?? [];
    }

    /**
     * Apakah jabatan boleh dipakai pada tingkat pimpinan tertentu.
     */
    public function allowsUnitLevel(?string $level): bool
    {
        if ($level === null || $level === '') {
            return false;
        }

        $allowed = $this->allowedLevelSet();

        return $allowed === null || in_array(strtolower($level), $allowed, true);
    }
}
