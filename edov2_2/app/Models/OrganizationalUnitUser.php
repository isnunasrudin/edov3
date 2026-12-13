<?php

namespace App\Models;

use Database\Factories\OrganizationalUnitUserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penugasan peran langsung pada satu unit organisasi.
 *
 * Tabel ini memakai PK komposit `(user_id, organizational_unit_id, role_id)`,
 * sehingga model tidak punya kunci tunggal. Pakai `assign()` / `revoke()` untuk menulis;
 * `save()` Eloquent tidak dipakai di sini.
 */
#[Fillable(['user_id', 'organizational_unit_id', 'role_id', 'created_at'])]
class OrganizationalUnitUser extends Model
{
    /** @use HasFactory<OrganizationalUnitUserFactory> */
    use HasFactory;

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Akun yang ditugaskan.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Unit tempat penugasan berlaku.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Peran yang diberikan pada unit itu.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Berikan peran ke akun pada satu unit (idempoten).
     */
    public static function assign(int $userId, string $organizationalUnitId, string $roleId): void
    {
        static::query()->updateOrInsert(
            [
                'user_id' => $userId,
                'organizational_unit_id' => $organizationalUnitId,
                'role_id' => $roleId,
            ],
            ['created_at' => now()],
        );
    }

    /**
     * Cabut peran akun dari satu unit.
     */
    public static function revoke(int $userId, string $organizationalUnitId, string $roleId): int
    {
        return static::query()
            ->where('user_id', $userId)
            ->where('organizational_unit_id', $organizationalUnitId)
            ->where('role_id', $roleId)
            ->delete();
    }
}
