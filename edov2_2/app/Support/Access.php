<?php

namespace App\Support;

use App\Models\Member;
use App\Models\Membership;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menghitung kapabilitas yang dimiliki akun pada satu unit organisasi.
 *
 * Kapabilitas berasal dari peran **fungsional** yang ditugaskan langsung pada
 * `organizational_unit_users` (mis. Admin Persuratan, Admin Database).
 * Jabatan kepemimpinan (`memberships`) tidak memberi akses aplikasi.
 *
 * Peran yang tidak terdaftar di `config/access.php` diabaikan.
 */
final class Access
{
    /**
     * Admin aplikasi ditentukan oleh konfigurasi deployment, bukan oleh penugasan unit.
     */
    public function isAdmin(User $user): bool
    {
        $admins = (array) config('access.admin_ulids', []);

        return $admins !== [] && in_array($user->ulid, $admins, true);
    }

    /**
     * Kode peran fungsional yang ditugaskan langsung pada unit.
     *
     * @return list<string>
     */
    public function roleCodes(User $user, OrganizationalUnit $unit): array
    {
        return OrganizationalUnitUser::query()
            ->where('user_id', $user->getKey())
            ->where('organizational_unit_id', $unit->getKey())
            ->with('role')
            ->get()
            ->pluck('role.code')
            ->filter(fn (mixed $code): bool => is_string($code) && $code !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kapabilitas yang dimiliki akun pada satu unit, termasuk peran pada
     * unit induk yang berlaku turun ke unit turunannya.
     *
     * @return list<string>
     */
    public function capabilities(User $user, OrganizationalUnit $unit): array
    {
        if ($this->isAdmin($user)) {
            return array_values((array) config('access.capabilities', []));
        }

        $matrix = (array) config('access.roles', []);
        $capabilities = [];
        $units = OrganizationalUnit::query()->get(['id', 'parent_id'])->keyBy('id');
        $current = $unit;
        $visited = [];

        while ($current !== null && ! isset($visited[$current->getKey()])) {
            $visited[$current->getKey()] = true;

            foreach ($this->roleCodes($user, $current) as $code) {
                foreach ((array) ($matrix[$code] ?? []) as $capability) {
                    $capabilities[] = $capability;
                }
            }

            $current = $current->parent_id === null ? null : $units->get($current->parent_id);
        }

        return array_values(array_unique($capabilities));
    }

    /**
     * Apakah akun memegang kapabilitas tertentu pada unit.
     */
    public function can(User $user, OrganizationalUnit $unit, string $capability): bool
    {
        return in_array($capability, $this->capabilities($user, $unit), true);
    }

    /**
     * Apakah akun memegang kapabilitas tertentu pada salah satu unitnya.
     */
    public function hasAnyCapability(User $user, string $capability): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->units($user)->contains(
            fn (array $row): bool => in_array($capability, $row['capabilities'], true),
        );
    }

    /**
     * Apakah akun boleh mengelola data anggota: Admin Aplikasi atau
     * `member.manage` pada unit keanggotaan anggota atau unit induknya.
     */
    public function canManageMember(User $user, Member $member): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        $units = Membership::query()
            ->where('member_id', $member->getKey())
            ->with('leadershipTerm:id,organizational_unit_id')
            ->get()
            ->pluck('leadershipTerm.organizational_unit_id')
            ->filter()
            ->unique();

        if ($units->isEmpty()) {
            return false;
        }

        return OrganizationalUnit::query()
            ->whereIn('id', $units)
            ->get()
            ->contains(fn (OrganizationalUnit $unit): bool => $this->can($user, $unit, 'member.manage'));
    }

    /**
     * Apakah akun boleh melihat event: Admin Aplikasi atau unit penyelenggara
     * yang memberinya `event.view`.
     */
    public function canViewEvent(User $user, TrainingEvent $event): bool
    {
        return $this->canOnEvent($user, $event, 'event.view');
    }

    /**
     * Apakah akun boleh mengelola event: Admin Aplikasi atau unit penyelenggara
     * yang memberinya `event.manage`.
     */
    public function canManageEvent(User $user, TrainingEvent $event): bool
    {
        return $this->canOnEvent($user, $event, 'event.manage');
    }

    /**
     * Kapabilitas akun pada unit-unit penyelenggara event.
     */
    private function canOnEvent(User $user, TrainingEvent $event, string $capability): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $event->organizationalUnits()->get()->contains(
            fn (OrganizationalUnit $unit): bool => $this->can($user, $unit, $capability),
        );
    }

    /**
     * Unit tempat akun ditugaskan, beserta ringkasan peran dan kapabilitas.
     *
     * @return Collection<int, array{unit: OrganizationalUnit, roles: list<string>, capabilities: list<string>}>
     */
    public function units(User $user): Collection
    {
        $levelOrder = array_flip(OrganizationalUnit::LEVELS);

        if ($this->isAdmin($user)) {
            return OrganizationalUnit::query()
                ->active()
                ->orderBy('legacy_name')
                ->get()
                ->sortBy(fn (OrganizationalUnit $unit): array => [
                    $levelOrder[$unit->level] ?? PHP_INT_MAX,
                    (string) $unit->legacy_name,
                ])
                ->values()
                ->map(fn (OrganizationalUnit $unit): array => [
                    'unit' => $unit,
                    'roles' => ['admin_aplikasi'],
                    'capabilities' => array_values((array) config('access.capabilities', [])),
                ]);
        }

        $unitIds = OrganizationalUnitUser::query()
            ->where('user_id', $user->getKey())
            ->pluck('organizational_unit_id')
            ->unique()
            ->filter()
            ->values();

        $levelOrder = array_flip(OrganizationalUnit::LEVELS);

        $units = OrganizationalUnit::query()
            ->whereIn('id', $unitIds)
            ->orderBy('legacy_name')
            ->get()
            ->sortBy(fn (OrganizationalUnit $unit): array => [
                $levelOrder[$unit->level] ?? PHP_INT_MAX,
                (string) $unit->legacy_name,
            ])
            ->values();

        return $units
            ->map(function (OrganizationalUnit $unit) use ($user): array {
                $roles = $this->roleCodes($user, $unit);

                return [
                    'unit' => $unit,
                    'roles' => $roles,
                    'capabilities' => $this->capabilities($user, $unit),
                ];
            })
            ->filter(fn (array $row): bool => $row['roles'] !== [])
            ->values();
    }
}
