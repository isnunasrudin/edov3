<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Anggota yang diimpor dari `seedAnggota`.
     *
     * Kolom: [nama, gender, tahun gabung, kode alamat]. Nilai profil lain
     * memakai bawaan store prototipe agar tampilan tetap sama.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: string}>
     */
    private const MEMBERS = [
        ['Ahmad Fauzan Hidayat', 'L', 2019, '350301'],
        ['M. Rizal Fahmi', 'L', 2021, '350302'],
        ['Agus Setiawan', 'L', 2018, '350303'],
        ['Nur Kholis Majid', 'L', 2022, '350304'],
        ['Bagus Dwi Prasetyo', 'L', 2016, '350305'],
        ['Syaiful Anam', 'L', 2017, '350307'],
        ['M. Fahmi Idris', 'L', 2019, '350308'],
        ['Dimas Arya Putra', 'L', 2023, '350309'],
        ['Nabila Putri Ramadhani', 'P', 2020, '350301'],
        ['Siti Nur Aisyah', 'P', 2022, '350302'],
        ['Dewi Anggraini', 'P', 2018, '350303'],
        ['Lailatul Fitriyah', 'P', 2021, '350304'],
        ['Rina Maulida', 'P', 2023, '350310'],
        ['Umi Kulsum', 'P', 2017, '350313'],
        ['Frida Aulia Rahma', 'P', 2015, '350312'],
        ['Ayu Wulandari', 'P', 2022, '350311'],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $addressIds = Address::query()->pluck('id', 'code');

        foreach (self::MEMBERS as [$name, $gender, $joinedYear, $addressCode]) {
            Member::query()->updateOrCreate(
                ['name' => $name, 'joined_year' => $joinedYear],
                [
                    'gender' => $gender,
                    'address_id' => $addressIds[$addressCode] ?? null,
                    'birth_place' => 'Trenggalek',
                    'neighborhood_unit_code' => '01',
                    'community_unit_code' => '02',
                    'marital_status' => 'belum_menikah',
                ],
            );
        }
    }
}
