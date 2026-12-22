<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\Membership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    /**
     * Daftar anggota beserta NIA, banom, kecamatan, dan status keanggotaan.
     */
    public function index(Request $request): Response
    {
        $query = Member::query()->active()->with(['address', 'memberships.leadershipTerm']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('name', 'ilike', '%'.$search.'%')
                ->orWhereHas('address', fn ($address) => $address->where('name', 'ilike', '%'.$search.'%')));
        }

        $org = $request->query('org');
        $genderFilter = Member::genderForBanom(is_string($org) ? $org : null);
        if ($genderFilter !== null) {
            $query->where('gender', $genderFilter);
        }

        $kecamatanId = $request->query('kecamatan');
        if (is_string($kecamatanId) && $kecamatanId !== '') {
            $addressIds = Address::query()->pluck('id', 'parent_id');
            $candidates = [$kecamatanId];
            $order = [$kecamatanId];
            while ($order !== []) {
                $current = array_shift($order);
                foreach ($addressIds as $id => $parentId) {
                    if ($parentId === $current && ! in_array($id, $candidates, true)) {
                        $candidates[] = $id;
                        $order[] = $id;
                    }
                }
            }
            $query->whereIn('address_id', $candidates);
        }

        $status = $request->query('status');
        if ($status === 'aktif') {
            $query->whereHas('memberships.leadershipTerm', fn ($term) => $term->where('is_active', true));
        } elseif ($status === 'belum') {
            $query->whereDoesntHave('memberships.leadershipTerm', fn ($term) => $term->where('is_active', true));
        }

        $members = $query->orderBy('name')->paginate(8)->withQueryString();
        $memberIds = $members->getCollection()->pluck('id');

        $numbers = MemberNumber::query()->active()
            ->whereIn('member_id', $memberIds)
            ->get()->keyBy('member_id');

        $activeMemberIds = Membership::query()
            ->whereIn('member_id', $memberIds)
            ->whereHas('leadershipTerm', fn (Builder $term) => $term->where('is_active', true))
            ->pluck('member_id')
            ->unique()
            ->flip();

        $kecamatan = Address::query()
            ->where('level', 'kecamatan')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Address $address): array => ['id' => $address->getKey(), 'name' => $address->name])
            ->all();

        return Inertia::render('Dashboard/Anggota', [
            'members' => $members->through(fn (Member $member): array => [
                'id' => $member->getKey(),
                'name' => $member->name,
                'gender' => $member->gender,
                'banom' => Member::banomForGender($member->gender) ?? 'IPNU',
                'nia' => $numbers->get($member->getKey())?->number,
                'joined_year' => $member->joined_year,
                'kecamatan' => $this->kecamatan($member->address),
                'active' => $activeMemberIds->has($member->getKey()),
            ]),
            'kecamatan' => $kecamatan,
            'filters' => [
                'q' => $search,
                'org' => $org ?? 'semua',
                'kecamatan' => $kecamatanId ?? 'semua',
                'status' => $status ?? 'semua',
            ],
            'stats' => [
                'total' => Member::query()->active()->count(),
                'ipnu' => Member::query()->active()->where('gender', Member::genderForBanom('IPNU'))->count(),
                'ippnu' => Member::query()->active()->where('gender', Member::genderForBanom('IPPNU'))->count(),
                'inactive' => Member::query()->active()
                    ->whereDoesntHave('memberships.leadershipTerm', fn (Builder $term) => $term->where('is_active', true))
                    ->count(),
            ],
        ]);
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private function kecamatan(?Address $address): ?array
    {
        while ($address !== null && $address->level !== 'kecamatan') {
            $address = $address->parent;
        }

        return $address === null ? null : ['id' => $address->getKey(), 'name' => $address->name];
    }
}
