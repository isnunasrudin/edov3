<?php

namespace App\Http\Controllers;

use App\Models\LeadershipTerm;
use App\Models\OrganizationalUnit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImpersonateController extends Controller
{
    /**
     * Daftar pimpinan yang dapat diwakili (simulasi untuk akun dengan akses).
     */
    public function index(Request $request): Response
    {
        $units = OrganizationalUnit::query()
            ->active()
            ->whereIn('level', ['pc', 'pac', 'pk', 'pr'])
            ->with(['address:id,name', 'parent:id,legacy_name'])
            ->orderBy('legacy_name')
            ->get();

        $terms = LeadershipTerm::query()
            ->whereIn('organizational_unit_id', $units->pluck('id'))
            ->where('is_active', true)
            ->with('memberships.positionType:id,name', 'memberships.member:id,name')
            ->get()
            ->keyBy('organizational_unit_id');

        return Inertia::render('Dashboard/Impersonate', [
            'units' => $units->map(fn (OrganizationalUnit $unit): array => [
                'id' => $unit->getKey(),
                'name' => $unit->legacy_name,
                'org' => $unit->organization_code,
                'level' => mb_strtoupper((string) $unit->level),
                'region' => $unit->address?->name ?? $unit->parent?->legacy_name,
                'ketua' => $terms->get($unit->getKey())?->memberships
                    ->firstWhere(fn ($membership): bool => $membership->positionType?->name === 'Ketua')
                    ?->member?->name,
            ])->all(),
        ]);
    }
}
