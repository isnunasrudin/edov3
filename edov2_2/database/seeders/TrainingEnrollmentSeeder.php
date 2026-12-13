<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use Illuminate\Database\Seeder;

class TrainingEnrollmentSeeder extends Seeder
{
    /**
     * Nama anggota contoh, dipetakan dari id fixture `seedAnggota`.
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
     * Peserta per event, mengikuti `seedPeserta` di frontend.
     *
     * Kunci array adalah tanggal mulai event; tiap baris berisi
     * [id anggota, status, penanda eksternal].
     *
     * @var array<string, list<array{0: string, 1: string, 2: bool|null}>>
     */
    private const PARTICIPANTS = [
        '2026-12-12' => [
            ['a1', 'OK', false],
            ['a2', 'OK', false],
            ['a3', 'OK', false],
            ['a4', 'OK', false],
            ['a5', 'OK', false],
            ['a6', 'OK', false],
        ],
        '2026-12-05' => [
            ['a7', 'SUBMITTED', null],
            ['a8', 'SUBMITTED', null],
            ['a9', 'SUBMITTED', null],
            ['a10', 'SUBMITTED', null],
        ],
        '2026-11-20' => [
            ['a11', 'SUBMITTED', null],
            ['a12', 'SUBMITTED', null],
            ['a13', 'SUBMITTED', null],
            ['a14', 'SUBMITTED', null],
        ],
        '2027-01-08' => [
            ['a15', 'SUBMITTED', null],
            ['a16', 'SUBMITTED', null],
            ['a1', 'SUBMITTED', null],
            ['a3', 'SUBMITTED', null],
        ],
        '2026-11-10' => [
            ['a2', 'SUBMITTED', null],
            ['a5', 'SUBMITTED', null],
            ['a9', 'SUBMITTED', null],
            ['a12', 'SUBMITTED', null],
        ],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $memberIds = Member::query()
            ->whereIn('name', array_values(self::MEMBER_NAMES))
            ->pluck('id', 'name');

        foreach (self::PARTICIPANTS as $startDate => $participants) {
            $event = TrainingEvent::query()
                ->whereDate('start_date', $startDate)
                ->first();

            if ($event === null) {
                continue;
            }

            foreach ($participants as [$memberKey, $status, $isExternal]) {
                $memberId = $memberIds[self::MEMBER_NAMES[$memberKey]] ?? null;

                if ($memberId === null) {
                    continue;
                }

                TrainingEnrollment::query()->updateOrCreate(
                    [
                        'training_event_id' => $event->getKey(),
                        'member_id' => $memberId,
                    ],
                    [
                        'status' => $status,
                        'is_external' => $isExternal,
                    ],
                );
            }
        }
    }
}
