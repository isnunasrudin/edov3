<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberContact;
use App\Models\MemberEducationRecord;
use App\Models\Membership;
use App\Support\Access;
use App\Support\Contact;
use App\Support\MemberProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MemberProfileController extends Controller
{
    /**
     * Profil anggota (baca server) untuk Detail Anggota.
     */
    public function show(Request $request, string $id): Response
    {
        $member = Member::query()->find($id);

        if ($member === null) {
            return Inertia::render('Dashboard/AnggotaDetail', ['id' => $id, 'profile' => null]);
        }

        return Inertia::render('Dashboard/AnggotaDetail', [
            'id' => $member->getKey(),
            'profile' => MemberProfile::payload($request, $member),
        ]);
    }

    /**
     * Perbarui biodata anggota.
     */
    public function updateBiodata(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(array_keys(Member::GENDERS))],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'joined_year' => ['nullable', 'integer', 'min:1954', 'max:'.now()->year],
            'address_id' => ['nullable', 'string', 'max:26', 'exists:addresses,id'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'hobbies' => ['nullable', 'string', 'max:150'],
            'marital_status' => ['nullable', 'string', 'max:30'],
        ]);

        $hasIdentity = $member->memberships()->exists() || $member->numbers()->exists();

        if ($hasIdentity && $data['gender'] !== $member->gender) {
            throw ValidationException::withMessages([
                'gender' => 'Jenis kelamin tidak dapat diubah setelah memiliki keanggotaan atau nomor anggota.',
            ]);
        }

        $member->update($data);

        return back();
    }

    /**
     * Simpan kontak anggota (email/telepon/WhatsApp).
     */
    public function updateContacts(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:254'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
        ]);

        foreach (['email' => Contact::EMAIL, 'telepon' => Contact::WHATSAPP, 'whatsapp' => Contact::WHATSAPP] as $channel => $provider) {
            $value = trim((string) ($data[$channel] ?? ''));

            if ($value === '') {
                MemberContact::query()->where('member_id', $member->getKey())->where('channel', $channel)->delete();

                continue;
            }

            $normalized = Contact::normalize($value);

            if ($normalized === null || $normalized['provider'] !== $provider) {
                throw ValidationException::withMessages([$channel => 'Nilai kontak tidak valid.']);
            }

            $conflict = MemberContact::query()
                ->where('channel', $channel)
                ->where('normalized_value', $normalized['subject'])
                ->where('member_id', '!=', $member->getKey())
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([$channel => 'Kontak ini sudah dipakai anggota lain.']);
            }

            MemberContact::query()->updateOrCreate(
                ['member_id' => $member->getKey(), 'channel' => $channel],
                ['normalized_value' => $normalized['subject'], 'verified_at' => null],
            );
        }

        return back();
    }

    /**
     * Tambah riwayat pendidikan.
     */
    public function storeEducation(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        $member->educationRecords()->create($this->validatedEducation($request));

        return back();
    }

    /**
     * Ubah riwayat pendidikan.
     */
    public function updateEducation(Request $request, Member $member, MemberEducationRecord $education): RedirectResponse
    {
        $this->authorizeEdit($request, $member);
        abort_unless($education->member_id === $member->getKey(), 404);

        $education->update($this->validatedEducation($request));

        return back();
    }

    /**
     * Hapus (soft delete) riwayat pendidikan.
     */
    public function destroyEducation(Request $request, Member $member, MemberEducationRecord $education): RedirectResponse
    {
        $this->authorizeEdit($request, $member);
        abort_unless($education->member_id === $member->getKey(), 404);

        $education->delete();

        return back();
    }

    /**
     * Tambah rekam keanggotaan (khusus pengelola).
     */
    public function storeMembership(Request $request, Member $member): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);

        $member->memberships()->create($this->validatedMembership($request));

        return back();
    }

    /**
     * Ubah rekam keanggotaan.
     */
    public function updateMembership(Request $request, Member $member, Membership $membership): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);
        abort_unless($membership->member_id === $member->getKey(), 404);

        $membership->update($this->validatedMembership($request));

        return back();
    }

    /**
     * Hapus rekam keanggotaan.
     */
    public function destroyMembership(Request $request, Member $member, Membership $membership): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);
        abort_unless($membership->member_id === $member->getKey(), 404);

        $membership->delete();

        return back();
    }

    /**
     * Pemilik akun atau pengelola anggota boleh mengubah profil.
     */
    private function authorizeEdit(Request $request, Member $member): void
    {
        $isSelf = $member->user_id !== null && $member->user_id === $request->user()->getKey();

        abort_unless($isSelf || app(Access::class)->canManageMember($request->user(), $member), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedEducation(Request $request): array
    {
        return $request->validate([
            'level' => ['required', 'string', 'max:30'],
            'institution_name' => ['required', 'string', 'max:150'],
            'field_of_study' => ['nullable', 'string', 'max:100'],
            'start_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'end_year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 10)],
            'status' => ['nullable', 'string', 'max:30'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedMembership(Request $request): array
    {
        return $request->validate([
            'leadership_term_id' => ['required', 'string', 'max:26', 'exists:leadership_terms,id'],
            'position_type_id' => ['required', 'string', 'max:26', 'exists:position_types,id'],
            'status' => ['required', Rule::in(Membership::STATUSES)],
        ]);
    }
}
