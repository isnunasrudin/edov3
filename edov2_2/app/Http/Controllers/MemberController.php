<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Member;
use App\Models\MemberContact;
use App\Models\MemberNumber;
use App\Models\Membership;
use App\Models\MembershipCardRequest;
use App\Models\TrainingEnrollment;
use App\Models\User;
use App\Support\Access;
use App\Support\NationalId;
use App\Support\TextNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
        $access = app(Access::class);
        $user = $request->user();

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
                'can_manage' => $this->canManageMemberRecord($user, $member),
            ]),
            'kecamatan' => $kecamatan,
            'addresses' => $this->addressOptions(),
            'canManage' => $access->isAdmin($user) || $access->hasAnyCapability($user, 'member.manage'),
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
     * Add a member to the active directory.
     */
    public function store(Request $request): RedirectResponse
    {
        $access = app(Access::class);
        $user = $request->user();
        abort_unless($access->isAdmin($user) || $access->hasAnyCapability($user, 'member.manage'), 403);

        $data = $this->validatedBiodata($request);
        $member = Member::query()->create($data);

        return redirect()->route('anggota.detail', $member->getKey());
    }

    /**
     * Archive a member from the active directory.
     */
    public function destroy(Request $request, Member $member): RedirectResponse
    {
        abort_if($member->archived_at !== null, 404);
        abort_unless($this->canManageMemberRecord($request->user(), $member), 403);

        DB::transaction(function () use ($member): void {
            MemberContact::query()
                ->where('member_id', $member->getKey())
                ->delete();

            $member->educationRecords()->delete();

            Membership::query()
                ->where('member_id', $member->getKey())
                ->delete();

            TrainingEnrollment::query()
                ->where('member_id', $member->getKey())
                ->delete();

            MembershipCardRequest::query()
                ->where('member_id', $member->getKey())
                ->delete();

            MemberNumber::query()
                ->where('member_id', $member->getKey())
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $member->delete();
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedBiodata(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(array_keys(Member::GENDERS))],
            'national_id' => ['nullable', 'string', 'regex:/^\d{16}$/'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'joined_year' => ['nullable', 'integer', 'min:1954', 'max:'.now()->year],
            'address_id' => ['nullable', 'string', 'max:26', 'exists:addresses,id'],
            'neighborhood_unit_code' => ['nullable', 'string', 'max:2', 'regex:/^\d{1,2}$/'],
            'community_unit_code' => ['nullable', 'string', 'max:2', 'regex:/^\d{1,2}$/'],
            'hamlet' => ['nullable', 'string', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'hobbies' => ['nullable', 'string', 'max:150'],
            'marital_status' => ['nullable', 'string', 'max:30'],
        ]);

        $data['name'] = TextNormalizer::pascal($data['name']) ?? '';

        foreach (['birth_place', 'hamlet', 'occupation', 'hobbies'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = TextNormalizer::pascal($data[$field]);
            }
        }

        foreach (['neighborhood_unit_code', 'community_unit_code'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = TextNormalizer::rtRw($data[$field]);
            }
        }

        $addressId = $data['address_id'] ?? null;

        if ($addressId !== null) {
            $isVillage = Address::query()
                ->whereKey($addressId)
                ->where('level', 'desa')
                ->exists();

            if (! $isVillage) {
                throw ValidationException::withMessages([
                    'address_id' => 'Domisili harus berupa desa/kelurahan.',
                ]);
            }
        }

        $nationalId = NationalId::normalize($data['national_id'] ?? null);
        unset($data['national_id']);

        if ($nationalId !== null) {
            $hash = NationalId::hash($nationalId);
            $conflict = Member::query()->active()->where('national_id_lookup_hash', $hash)->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'national_id' => 'NIK sudah dipakai anggota lain.',
                ]);
            }

            $data['national_id_ciphertext'] = NationalId::encrypt($nationalId);
            $data['national_id_lookup_hash'] = $hash;
        }

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function addressOptions(): array
    {
        $addresses = Address::query()
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'level']);
        $addressById = $addresses->keyBy('id');
        $labels = [];

        foreach ($addresses as $address) {
            $path = [];
            $node = $address;
            $guard = 0;

            while ($node !== null && $guard < 10) {
                $path[] = $node->name;
                $node = $node->parent_id === null ? null : $addressById->get($node->parent_id);
                $guard++;
            }

            $labels[$address->getKey()] = implode(' · ', array_reverse($path));
        }

        return $addresses
            ->map(fn (Address $address): array => [
                'id' => $address->getKey(),
                'parent_id' => $address->parent_id,
                'name' => $address->name,
                'level' => $address->level,
                'label' => $labels[$address->getKey()] ?? $address->name,
            ])
            ->values()
            ->all();
    }

    private function canManageMemberRecord(User $user, Member $member): bool
    {
        $access = app(Access::class);

        if ($access->isAdmin($user)) {
            return true;
        }

        if ($access->canManageMember($user, $member)) {
            return true;
        }

        return ! $member->memberships()->exists() && $access->hasAnyCapability($user, 'member.manage');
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
