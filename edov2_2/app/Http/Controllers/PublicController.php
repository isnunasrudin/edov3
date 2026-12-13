<?php

namespace App\Http\Controllers;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\OrganizationalUnit;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicController extends Controller
{
    /**
     * Beranda publik: statistik ringkas dan agenda kegiatan.
     */
    public function home(Request $request): Response
    {
        $members = Member::query()->active()->count();
        $units = OrganizationalUnit::query()->active()->count();
        $pac = OrganizationalUnit::query()->active()->where('level', 'pac')->count();

        $events = TrainingEvent::query()
            ->with('trainingType:id,code,name')
            ->withCount(['enrollments as accepted_count' => fn ($query) => $query->where('status', TrainingEnrollment::STATUS_OK)])
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit(3)
            ->get();

        return Inertia::render('Public/Home', [
            'stats' => [
                ['label' => 'Anggota', 'value' => number_format($members, 0, ',', '.'), 'icon' => 'ph-users-three'],
                ['label' => 'Pimpinan', 'value' => number_format($units, 0, ',', '.'), 'icon' => 'ph-identification-card'],
                ['label' => 'PAC', 'value' => number_format($pac, 0, ',', '.'), 'icon' => 'ph-buildings'],
            ],
            'programs' => $events->map(fn (TrainingEvent $event): array => [
                'id' => $event->getKey(),
                'nama' => $event->trainingType?->code,
                'judul' => $event->trainingType?->name,
                'tanggal' => $event->start_date?->toDateString(),
                'kuota' => ($event->internal_capacity ?? 0) + ($event->external_capacity ?? 0),
                'peserta' => $event->accepted_count,
                'status' => 'Pendaftaran',
            ])->all(),
        ]);
    }

    /**
     * Statistik pimpinan publik dari data unit dan periode.
     */
    public function statistics(Request $request): Response
    {
        $units = OrganizationalUnit::query()
            ->active()
            ->with(['parent:id,legacy_name', 'leadershipTerms.memberships.positionType:id,name', 'leadershipTerms.memberships.member:id,name'])
            ->get();

        $levels = [
            'pac' => ['code' => 'PAC', 'label' => 'Pimpinan Anak Cabang'],
            'pk' => ['code' => 'PK', 'label' => 'Pimpinan Komisariat'],
            'pr' => ['code' => 'PR', 'label' => 'Pimpinan Ranting'],
        ];

        $summary = [];
        foreach ($levels as $level => $meta) {
            $subset = $units->where('level', $level);
            $summary[] = [
                'code' => $meta['code'],
                'label' => $meta['label'],
                'ipnu' => $subset->where('organization_code', 'IPNU')->count(),
                'ippnu' => $subset->where('organization_code', 'IPPNU')->count(),
            ];
        }

        $pacUnits = $units->where('level', 'pac');
        $complete = $pacUnits->filter(fn (OrganizationalUnit $unit): bool => $unit->leadershipTerms->contains(fn (LeadershipTerm $term): bool => $term->is_active))->count();
        $total = $units->count();

        $pacRows = $pacUnits->map(function (OrganizationalUnit $unit) use ($units): array {
            $term = $unit->leadershipTerms->firstWhere('is_active', true);
            $ketua = $term?->memberships->firstWhere(fn ($membership): bool => $membership->positionType?->name === 'Ketua')?->member?->name;
            $members = $term?->memberships->count() ?? 0;
            $children = $units->where('parent_id', $unit->getKey())->map(fn (OrganizationalUnit $child): array => [
                'id' => $child->getKey(),
                'level' => mb_strtoupper((string) $child->level),
                'nama' => $child->legacy_name,
                'periode' => $child->leadershipTerms->firstWhere('is_active', true) === null ? '—' : 'Aktif',
                'ketua' => $child->leadershipTerms->firstWhere('is_active', true)?->memberships->firstWhere(fn ($membership): bool => $membership->positionType?->name === 'Ketua')?->member?->name,
            ])->values()->all();

            return [
                'id' => $unit->getKey(),
                'org' => $unit->organization_code,
                'wilayah' => $unit->parent?->legacy_name ?? $unit->legacy_name,
                'nama' => $unit->legacy_name,
                'ketua' => $ketua,
                'periode' => $term === null ? '—' : 'Aktif',
                'status' => $term !== null && $ketua !== null ? 'Lengkap' : 'Perlu dilengkapi',
                'percent' => $term !== null && $ketua !== null ? 100 : 0,
                'complete' => $members,
                'total' => $members,
                'shortages' => $ketua === null ? ['Ketua'] : [],
                'children' => $children,
            ];
        })->values()->all();

        return Inertia::render('Public/StatistikPimpinan', [
            'levelSummary' => $summary,
            'completeness' => [
                'total' => $total,
                'complete' => $complete,
                'need' => $total - $complete,
                'percent' => $total === 0 ? 0 : (int) round($complete / $total * 100),
            ],
            'pacStats' => $pacRows,
            'statuses' => [
                ['key' => 'Lengkap', 'label' => 'Lengkap', 'dot' => 'bg-success'],
                ['key' => 'Perlu dilengkapi', 'label' => 'Perlu dilengkapi', 'dot' => 'bg-accent'],
            ],
        ]);
    }
}
