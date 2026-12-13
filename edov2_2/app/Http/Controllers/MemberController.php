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
        $members = Member::query()
            ->active()
            ->with(['address', 'memberships.leadershipTerm'])
            ->orderBy('name')
            ->get();

        $numbers = MemberNumber::query()->active()
            ->whereIn('member_id', $members->pluck('id'))
            ->get()->keyBy('member_id');

        $activeMemberIds = Membership::query()
            ->whereIn('member_id', $members->pluck('id'))
            ->whereHas('leadershipTerm', fn (Builder $query) => $query->where('is_active', true))
            ->pluck('member_id')
            ->unique()
            ->flip();

        $rows = $members->map(fn (Member $member): array => [
            'id' => $member->getKey(),
            'name' => $member->name,
            'gender' => $member->gender,
            'banom' => $member->gender === 'P' ? 'IPPNU' : 'IPNU',
            'nia' => $numbers->get($member->getKey())?->number,
            'joined_year' => $member->joined_year,
            'kecamatan' => $this->kecamatan($member->address),
            'active' => $activeMemberIds->has($member->getKey()),
        ]);

        $kecamatan = Address::query()
            ->where('level', 'kecamatan')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Address $address): array => ['id' => $address->getKey(), 'name' => $address->name])
            ->all();

        return Inertia::render('Dashboard/Anggota', [
            'members' => $rows->all(),
            'kecamatan' => $kecamatan,
            'stats' => [
                'total' => $rows->count(),
                'ipnu' => $rows->where('banom', 'IPNU')->count(),
                'ippnu' => $rows->where('banom', 'IPPNU')->count(),
                'inactive' => $rows->where('active', false)->count(),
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
