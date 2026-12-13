<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'address_id',
    'photo_file_id',
    'name',
    'national_id_ciphertext',
    'national_id_lookup_hash',
    'gender',
    'birth_place',
    'birth_date',
    'joined_year',
    'neighborhood_unit_code',
    'community_unit_code',
    'hamlet',
    'hobbies',
    'marital_status',
    'occupation',
    'archived_at',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUlids;

    /**
     * Kode jenis kelamin yang dikenal aplikasi beserta labelnya.
     *
     * @var array<string, string>
     */
    public const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_year' => 'integer',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Akun login yang tertaut, bila sudah ada.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Node wilayah tempat tinggal anggota.
     *
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Foto profil anggota.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'photo_file_id');
    }

    /**
     * Kanal kontak anggota (email, telepon, WhatsApp).
     *
     * @return HasMany<MemberContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(MemberContact::class);
    }

    /**
     * Batasi kueri ke anggota yang belum diarsipkan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
