<?php

namespace Database\Seeders;

use App\Models\PositionType;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Peran fungsional aplikasi, bukan jabatan kepemimpinan.
     *
     * Kode harus cocok dengan matriks di `config/access.php`. Peran
     * ditugaskan langsung per unit organisasi lewat `organizational_unit_users`.
     *
     * @var array<string, string>
     */
    private const ROLES = [
        'correspondence_admin' => 'Admin Persuratan',
        'cadre_admin' => 'Admin Kaderisasi',
        'membership_admin' => 'Admin Keanggotaan',
        'organization_admin' => 'Admin Organisasi',
        'database_admin' => 'Admin Database',
    ];

    /**
     * Isi peran fungsional.
     *
     * `position_types.role_id` tidak lagi dipakai: jabatan tidak memberi
     * akses aplikasi, jadi kolom dikosongkan bila sebelumnya terisi.
     */
    public function run(): void
    {
        foreach (self::ROLES as $code => $name) {
            Role::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }

        PositionType::query()->whereNotNull('role_id')->update(['role_id' => null]);
    }
}
