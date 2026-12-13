<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\MemberNumber;
use Illuminate\Database\Seeder;

class MemberNumberSeeder extends Seeder
{
    /**
     * NIA contoh mengikuti `seedNomorAnggota`.
     *
     * Kunci: kode anggota fixture; nilai: [banom, nomor].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const NUMBERS = [
        'a1' => ['IPNU', '2019.01.00123'],
        'a2' => ['IPNU', '2021.01.00421'],
        'a3' => ['IPNU', '2018.01.00087'],
        'a4' => ['IPNU', '2022.01.00564'],
        'a5' => ['IPNU', '2020.01.00298'],
        'a6' => ['IPNU', '2017.01.00064'],
        'a7' => ['IPNU', '2019.01.00156'],
        'a8' => ['IPNU', '2023.01.00712'],
        'a9' => ['IPPNU', '2020.02.00311'],
        'a10' => ['IPPNU', '2022.02.00602'],
        'a11' => ['IPPNU', '2018.02.00104'],
        'a12' => ['IPPNU', '2021.02.00488'],
        'a13' => ['IPPNU', '2023.02.00745'],
        'a14' => ['IPPNU', '2017.02.00059'],
        'a15' => ['IPPNU', '2019.02.00237'],
        'a16' => ['IPPNU', '2022.02.00519'],
    ];

    /**
     * Nama anggota sesuai urutan fixture `seedAnggota`.
     *
     * @var array<string, string>
     */
    private const MEMBER_NAMES = [
        'a1' => 'Ahmad Fauzan Hidayat',
        'a2' => 'M. Rizal Fahmi',
        'a3' => 'Agus Setiawan',
        'a4' => 'Nur Kholis Majid',
        'a5' => 'Bagus Dwi Prasetyo',
        'a6' => 'Syaiful Anam',
        'a7' => 'M. Fahmi Idris',
        'a8' => 'Dimas Arya Putra',
        'a9' => 'Nabila Putri Ramadhani',
        'a10' => 'Siti Nur Aisyah',
        'a11' => 'Dewi Anggraini',
        'a12' => 'Lailatul Fitriyah',
        'a13' => 'Rina Maulida',
        'a14' => 'Umi Kulsum',
        'a15' => 'Frida Aulia Rahma',
        'a16' => 'Ayu Wulandari',
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $memberIds = Member::query()
            ->whereIn('name', array_values(self::MEMBER_NAMES))
            ->pluck('id', 'name');

        foreach (self::NUMBERS as $key => [$banom, $number]) {
            $memberName = self::MEMBER_NAMES[$key] ?? null;
            $memberId = $memberName === null ? null : ($memberIds[$memberName] ?? null);

            if ($memberId === null) {
                continue;
            }

            if (MemberNumber::query()->where('member_id', $memberId)->exists()) {
                continue;
            }

            MemberNumber::query()->create([
                'member_id' => $memberId,
                'organization_code' => $banom,
                'number' => $number,
                'source' => MemberNumber::SOURCE_IMPORT,
                'issued_at' => substr($number, 0, 4).'-01-01 00:00:00',
            ]);
        }
    }
}
