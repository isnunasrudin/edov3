<?php

namespace App\Http\Middleware;

use App\Models\Letter;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipCardRequest;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\TrainingEvent;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private Access $access) {}

    /**
     * Templat root yang dimuat pada kunjungan halaman pertama.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Menentukan versi aset saat ini.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Definisikan prop yang dibagikan secara bawaan.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn (): ?array => $request->user() instanceof User ? [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'ulid' => $request->user()->ulid,
                ] : null,
            ],
            'context' => fn (): ?array => $this->context($request),
            'hasMemberProfile' => fn (): bool => $request->user() instanceof User && $request->user()->member()->exists(),
            'navCounts' => fn (): array => $this->navCounts($request),
            'notifications' => fn (): array => $this->notifications($request),
        ];
    }

    /**
     * Angka ringkas untuk badge navigasi.
     *
     * @return array{members: int, units: int, drafts: int}
     */
    private function navCounts(Request $request): array
    {
        if (! $request->user() instanceof User) {
            return ['members' => 0, 'units' => 0, 'drafts' => 0];
        }

        $unitId = $request->session()->get('active_organizational_unit_id');

        return [
            'members' => Member::query()->active()->count(),
            'units' => OrganizationalUnit::query()->active()->count(),
            'drafts' => Letter::query()
                ->drafts()
                ->when(is_string($unitId), fn ($query) => $query->where('draft_organizational_unit_id', $unitId))
                ->count(),
        ];
    }

    /**
     * Notifikasi nyata dari data dashboard.
     *
     * @return list<array{icon: string, tone: string, title: string, meta: string, href: string}>
     */
    private function notifications(Request $request): array
    {
        if (! $request->user() instanceof User) {
            return [];
        }

        $items = [];
        $drafts = $this->navCounts($request)['drafts'];

        if ($drafts > 0) {
            $items[] = [
                'icon' => 'ph-envelope-simple',
                'tone' => 'brand',
                'title' => $drafts.' draf surat menunggu',
                'meta' => 'Lanjutkan atau terbitkan dari menu persuratan.',
                'href' => '/dashboard/persuratan',
            ];
        }

        $events = TrainingEvent::query()
            ->with('trainingType:id,code,name')
            ->whereDate('start_date', '>=', now()->toDateString())
            ->whereDate('start_date', '<=', now()->addDays(14)->toDateString())
            ->orderBy('start_date')
            ->limit(2)
            ->get();

        foreach ($events as $event) {
            $items[] = [
                'icon' => 'ph-calendar-blank',
                'tone' => 'accent',
                'title' => $event->trainingType?->name ?? 'Kegiatan kaderisasi',
                'meta' => 'Mulai '.$event->start_date?->format('d M Y').' · '.$event->location,
                'href' => '/dashboard/kaderisasi',
            ];
        }

        $user = $request->user();

        if ($user instanceof User && $this->access->hasAnyCapability($user, 'member.manage')) {
            $pending = MembershipCardRequest::query()
                ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
                ->count();

            if ($pending > 0) {
                $items[] = [
                    'icon' => 'ph-identification-card',
                    'tone' => 'info',
                    'title' => $pending.' pengajuan KTA menunggu',
                    'meta' => 'Proses pengajuan dari layanan KTA.',
                    'href' => '/dashboard/kta',
                ];
            }
        }

        return $items;
    }

    /**
     * Ringkasan konteks jabatan untuk klien.
     *
     * @return array{
     *     admin: bool,
     *     active_organizational_unit_id: ?string,
     *     active_membership_id: ?string,
     *     units: list<array<string, mixed>>
     * }|null
     */
    private function context(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $roleLabels = Role::query()->pluck('name', 'code');
        $member = $user->member;
        $memberships = $member === null ? collect() : Membership::query()
            ->where('member_id', $member->getKey())
            ->where('status', 'OK')
            ->with([
                'leadershipTerm:id,organizational_unit_id,start_date,end_date,is_active',
                'positionType:id,name',
            ])
            ->get()
            ->filter(fn (Membership $membership): bool => $membership->leadershipTerm?->is_active === true)
            ->groupBy(fn (Membership $membership): string => (string) $membership->leadershipTerm?->organizational_unit_id);

        $units = $this->access
            ->units($user)
            ->map(function (array $row) use ($roleLabels, $memberships): array {
                $unitMemberships = $memberships->get($row['unit']->getKey(), collect());

                return [
                    'id' => $row['unit']->getKey(),
                    'name' => $row['unit']->legacy_name,
                    'level' => $row['unit']->level,
                    'organization_code' => $row['unit']->organization_code,
                    'roles' => $row['roles'],
                    'role_labels' => array_map(
                        fn (string $code): string => (string) ($roleLabels[$code] ?? Str::headline($code)),
                        $row['roles'],
                    ),
                    'memberships' => $unitMemberships->map(fn (Membership $membership): array => [
                        'id' => $membership->getKey(),
                        'position' => $membership->positionType?->name,
                        'start_year' => $membership->leadershipTerm?->start_date?->format('Y'),
                        'end_year' => $membership->leadershipTerm?->end_date?->format('Y'),
                    ])->values()->all(),
                    'capabilities' => $row['capabilities'],
                ];
            })
            ->values()
            ->all();

        return [
            'admin' => $this->access->isAdmin($user),
            'active_organizational_unit_id' => $request->session()->get('active_organizational_unit_id'),
            'active_membership_id' => $request->session()->get('active_membership_id'),
            'units' => $units,
        ];
    }
}
