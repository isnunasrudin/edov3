<?php

namespace App\Support;

use App\Models\Address;
use App\Models\Member;
use App\Models\MembershipCard;
use App\Models\MembershipCardRequest;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Str;

/**
 * Penerbitan kartu anggota dan pemrosesan pengajuannya.
 */
final class MembershipCardIssuer
{
    public function __construct(private readonly MemberNumbering $numbers) {}

    /**
     * Terbitkan versi kartu baru dari NIA aktif anggota.
     */
    public function issue(Member $member): MembershipCard
    {
        $number = $this->numbers->activeFor($member);

        if ($number === null) {
            throw new DomainException('Anggota belum memiliki nomor anggota aktif.');
        }

        $version = (int) MembershipCard::query()
            ->where('member_number_id', $number->getKey())
            ->max('version') + 1;

        do {
            $code = 'KTA'.strtoupper(Str::random(10));
        } while (MembershipCard::query()->where('verification_code', $code)->exists());

        $issuedAt = CarbonImmutable::now();

        return MembershipCard::query()->create([
            'member_number_id' => $number->getKey(),
            'version' => $version,
            'status' => MembershipCard::STATUS_ISSUED,
            'verification_code' => $code,
            'display_snapshot' => [
                'name' => $member->name,
                'nia' => $number->number,
                'banom' => $number->organization_code,
                'kecamatan' => $this->kecamatan($member->address),
                'issued_at' => $issuedAt->toDateString(),
            ],
            'issued_at' => $issuedAt,
        ]);
    }

    /**
     * Ajukan pembuatan kartu untuk anggota.
     */
    public function request(Member $member): MembershipCardRequest
    {
        if ($this->numbers->activeFor($member) === null) {
            throw new DomainException('Anggota belum memiliki nomor anggota aktif.');
        }

        $pending = MembershipCardRequest::query()
            ->where('member_id', $member->getKey())
            ->where('status', MembershipCardRequest::STATUS_SUBMITTED)
            ->exists();

        if ($pending) {
            throw new DomainException('Pengajuan KTA anggota ini masih menunggu.');
        }

        return MembershipCardRequest::query()->create([
            'member_id' => $member->getKey(),
            'status' => MembershipCardRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Setujui atau tolak pengajuan KTA.
     */
    public function process(MembershipCardRequest $request, string $status): MembershipCardRequest
    {
        if ($request->status !== MembershipCardRequest::STATUS_SUBMITTED) {
            throw new DomainException('Pengajuan ini sudah diproses.');
        }

        if (! in_array($status, [MembershipCardRequest::STATUS_APPROVED, MembershipCardRequest::STATUS_REJECTED], true)) {
            throw new DomainException('Status pengajuan tidak dikenal.');
        }

        $card = $status === MembershipCardRequest::STATUS_APPROVED
            ? $this->issue($request->member)
            : null;

        $request->update([
            'status' => $status,
            'membership_card_id' => $card?->getKey(),
            'processed_at' => now(),
        ]);

        return $request;
    }

    /**
     * Nama kecamatan dari rantai alamat.
     */
    private function kecamatan(?Address $address): ?string
    {
        while ($address !== null && $address->level !== 'kecamatan') {
            $address = $address->parent;
        }

        return $address?->name;
    }
}
