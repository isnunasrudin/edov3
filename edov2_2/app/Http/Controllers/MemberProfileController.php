<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\MemberContact;
use App\Models\MemberEducationRecord;
use App\Models\Membership;
use App\Models\PositionType;
use App\Models\StoredFile;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Support\Access;
use App\Support\Contact;
use App\Support\MemberProfile;
use App\Support\MemberTraining;
use App\Support\NationalId;
use App\Support\TextNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberProfileController extends Controller
{
    /**
     * Profil anggota (baca server) untuk Detail Anggota.
     */
    public function show(Request $request, string $id): Response
    {
        $member = Member::query()->active()->find($id);

        abort_if($member === null, 404);

        return Inertia::render('Dashboard/AnggotaDetail', [
            'id' => $member->getKey(),
            'profile' => MemberProfile::payload($request, $member),
        ]);
    }

    /**
     * Perbarui biodata milik akun yang sedang login.
     */
    public function updateOwnBiodata(Request $request): RedirectResponse
    {
        return $this->updateBiodata($request, $this->ownMember($request));
    }

    /**
     * Simpan kontak milik akun yang sedang login.
     */
    public function updateOwnContacts(Request $request): RedirectResponse
    {
        return $this->updateContacts($request, $this->ownMember($request));
    }

    /**
     * Tambah pendidikan milik akun yang sedang login.
     */
    public function storeOwnEducation(Request $request): RedirectResponse
    {
        return $this->storeEducation($request, $this->ownMember($request));
    }

    /**
     * Ubah pendidikan milik akun yang sedang login.
     */
    public function updateOwnEducation(Request $request, MemberEducationRecord $education): RedirectResponse
    {
        return $this->updateEducation($request, $this->ownMember($request), $education);
    }

    /**
     * Hapus pendidikan milik akun yang sedang login.
     */
    public function destroyOwnEducation(Request $request, MemberEducationRecord $education): RedirectResponse
    {
        return $this->destroyEducation($request, $this->ownMember($request), $education);
    }

    /**
     * Create a new membership for the signed-in account.
     */
    public function storeOwnMembershipRequest(Request $request): RedirectResponse
    {
        $member = $this->ownMember($request);
        $data = $this->validatedOwnMembershipRequest($request, $member);

        Membership::query()->create([
            'leadership_term_id' => $data['leadership_term_id'],
            'member_id' => $member->getKey(),
            'position_type_id' => $data['position_type_id'],
            'status' => 'SUBMITTED',
        ]);

        return back();
    }

    /**
     * Update a pending membership owned by the signed-in account.
     */
    public function updateOwnMembershipRequest(Request $request, Membership $membership): RedirectResponse
    {
        $member = $this->ownMember($request);
        abort_unless($membership->member_id === $member->getKey(), 404);

        if ($membership->status !== 'SUBMITTED') {
            throw ValidationException::withMessages([
                'membership' => 'Hanya keanggotaan yang masih menunggu yang dapat diubah.',
            ]);
        }

        $data = $this->validatedOwnMembershipRequest($request, $member, $membership);

        $membership->update([
            'leadership_term_id' => $data['leadership_term_id'],
            'position_type_id' => $data['position_type_id'],
        ]);

        return back();
    }

    /**
     * Delete a pending membership owned by the signed-in account.
     */
    public function destroyOwnMembershipRequest(Request $request, Membership $membership): RedirectResponse
    {
        $memberId = $this->ownMember($request)->getKey();
        abort_unless($membership->member_id === $memberId, 404);

        $deleted = Membership::query()->whereKey($membership->getKey())
            ->where('member_id', $memberId)->where('status', 'SUBMITTED')->delete();

        if ($deleted === 0) {
            throw ValidationException::withMessages(['membership' => 'Hanya keanggotaan yang masih menunggu yang dapat dihapus.']);
        }

        return back();
    }

    /**
     * Profil anggota milik akun yang sedang login.
     */
    private function ownMember(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if($member === null, 404, 'This account has no member profile.');

        return $member;
    }

    /**
     * Unggah atau ganti foto profil milik akun yang login.
     */
    public function updateOwnPhoto(Request $request): RedirectResponse
    {
        $member = $this->ownMember($request);

        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $upload = $request->file('photo');
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('members/'.$member->getKey(), $upload);

        $stored = StoredFile::query()->create([
            'uploader_user_id' => $request->user()->getKey(),
            'disk' => $disk,
            'storage_key' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType() ?? 'image/webp',
            'size_bytes' => $upload->getSize() ?? 0,
            'checksum' => hash_file('sha256', $upload->getRealPath()),
            'visibility' => 'private',
        ]);

        $old = $member->photo;
        $member->update(['photo_file_id' => $stored->getKey()]);

        if ($old !== null && ! Member::query()->where('photo_file_id', $old->getKey())->exists()) {
            Storage::disk($old->disk)->delete($old->storage_key);
            $old->delete();
        }

        return back();
    }

    /**
     * Tampilkan foto anggota kepada pemilik akun atau pengelola.
     */
    public function photo(Request $request, Member $member): StreamedResponse
    {
        $user = $request->user();
        $isSelf = $member->user_id !== null && $member->user_id === $user->getKey();

        abort_unless($isSelf || app(Access::class)->canManageMember($user, $member), 403);

        $file = $member->photo;

        abort_if($file === null, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->response($file->storage_key, $file->original_name, [
            'Content-Type' => $file->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Search training events for a member's detail modal.
     */
    public function searchTrainingEvents(Request $request, Member $member): JsonResponse
    {
        $this->authorizeEdit($request, $member);

        $items = app(MemberTraining::class)->search(
            $member,
            (string) $request->query('q', ''),
        );

        return response()->json(['items' => $items]);
    }

    /**
     * Create a training event and enroll the member.
     */
    public function storeTrainingEvent(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        app(MemberTraining::class)->createEvent($request, $member);

        return back();
    }

    /**
     * Enroll the member in an existing training event.
     */
    public function storeTrainingEnrollment(Request $request, Member $member, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        app(MemberTraining::class)->attach($request, $member, $event);

        return back();
    }

    /**
     * Delete a pending training enrollment for the member.
     */
    public function destroyTrainingEnrollment(Request $request, Member $member, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEdit($request, $member);
        abort_unless($enrollment->member_id === $member->getKey(), 404);

        $deleted = TrainingEnrollment::query()
            ->whereKey($enrollment->getKey())
            ->where('member_id', $member->getKey())
            ->where('status', TrainingEnrollment::STATUS_SUBMITTED)
            ->whereNull('certificate_file_id')
            ->whereDoesntHave('certificateNumbers')
            ->whereDoesntHave('scores')
            ->delete();

        if ($deleted === 0) {
            throw ValidationException::withMessages([
                'event' => 'Hanya kegiatan yang masih menunggu dan belum memiliki nilai atau sertifikat yang dapat dihapus.',
            ]);
        }

        return back();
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
        if (array_key_exists('neighborhood_unit_code', $data)) {
            $data['neighborhood_unit_code'] = TextNormalizer::rtRw($data['neighborhood_unit_code']);
        }
        if (array_key_exists('community_unit_code', $data)) {
            $data['community_unit_code'] = TextNormalizer::rtRw($data['community_unit_code']);
        }

        $addressId = $data['address_id'] ?? null;

        if ($addressId !== null && $addressId !== $member->address_id) {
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
            $conflict = Member::query()
                ->active()
                ->where('national_id_lookup_hash', $hash)
                ->whereKeyNot($member->getKey())
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'national_id' => 'NIK sudah dipakai anggota lain.',
                ]);
            }

            $data['national_id_ciphertext'] = NationalId::encrypt($nationalId);
            $data['national_id_lookup_hash'] = $hash;
        }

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
     * Simpan kontak anggota (email dan WhatsApp).
     */
    public function updateContacts(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeEdit($request, $member);

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:254'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'verified' => ['sometimes', 'boolean'],
        ]);
        $isSelf = $member->user_id !== null && $member->user_id === $request->user()->getKey();
        $verified = $isSelf || $request->boolean('verified');

        foreach (['email' => Contact::EMAIL, 'whatsapp' => Contact::WHATSAPP] as $channel => $provider) {
            if (! $request->exists($channel)) {
                continue;
            }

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

            MemberContact::withTrashed()->updateOrCreate(
                ['member_id' => $member->getKey(), 'channel' => $channel],
                [
                    'normalized_value' => $normalized['subject'],
                    'verified_at' => $verified ? now() : null,
                    'deleted_at' => null,
                ],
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

        $member->memberships()->create($this->validatedMembership($request, $member));

        return back();
    }

    /**
     * Ubah rekam keanggotaan.
     */
    public function updateMembership(Request $request, Member $member, Membership $membership): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);
        abort_unless($membership->member_id === $member->getKey(), 404);

        $membership->update($this->validatedMembership($request, $member));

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
     * Validate an own membership request payload.
     *
     * @return array{leadership_term_id: string, position_type_id: string}
     */
    private function validatedOwnMembershipRequest(Request $request, Member $member, ?Membership $membership = null): array
    {
        $data = $request->validate([
            'leadership_term_id' => ['required', 'string', 'max:26', 'exists:leadership_terms,id'],
            'position_type_id' => ['required', 'string', 'max:26', 'exists:position_types,id'],
        ]);

        $term = LeadershipTerm::query()
            ->with('organizationalUnit:id,organization_code,level')
            ->find($data['leadership_term_id']);

        $position = PositionType::query()
            ->where('is_active', true)
            ->find($data['position_type_id']);

        if ($term === null || ! $term->is_active || $position === null) {
            throw ValidationException::withMessages([
                'leadership_term_id' => 'Periode atau jabatan yang dipilih tidak tersedia.',
            ]);
        }

        $this->assertMembershipBanom($member, $term, $position);

        $exists = Membership::query()
            ->where('leadership_term_id', $term->getKey())
            ->where('member_id', $member->getKey())
            ->when($membership !== null, fn ($query) => $query->where('id', '<>', $membership->getKey()))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'leadership_term_id' => 'Anda sudah memiliki rekam keanggotaan pada periode ini.',
            ]);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedEducation(Request $request): array
    {
        $data = $request->validate([
            'level' => ['required', 'string', 'max:30'],
            'institution_name' => ['required', 'string', 'max:150'],
            'field_of_study' => ['nullable', 'string', 'max:100'],
            'start_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'end_year' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 10)],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $data['institution_name'] = TextNormalizer::pascal($data['institution_name']) ?? '';
        if (array_key_exists('field_of_study', $data)) {
            $data['field_of_study'] = TextNormalizer::pascal($data['field_of_study']);
        }
        if (array_key_exists('status', $data)) {
            $data['status'] = TextNormalizer::pascal($data['status']);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedMembership(Request $request, Member $member): array
    {
        $data = $request->validate([
            'leadership_term_id' => ['required', 'string', 'max:26', 'exists:leadership_terms,id'],
            'position_type_id' => ['required', 'string', 'max:26', 'exists:position_types,id'],
            'status' => ['required', Rule::in(Membership::STATUSES)],
        ]);

        $term = LeadershipTerm::query()
            ->with('organizationalUnit:id,organization_code,level')
            ->find($data['leadership_term_id']);
        $position = PositionType::query()->find($data['position_type_id']);

        if ($term === null || $position === null) {
            throw ValidationException::withMessages([
                'leadership_term_id' => 'Periode atau jabatan yang dipilih tidak tersedia.',
            ]);
        }

        $this->assertMembershipBanom($member, $term, $position);

        return $data;
    }

    private function assertMembershipBanom(Member $member, LeadershipTerm $term, PositionType $position): void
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
