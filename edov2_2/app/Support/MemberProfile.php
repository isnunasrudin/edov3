<?php

namespace App\Support;

use App\Models\CertificateNumber;
use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\MembershipCard;
use App\Models\PositionType;
use App\Models\TrainingEnrollment;
use Illuminate\Http\Request;

/**
 * Menyusun data profil anggota untuk halaman Detail Anggota dan Pribadi.
 */
final class MemberProfile
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(Request $request, Member $member): array
    {
        $number = MemberNumber::query()->active()->where('member_id', $member->getKey())->first();
        $card = $number === null ? null : MembershipCard::query()->issued()
            ->where('member_number_id', $number->getKey())->orderByDesc('version')->first();

        $memberships = $member->memberships()
            ->with(['leadershipTerm.organizationalUnit:id,legacy_name', 'positionType:id,name'])
            ->get();

        $trainings = TrainingEnrollment::query()
            ->with(['trainingEvent.trainingType:id,code,name', 'certificate'])
            ->where('member_id', $member->getKey())
            ->orderByDesc('created_at')
            ->get();

        $certificates = CertificateNumber::query()->active()
            ->whereIn('enrollment_id', $trainings->pluck('id'))->get()->keyBy('enrollment_id');

        $contacts = $member->contacts->keyBy('channel');
        $access = app(Access::class);

        return [
            'id' => $member->getKey(),
            'name' => $member->name,
            'gender' => $member->gender,
            'banom' => $member->gender === 'P' ? 'IPPNU' : 'IPNU',
            'birth_place' => $member->birth_place,
            'birth_date' => $member->birth_date?->toDateString(),
            'joined_year' => $member->joined_year,
            'address_id' => $member->address_id,
            'address' => $member->address?->name,
            'occupation' => $member->occupation,
            'hobbies' => $member->hobbies,
            'marital_status' => $member->marital_status,
            'nia' => $number?->number,
            'card' => $card === null ? null : [
                'version' => $card->version,
                'verification_code' => $card->verification_code,
                'issued_at' => $card->issued_at?->toDateString(),
            ],
            'is_self' => $member->user_id !== null && $member->user_id === $request->user()->getKey(),
            'can_manage' => $access->canManageMember($request->user(), $member),
            'contacts' => [
                'email' => $contacts->get('email')?->normalized_value,
                'telepon' => $contacts->get('telepon')?->normalized_value,
                'whatsapp' => $contacts->get('whatsapp')?->normalized_value,
            ],
            'memberships' => $memberships->map(fn ($membership): array => [
                'id' => $membership->getKey(),
                'leadership_term_id' => $membership->leadership_term_id,
                'position_type_id' => $membership->position_type_id,
                'unit' => $membership->leadershipTerm?->organizationalUnit?->legacy_name,
                'position' => $membership->positionType?->name,
                'start_date' => $membership->leadershipTerm?->start_date?->toDateString(),
                'end_date' => $membership->leadershipTerm?->end_date?->toDateString(),
                'status' => $membership->status,
            ])->all(),
            'education' => $member->educationRecords()
                ->orderByDesc('end_year')
                ->get()
                ->map(fn ($record): array => [
                    'id' => $record->getKey(),
                    'level' => $record->level,
                    'institution_name' => $record->institution_name,
                    'field_of_study' => $record->field_of_study,
                    'start_year' => $record->start_year,
                    'end_year' => $record->end_year,
                    'status' => $record->status,
                ])->all(),
            'options' => [
                'terms' => LeadershipTerm::query()
                    ->with('organizationalUnit:id,legacy_name')
                    ->orderByDesc('start_date')
                    ->get(['id', 'organizational_unit_id', 'start_date', 'end_date', 'is_active'])
                    ->map(fn (LeadershipTerm $term): array => [
                        'id' => $term->getKey(),
                        'label' => ($term->organizationalUnit?->legacy_name ?? 'Pimpinan').' · '.$term->start_date?->format('Y').'–'.$term->end_date?->format('Y'),
                        'is_active' => (bool) $term->is_active,
                    ])->all(),
                'positions' => PositionType::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'name', 'organization_code', 'type'])
                    ->map(fn (PositionType $position): array => [
                        'id' => $position->getKey(),
                        'name' => $position->name,
                        'organization_code' => $position->organization_code,
                    ])->all(),
            ],
            'trainings' => $trainings->map(fn (TrainingEnrollment $enrollment): array => [
                'id' => $enrollment->getKey(),
                'event' => $enrollment->trainingEvent?->trainingType?->code,
                'event_name' => $enrollment->trainingEvent?->trainingType?->name,
                'start_date' => $enrollment->trainingEvent?->start_date?->toDateString(),
                'status' => $enrollment->status,
                'certificate_number' => $certificates->get($enrollment->getKey())?->number,
            ])->all(),
        ];
    }
}
