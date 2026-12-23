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
use Illuminate\Database\Eloquent\SoftDeletes;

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
    use HasFactory, HasUlids, SoftDeletes;

    public const DELETED_AT = 'archived_at';

    /**
     * Kode gender yang dikenali aplikasi beserta labelnya.
     *
     * @var array<string, string>
     */
    public const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    /**
     * Banom anggota berdasarkan jenis kelamin.
     *
     * @var array<string, string>
     */
    public const BANOMS = ['L' => 'IPNU', 'P' => 'IPPNU'];

    /**
     * Banom untuk jenis kelamin anggota.
     */
    public static function banomForGender(?string $gender): ?string
    {
        return self::BANOMS[$gender] ?? null;
    }

    /**
     * Jenis kelamin untuk kode banom.
     */
    public static function genderForBanom(?string $banom): ?string
    {
        $gender = array_search($banom, self::BANOMS, true);

        return $gender === false ? null : $gender;
    }

    /**
     * Atribut yang perlu di-cast.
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
     * Akun login tertaut, jika ada.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Node wilayah tempat anggota tinggal.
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
     * Riwayat nomor anggota.
     *
     * @return HasMany<MemberNumber, $this>
     */
    public function numbers(): HasMany
    {
        return $this->hasMany(MemberNumber::class);
    }

    /**
     * Riwayat pendidikan anggota.
     *
     * @return HasMany<MemberEducationRecord, $this>
     */
    public function educationRecords(): HasMany
    {
        return $this->hasMany(MemberEducationRecord::class);
    }

    /**
     * Rekam keanggotaan anggota.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Batasi query ke anggota yang tidak diarsipkan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
