<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'code', 'name', 'level'])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory, HasUlids;

    /**
     * Level wilayah pada fixture `resources/data/alamat.json`.
     * Komisariat memakai node instansi, bukan wilayah administratif.
     */
    public const LEVELS = ['provinsi', 'kabupaten', 'kecamatan', 'desa', 'komisariat'];

    /**
     * Induk wilayah.
     *
     * @return BelongsTo<Address, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Wilayah turunan langsung.
     *
     * @return HasMany<Address, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
