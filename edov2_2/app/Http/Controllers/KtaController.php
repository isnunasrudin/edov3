<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\MembershipCard;
use App\Models\MembershipCardBatch;
use App\Models\MembershipCardRequest;
use App\Support\Access;
use App\Support\MembershipCardIssuer;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KtaController extends Controller
{
    /**
     * Daftar anggota dengan NIA dan pratinjau KTA.
     *
     * NIA aktif diambil dari `member_numbers`; aksi terbit/cabut mengikuti
     * kapabilitas anggota per unit keanggotaan.
     */
    public function index(Request $request): Response
    {
        $access = app(Access::class);
        $members = Member::query()
            ->active()
            ->with('address')
            ->orderBy('name')
            ->get();

        $numbers = MemberNumber::query()
            ->active()
            ->whereIn('member_id', $members->pluck('id'))
            ->get()
            ->keyBy('member_id');

        $cards = MembershipCard::query()
            ->issued()
            ->whereIn('member_number_id', $numbers->pluck('id'))
            ->orderByDesc('version')
            ->get()
            ->keyBy('member_number_id');

        $pending = MembershipCardRequest::query()
            ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
            ->whereIn('member_id', $members->pluck('id'))
            ->get()
            ->keyBy('member_id');

        $myMember = $members->firstWhere('user_id', $request->user()->getKey());

        $cardFor = fn (?MemberNumber $number): ?MembershipCard => $number === null ? null : $cards->get($number->getKey());

        return Inertia::render('Dashboard/Kta', [
            'requests' => MembershipCardRequest::query()
                ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
                ->with('member:id,name')
                ->orderBy('submitted_at')
                ->get()
                ->filter(fn (MembershipCardRequest $cardRequest): bool => $access->canManageMember($request->user(), $cardRequest->member))
                ->map(fn (MembershipCardRequest $cardRequest): array => [
                    'id' => $cardRequest->getKey(),
                    'member_name' => $cardRequest->member?->name,
                    'submitted_at' => $cardRequest->submitted_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'myMemberId' => $myMember?->getKey(),
            'canManageBatch' => $access->hasAnyCapability($request->user(), 'member.manage'),
            'batches' => MembershipCardBatch::query()
                ->with(['items.card.memberNumber.member:id,name'])
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(fn (MembershipCardBatch $batch): array => [
                    'id' => $batch->getKey(),
                    'code' => $batch->code,
                    'status' => $batch->status,
                    'printed_at' => $batch->printed_at?->toIso8601String(),
                    'items' => $batch->items->map(fn ($item): array => [
                        'slot' => $item->slot,
                        'card_id' => $item->membership_card_id,
                        'member_name' => $item->card?->memberNumber?->member?->name,
                    ])->values()->all(),
                ])
                ->all(),
            'members' => $members->map(function (Member $member) use ($numbers, $pending, $cardFor, $myMember, $access, $request): array {
                $number = $numbers->get($member->getKey());

                return [
                    'id' => $member->getKey(),
                    'name' => $member->name,
                    'gender' => $member->gender,
                    'banom' => Member::banomForGender($member->gender) ?? 'IPNU',
                    'nia' => $number?->number,
                    'nia_source' => $number?->source,
                    'kecamatan' => $this->kecamatan($member->address),
                    'can_manage' => $access->canManageMember($request->user(), $member),
                    'card' => ($card = $cardFor($numbers->get($member->getKey()))) === null ? null : [
                        'id' => $card->getKey(),
                        'version' => $card->version,
                        'status' => $card->status,
                        'verification_code' => $card->verification_code,
                        'issued_at' => $card->issued_at?->toDateString(),
                        'snapshot' => $card->display_snapshot,
                    ],
                    'pending_request' => $pending->has($member->getKey()),
                    'is_self' => $myMember !== null && $myMember->getKey() === $member->getKey(),
                ];
            })->all(),
        ]);
    }

    /**
     * Terbitkan kartu versi baru untuk anggota.
     */
    public function storeCard(Request $request, Member $member): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);

        try {
            app(MembershipCardIssuer::class)->issue($member);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['card' => $exception->getMessage()]);
        }

        return back();
    }

    /**
     * Ajukan KTA untuk anggota milik akun yang login.
     */
    public function storeRequest(Request $request): RedirectResponse
    {
        $member = $request->user()->member ?? null;

        if ($member === null) {
            throw ValidationException::withMessages(['request' => 'Akun ini tidak terhubung ke profil anggota.']);
        }

        try {
            app(MembershipCardIssuer::class)->request($member);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['request' => $exception->getMessage()]);
        }

        return back();
    }

    /**
     * Batalkan pengajuan KTA milik akun yang masih menunggu.
     */
    public function destroyRequest(Request $request, MembershipCardRequest $membershipCardRequest): RedirectResponse
    {
        $member = $request->user()->member;

        abort_if($member === null, 404, 'This account has no member profile.');
        abort_unless($membershipCardRequest->member_id === $member->getKey(), 404);

        $deleted = MembershipCardRequest::query()
            ->whereKey($membershipCardRequest->getKey())
            ->where('member_id', $member->getKey())
            ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
            ->delete();

        if ($deleted === 0) {
            throw ValidationException::withMessages([
                'request' => 'Hanya pengajuan KTA yang masih menunggu yang dapat dibatalkan.',
            ]);
        }

        return back();
    }

    /**
     * Setujui atau tolak pengajuan KTA.
     */
    public function processRequest(Request $request, MembershipCardRequest $membershipCardRequest): RedirectResponse
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $membershipCardRequest->member), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in([MembershipCardRequest::STATUS_APPROVED, MembershipCardRequest::STATUS_REJECTED])],
        ]);

        try {
            app(MembershipCardIssuer::class)->process($membershipCardRequest, $data['status']);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        return back();
    }

    /**
     * Nama kecamatan dari rantai alamat anggota.
     */
    private function kecamatan(?Address $address): ?string
    {
        while ($address !== null && $address->level !== 'kecamatan') {
            $address = $address->parent;
        }

        return $address?->name;
    }
}
