<?php

namespace App\Models;

use Database\Factories\PositionTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * Kelompok jabatan, mengikuti Data Master prototipe.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['Pengurus Harian', 'Departemen', 'Lembaga', 'Badan', 'Anggota'];

    /**
     * Tipe jabatan: pengurus (kursi) atau anggota (bisa jamak).
     *
     * @var list<string>
     */
    public const TYPES = ['Pengurus', 'Anggota'];

    /**
     * Get the attributes that should be cast.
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
     * Role aplikasi yang diberikan jabatan ini, bila ada.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Banom pemilik jenis jabatan.
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_code', 'code');
    }

    /**
     * Batasi kueri ke jenis jabatan yang masih dipakai.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Jabatan anggota default banom; dipakai untuk mengisi jabatan otomatis
     * pada unit PK/PR dan tidak ditampilkan sebagai kursi jabatan.
     */
    public function scopeDefaultMember(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
