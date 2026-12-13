<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan konteks jabatan yang tersimpan di sesi masih valid.
 *
 * Konteks dihapus bila unit tidak ada atau diarsipkan, akun tidak
 * punya peran pada unit itu, atau jabatan terpilih bukan milik
 * anggota akun tersebut pada periode aktif unit itu. Pilihan di sesi
 * tidak memberi izin dengan sendirinya.
 */
class EnsureOrganizationalContext
{
    public function __construct(private Access $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->validateContext($request, $user);
        }

        return $next($request);
    }

    private function validateContext(Request $request, User $user): void
    {
        $unitId = $request->session()->get('active_organizational_unit_id');

        if (! is_string($unitId) || $unitId === '') {
            return;
        }

        $unit = OrganizationalUnit::query()->active()->find($unitId);

        if ($unit === null || $this->access->capabilities($user, $unit) === []) {
            $request->session()->forget(['active_organizational_unit_id', 'active_membership_id']);

            return;
        }

        $membershipId = $request->session()->get('active_membership_id');

        if (! is_string($membershipId) || $membershipId === '') {
            return;
        }

        /** @var Membership|null $membership */
        $membership = Membership::query()->with('leadershipTerm')->find($membershipId);

        $valid = $membership !== null
            && $membership->status === 'OK'
            && $membership->member_id !== null
            && $membership->member_id === $user->member?->getKey()
            && $membership->leadershipTerm !== null
            && $membership->leadershipTerm->organizational_unit_id === $unit->getKey()
            && $membership->leadershipTerm->is_active
            && $membership->leadershipTerm->covers(now()->toDateString());

        if (! $valid) {
            $request->session()->forget('active_membership_id');
        }
    }
}
