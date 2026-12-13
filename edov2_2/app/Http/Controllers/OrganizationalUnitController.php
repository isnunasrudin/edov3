<?php

namespace App\Http\Controllers;

use App\Models\LeadershipTerm;
use App\Models\OrganizationalUnit;
use App\Models\TrainingEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationalUnitController extends Controller
{
    /**
     * Daftar pimpinan dengan periode aktif, ketua, sekretaris, dan jumlah pengurus.
     *
     * Filter dan paginasi dijalankan di server.
     */
    public function index(Request $request): Response
    {
        $query = OrganizationalUnit::query()
            ->active()
            ->with(['address:id,name,parent_id,level', 'parent:id,legacy_name']);

        if (in_array($request->query('org'), ['IPNU', 'IPPNU'], true)) {
            $query->where('organization_code', $request->query('org'));
        }

        $levels = OrganizationalUnit::LEVELS;
        if (in_array($request->query('level'), $levels, true)) {
            $query->where('level', $request->query('level'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('legacy_name', 'ilike', '%'.$search.'%')
                ->orWhereHas('address', fn ($address) => $address->where('name', 'ilike', '%'.$search.'%')));
        }

        if ($request->query('status') === 'aktif') {
            $query->whereHas('leadershipTerms', fn ($term) => $term->where('is_active', true));
        } elseif ($request->query('status') === 'belum') {
            $query->whereDoesntHave('leadershipTerms', fn ($term) => $term->where('is_active', true));
        }

        $units = $query->orderBy('legacy_name')->paginate(8)->withQueryString();

        $termIds = LeadershipTerm::query()
            ->whereIn('organizational_unit_id', $units->pluck('id'))
            ->where('is_active', true)
            ->pluck('id');

        $terms = LeadershipTerm::query()
            ->with(['memberships.positionType:id,name', 'memberships.member:id,name'])
            ->whereIn('id', $termIds)
            ->get()
            ->keyBy('organizational_unit_id');

        return Inertia::render('Dashboard/Pimpinan', [
            'units' => $units->through(fn (OrganizationalUnit $unit): array => [
                'id' => $unit->getKey(),
                'name' => $unit->legacy_name,
                'org' => $unit->organization_code,
                'level' => mb_strtoupper((string) $unit->level),
                'region' => $unit->address?->name,
                'parent' => $unit->parent?->legacy_name,
                'ketua' => $this->leader($terms->get($unit->getKey()), 'Ketua'),
                'sekretaris' => $this->leader($terms->get($unit->getKey()), 'Sekretaris'),
                'members' => $terms->get($unit->getKey())?->memberships->count() ?? 0,
                'status' => $terms->has($unit->getKey()) ? 'Aktif' : 'Belum ada periode',
                'period' => $terms->get($unit->getKey()) === null ? null : [
                    'start' => $terms->get($unit->getKey())?->start_date?->toDateString(),
                    'end' => $terms->get($unit->getKey())?->end_date?->toDateString(),
                ],
            ]),
            'filters' => [
                'q' => $search,
                'org' => $request->query('org', 'semua'),
                'level' => $request->query('level', 'semua'),
                'status' => $request->query('status', 'semua'),
            ],
            'stats' => [
                'total' => OrganizationalUnit::query()->active()->count(),
                'ipnu' => OrganizationalUnit::query()->active()->where('organization_code', 'IPNU')->count(),
                'ippnu' => OrganizationalUnit::query()->active()->where('organization_code', 'IPPNU')->count(),
                'pengurus' => $termIds->isEmpty() ? 0 : LeadershipTerm::query()->whereIn('id', $termIds)->withCount('memberships')->get()->sum('memberships_count'),
            ],
        ]);
    }

    /**
     * Detail pimpinan: periode, keanggotaan, dan event yang diselenggarakan.
     */
    public function show(Request $request, string $id): Response
    {
        $unit = OrganizationalUnit::query()->with(['address', 'parent:id,legacy_name'])->find($id);

        if ($unit === null) {
            return Inertia::render('Dashboard/PimpinanDetail', ['id' => $id, 'unit' => null]);
        }

        $terms = LeadershipTerm::query()
            ->with(['memberships.positionType:id,name', 'memberships.member:id,name'])
            ->where('organizational_unit_id', $unit->getKey())
            ->orderByDesc('start_date')
            ->get();

        $events = TrainingEvent::query()
            ->whereHas('organizationalUnits', fn ($builder) => $builder->where('organizational_units.id', $unit->getKey()))
            ->with('trainingType:id,code,name')
            ->orderByDesc('start_date')
            ->get();

        return Inertia::render('Dashboard/PimpinanDetail', [
            'id' => $unit->getKey(),
            'unit' => [
                'id' => $unit->getKey(),
                'name' => $unit->legacy_name,
                'org' => $unit->organization_code,
                'level' => mb_strtoupper((string) $unit->level),
                'region' => $unit->address?->name,
                'parent' => $unit->parent?->legacy_name,
                'secretariat' => $unit->secretariat_address,
                'terms' => $terms->map(fn (LeadershipTerm $term): array => [
                    'id' => $term->getKey(),
                    'start' => $term->start_date?->toDateString(),
                    'end' => $term->end_date?->toDateString(),
                    'active' => (bool) $term->is_active,
                    'term_number' => $term->term_number,
                    'ketua' => $this->leaderFor($term, 'Ketua'),
                    'sekretaris' => $this->leaderFor($term, 'Sekretaris'),
                    'members' => $term->memberships->count(),
                ])->all(),
                'memberships' => $terms->flatMap(fn (LeadershipTerm $term) => $term->memberships->map(fn ($membership): array => [
                    'id' => $membership->getKey(),
                    'term_id' => $term->getKey(),
                    'period' => $term->start_date?->format('Y').'–'.$term->end_date?->format('Y'),
                    'member' => $membership->member?->name ?? $membership->historical_name,
                    'position' => $membership->positionType?->name,
                    'status' => $membership->status,
                ]))->values()->all(),
                'events' => $events->map(fn (TrainingEvent $event): array => [
                    'id' => $event->getKey(),
                    'code' => $event->trainingType?->code,
                    'name' => $event->trainingType?->name,
                    'start_date' => $event->start_date?->toDateString(),
                    'location' => $event->location,
                ])->all(),
            ],
        ]);
    }

    /**
     * Nama ketua/sekretaris pada satu periode.
     */
    private function leaderFor(LeadershipTerm $term, string $position): ?string
    {
        return $term->memberships
            ->firstWhere(fn ($membership): bool => $membership->positionType?->name === $position)
            ?->member?->name;
    }

    /**
     * Nama ketua/sekretaris pada periode aktif.
     */
    private function leader(?LeadershipTerm $term, string $position): ?string
    {
        return $term?->memberships
            ->firstWhere(fn ($membership): bool => $membership->positionType?->name === $position)
            ?->member?->name;
    }
}
