<?php

namespace App\Http\Controllers;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\OrganizationalUnit;
use App\Models\PositionType;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PimpinanMembershipController extends Controller
{
    public function store(Request $request, OrganizationalUnit $unit): RedirectResponse
    {
        $this->authorizeManage($request, $unit);

        $data = $request->validate([
            'leadership_term_id' => ['required', 'string', 'max:26', 'exists:leadership_terms,id'],
            'member_id' => ['required', 'string', 'max:26', 'exists:members,id'],
            'position_type_id' => ['required', 'string', 'max:26', 'exists:position_types,id'],
            'status' => ['nullable', Rule::in(Membership::STATUSES)],
        ]);

        $term = LeadershipTerm::query()
            ->with('organizationalUnit:id,organization_code,level')
            ->find($data['leadership_term_id']);

        if ($term === null || $term->organizational_unit_id !== $unit->getKey()) {
            throw ValidationException::withMessages([
                'leadership_term_id' => 'Periode tidak tersedia untuk pimpinan ini.',
            ]);
        }

        $member = Member::query()->active()->find($data['member_id']);

        if ($member === null) {
            throw ValidationException::withMessages([
                'member_id' => 'Anggota tidak ditemukan atau sudah diarsipkan.',
            ]);
        }

        $position = PositionType::query()->where('is_active', true)->find($data['position_type_id']);

        if ($position === null) {
            throw ValidationException::withMessages([
                'position_type_id' => 'Jabatan yang dipilih tidak tersedia.',
            ]);
        }

        $this->assertCompatible($member, $term, $position);

        $status = $data['status'] ?? 'OK';
        $existing = Membership::withTrashed()
            ->where('leadership_term_id', $term->getKey())
            ->where('member_id', $member->getKey())
            ->first();

        if ($existing !== null && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'member_id' => 'Anggota sudah terdaftar pada periode ini.',
            ]);
        }

        if ($existing !== null) {
            $existing->restore();
            $existing->update([
                'position_type_id' => $position->getKey(),
                'status' => $status,
                'historical_name' => null,
            ]);

            return back();
        }

        Membership::query()->create([
            'leadership_term_id' => $term->getKey(),
            'member_id' => $member->getKey(),
            'position_type_id' => $position->getKey(),
            'historical_name' => null,
            'status' => $status,
        ]);

        return back();
    }

    public function destroy(Request $request, OrganizationalUnit $unit, Membership $membership): RedirectResponse
    {
        $this->authorizeManage($request, $unit);

        abort_unless($membership->leadershipTerm?->organizational_unit_id === $unit->getKey(), 404);

        $membership->delete();

        return back();
    }

    private function authorizeManage(Request $request, OrganizationalUnit $unit): void
    {
        abort_unless(app(Access::class)->can($request->user(), $unit, 'unit.manage'), 403);
    }

    private function assertCompatible(Member $member, LeadershipTerm $term, PositionType $position): void
    {
        $banom = Member::banomForGender($member->gender);

        if ($banom === null) {
            throw ValidationException::withMessages([
                'leadership_term_id' => 'Jenis kelamin anggota belum valid untuk keanggotaan.',
            ]);
        }

        if ($term->organizationalUnit?->organization_code !== $banom) {
            throw ValidationException::withMessages([
                'leadership_term_id' => $banom === 'IPNU'
                    ? 'Anggota laki-laki hanya dapat terdaftar pada pimpinan IPNU.'
                    : 'Anggota perempuan hanya dapat terdaftar pada pimpinan IPPNU.',
            ]);
        }

        if ($position->organization_code !== $banom) {
            throw ValidationException::withMessages([
                'position_type_id' => 'Jabatan tidak sesuai dengan organisasi pimpinan yang dipilih.',
            ]);
        }

        if (($position->type === 'Anggota' || $position->restricted_to_village_or_institution_units)
            && ! in_array($term->organizationalUnit?->level, ['pk', 'pr'], true)) {
            throw ValidationException::withMessages([
                'position_type_id' => 'Jabatan Anggota hanya tersedia untuk pimpinan PK atau PR.',
            ]);
        }
    }
}
