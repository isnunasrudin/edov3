<?php

namespace App\Support;

use App\Models\Address;
use App\Models\CertificateNumber;
use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\MemberContact;
use App\Models\MemberNumber;
use App\Models\MembershipCard;
use App\Models\MembershipCardRequest;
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
            ->withExists(['certificateNumbers', 'scores'])
            ->where('member_id', $member->getKey())
            ->orderByDesc('created_at')
            ->get();

        $certificates = CertificateNumber::query()->active()
            ->whereIn('enrollment_id', $trainings->pluck('id'))->get()->keyBy('enrollment_id');

        $cardRequest = MembershipCardRequest::query()
            ->where('member_id', $member->getKey())
            ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
            ->latest('submitted_at')
            ->first();
        $isSelf = $request->user() !== null
            && $member->user_id !== null
            && $member->user_id === $request->user()->getKey();

        $contacts = MemberContact::query()
            ->where('member_id', $member->getKey())
            ->get()
            ->keyBy('channel');
        $access = app(Access::class);

        $completionFields = [
            'name' => filled($member->name),
            'gender' => filled($member->gender),
            'birth_place' => filled($member->birth_place),
            'birth_date' => $member->birth_date !== null,
            'joined_year' => $member->joined_year !== null,
            'address' => $member->address_id !== null,
            'occupation' => filled($member->occupation),
            'hobbies' => filled($member->hobbies),
            'marital_status' => filled($member->marital_status),
            'national_id' => $member->national_id_ciphertext !== null,
            'email' => filled($contacts->get('email')?->normalized_value),
            'whatsapp' => filled($contacts->get('whatsapp')?->normalized_value),
            'education' => $member->educationRecords()->exists(),
        ];
        $completionTotal = count($completionFields);
        $completionFilled = count(array_filter($completionFields));

        $addresses = Address::query()
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'level']);
        $addressById = $addresses->keyBy('id');
        $addressLabels = [];

        foreach ($addresses as $address) {
            $path = [];
            $node = $address;
            $guard = 0;

            while ($node !== null && $guard < 10) {
                $path[] = $node->name;
                $node = $node->parent_id === null ? null : $addressById->get($node->parent_id);
                $guard++;
            }

            $addressLabels[$address->getKey()] = implode(' · ', array_reverse($path));
        }

        return [
            'id' => $member->getKey(),
            'name' => $member->name,
            'gender' => $member->gender,
            'photo_url' => $member->photo_file_id === null
                ? null
                : route('anggota.foto', ['member' => $member->getKey()]).'?v='.$member->photo_file_id,
            'has_national_id' => $member->national_id_ciphertext !== null,
            'national_id_last4' => NationalId::last4($member->national_id_ciphertext),
            'banom' => Member::banomForGender($member->gender) ?? 'IPNU',
            'birth_place' => $member->birth_place,
            'birth_date' => $member->birth_date?->toDateString(),
            'joined_year' => $member->joined_year,
            'address_id' => $member->address_id,
            'address' => $member->address?->name,
            'address_level' => $member->address?->level,
            'address_path' => $member->address_id === null ? null : ($addressLabels[$member->address_id] ?? $member->address?->name),
            'neighborhood_unit_code' => $member->neighborhood_unit_code,
            'community_unit_code' => $member->community_unit_code,
            'hamlet' => $member->hamlet,
            'occupation' => $member->occupation,
            'hobbies' => $member->hobbies,
            'marital_status' => $member->marital_status,
            'nia' => $number?->number,
            'card' => $card === null ? null : [
                'id' => $card->getKey(),
                'version' => $card->version,
                'status' => $card->status,
                'verification_code' => $card->verification_code,
                'issued_at' => $card->issued_at?->toDateString(),
                'snapshot' => $card->display_snapshot,
            ],
            'card_request' => $cardRequest === null ? null : [
                'id' => $cardRequest->getKey(),
                'status' => $cardRequest->status,
                'submitted_at' => $cardRequest->submitted_at?->toIso8601String(),
            ],
            'completion' => [
                'percentage' => $completionTotal === 0 ? 0 : (int) round(($completionFilled / $completionTotal) * 100),
                'filled' => $completionFilled,
                'total' => $completionTotal,
                'missing' => array_keys(array_filter($completionFields, fn (bool $filled): bool => ! $filled)),
            ],
            'is_self' => $isSelf,
            'can_manage' => $access->canManageMember($request->user(), $member),
            'contacts' => [
                'email' => $contacts->get('email')?->normalized_value,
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
                    ->with('organizationalUnit:id,legacy_name,organization_code,level')
                    ->orderByDesc('start_date')
                    ->get(['id', 'organizational_unit_id', 'start_date', 'end_date', 'is_active'])
                    ->map(fn (LeadershipTerm $term): array => [
                        'id' => $term->getKey(),
                        'organizational_unit_id' => $term->organizational_unit_id,
                        'unit_name' => $term->organizationalUnit?->legacy_name ?? 'Pimpinan',
                        'unit_level' => $term->organizationalUnit?->level,
                        'label' => ($term->organizationalUnit?->legacy_name ?? 'Pimpinan').' · '.$term->start_date?->format('Y').'–'.$term->end_date?->format('Y'),
                        'organization_code' => $term->organizationalUnit?->organization_code,
                        'is_active' => (bool) $term->is_active,
                    ])->all(),
                'addresses' => $addresses->map(fn (Address $address): array => [
                    'id' => $address->getKey(),
                    'parent_id' => $address->parent_id,
                    'code' => $address->code,
                    'name' => $address->name,
                    'label' => $addressLabels[$address->getKey()] ?? $address->name,
                    'level' => $address->level,
                ])->values()->all(),
                'positions' => PositionType::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'parent_id', 'name', 'code', 'organization_code', 'category', 'type', 'sort_order', 'is_default', 'restricted_to_village_or_institution_units', 'allowed_levels'])
                    ->map(fn (PositionType $position): array => [
                        'id' => $position->getKey(),
                        'parent_id' => $position->parent_id,
                        'name' => $position->name,
                        'code' => $position->code,
                        'category' => $position->category,
                        'organization_code' => $position->organization_code,
                        'type' => $position->type,
                        'sort_order' => $position->sort_order,
                        'is_default' => (bool) $position->is_default,
                        'restricted_to_village_or_institution_units' => (bool) $position->restricted_to_village_or_institution_units,
                        'allowed_levels' => $position->effectiveAllowedLevels(),
                    ])->all(),
                'units' => MemberTraining::unitOptions(),
            ],
            'trainings' => $trainings->map(fn (TrainingEnrollment $enrollment): array => [
                'id' => $enrollment->getKey(),
                'event' => $enrollment->trainingEvent?->trainingType?->code,
                'event_name' => $enrollment->trainingEvent?->trainingType?->name,
                'start_date' => $enrollment->trainingEvent?->start_date?->toDateString(),
                'location' => $enrollment->trainingEvent?->location,
                'status' => $enrollment->status,
                'can_cancel' => $enrollment->status === TrainingEnrollment::STATUS_SUBMITTED
                    && $enrollment->certificate_file_id === null && ! $enrollment->certificate_numbers_exists && ! $enrollment->scores_exists,
                'certificate_number' => $certificates->get($enrollment->getKey())?->number,
                'certificate_file' => $enrollment->certificate === null ? null : [
                    'name' => $enrollment->certificate->original_name,
                    'url' => $isSelf
                        ? route('pribadi.pengkaderan.certificate.download', $enrollment->getKey())
                        : route('kaderisasi.sertifikat.berkas.download', [
                            $enrollment->training_event_id,
                            $enrollment->getKey(),
                        ]),
                ],
            ])->all(),
        ];
    }
}
