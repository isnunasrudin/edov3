<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationalUnitUserSeeder extends Seeder
{
    /**
     * Siapkan satu akun demo dengan dua penugasan fungsional:
     * - Admin Persuratan pada PC IPNU Trenggalek;
     * - Admin Keanggotaan pada PC IPPNU Trenggalek.
     *
     * Profil anggota ditautkan hanya untuk data demo; akses sepenuhnya berasal
     * dari penugasan peran, bukan dari jabatan.
     */
    public function run(): void
    {
        $user = User::query()->where('email', 'test@example.com')->first();

        if ($user === null) {
            return;
        }

        $member = Member::query()->where('name', 'Ahmad Fauzan Hidayat')->first();

        if ($member !== null && $member->user_id === null) {
            $member->update(['user_id' => $user->getKey()]);
        }

        $assignments = [
            ['PC IPNU Trenggalek', 'correspondence_admin'],
            ['PC IPPNU Trenggalek', 'membership_admin'],
            // Akses Data Master (kode indeks) agar akun demo bisa mencoba katalog.
            ['PC IPNU Trenggalek', 'database_admin'],
        ];

        $roleIds = Role::query()->pluck('id', 'code');
        $unitIds = OrganizationalUnit::query()->pluck('id', 'legacy_name');

        foreach ($assignments as [$unitName, $roleCode]) {
            if (! isset($unitIds[$unitName], $roleIds[$roleCode])) {
                continue;
            }

            OrganizationalUnitUser::assign($user->getKey(), $unitIds[$unitName], $roleIds[$roleCode]);
        }
    }
}
