<?php

namespace App\Policies;

use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\Access;

class OrganizationalUnitPolicy
{
    public function __construct(private Access $access) {}

    /**
     * Application Admin lolos semua pemeriksaan.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $this->access->isAdmin($user) ? true : null;
    }

    /**
     * Lihat data unit.
     */
    public function view(User $user, OrganizationalUnit $unit): bool
    {
        return $this->access->can($user, $unit, 'unit.view');
    }

    /**
     * Kelola data unit, periode, dan keanggotaan.
     */
    public function manage(User $user, OrganizationalUnit $unit): bool
    {
        return $this->access->can($user, $unit, 'unit.manage');
    }
}
