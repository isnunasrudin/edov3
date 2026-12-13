<?php

namespace App\Support;

use App\Models\Member;
use App\Models\MemberNumber;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Penerbitan dan pencabutan Nomor Induk Anggota.
 *
 * Format mengikuti data lama: `{tahun}.{kode banom}.{urut 5 digit}`.
 * Satu anggota hanya boleh memiliki satu nomor aktif.
 */
final class MemberNumbering
{
    /**
     * Kode banom pada nomor anggota.
     *
     * @var array<string, string>
     */
    public const BANOM_CODES = ['IPNU' => '01', 'IPPNU' => '02'];

    /**
     * Terbitkan NIA baru untuk anggota.
     */
    public function issue(Member $member, string $banom, string $source = MemberNumber::SOURCE_MANUAL): MemberNumber
    {
        $expected = $member->gender === 'L' ? 'IPNU' : ($member->gender === 'P' ? 'IPPNU' : null);

        if (! isset(self::BANOM_CODES[$banom]) || $expected !== $banom) {
            throw new DomainException('Nomor anggota tidak cocok dengan jenis kelamin anggota.');
        }

        if ($this->activeFor($member) !== null) {
            throw new DomainException('Anggota sudah memiliki nomor anggota aktif.');
        }

        return DB::transaction(function () use ($member, $banom, $source): MemberNumber {
            $date = CarbonImmutable::now();
            $year = $date->format('Y');
            $code = self::BANOM_CODES[$banom];
            $prefix = $year.'.'.$code.'.';

            $last = MemberNumber::query()
                ->where('organization_code', $banom)
                ->where('number', 'like', $prefix.'%')
                ->pluck('number')
                ->map(fn (string $number): int => (int) substr($number, strrpos($number, '.') + 1))
                ->max() ?? 0;

            do {
                $last++;
                $number = $prefix.str_pad((string) $last, 5, '0', STR_PAD_LEFT);
            } while (MemberNumber::query()->where('organization_code', $banom)->where('number', $number)->exists());

            return MemberNumber::query()->create([
                'member_id' => $member->getKey(),
                'organization_code' => $banom,
                'number' => $number,
                'source' => $source,
                'issued_at' => $date,
            ]);
        });
    }

    /**
     * Cabut nomor aktif tanpa menghapus riwayatnya.
     */
    public function revoke(MemberNumber $number): void
    {
        if ($number->revoked_at !== null) {
            return;
        }

        $number->update(['revoked_at' => now()]);
    }

    /**
     * Nomor aktif milik anggota.
     */
    public function activeFor(Member $member): ?MemberNumber
    {
        return MemberNumber::query()
            ->active()
            ->where('member_id', $member->getKey())
            ->first();
    }
}
