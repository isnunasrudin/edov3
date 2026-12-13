<?php

namespace Database\Seeders;

use App\Models\TrainingEvent;
use App\Models\TrainingType;
use Illuminate\Database\Seeder;

class TrainingEventSeeder extends Seeder
{
    /**
     * Event contoh yang mengikuti `seedPrograms` di frontend.
     *
     * Kolom: [kode jenis, tanggal mulai, jam mulai, durasi (hari), lokasi,
     * pendaftaran mulai, pendaftaran selesai, kuota internal, kuota eksternal,
     * nama penyelenggara eksternal].
     *
     * @var list<array{0: string, 1: string, 2: string|null, 3: int, 4: string, 5: string, 6: string, 7: int, 8: int, 9: string|null}>
     */
    private const EVENTS = [
        ['MAKESTA', '2026-12-12', '08:00', 3, 'SMKN 1 Trenggalek', '2026-11-01', '2026-12-05', 40, 20, null],
        ['LATIN 1', '2026-12-05', null, 2, 'Aula PCNU Trenggalek', '2026-11-01', '2026-12-01', 20, 10, null],
        ['LAKMUD', '2026-11-20', null, 3, 'Aula PCNU Trenggalek', '2026-10-20', '2026-11-18', 15, 10, null],
        ['LAKUT', '2027-01-08', null, 4, 'Pondok Pesantren Al-Kamal', '2026-12-01', '2027-01-05', 12, 8, null],
        ['SEKOLAH KADER DIGITAL', '2026-11-10', null, 1, 'Online', '2026-10-01', '2026-11-05', 10, 30, 'PW IPNU Jawa Timur'],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $typeIds = TrainingType::query()->pluck('id', 'code');

        foreach (self::EVENTS as [
            $typeCode,
            $startDate,
            $startTime,
            $durationDays,
            $location,
            $registrationStartDate,
            $registrationEndDate,
            $internalCapacity,
            $externalCapacity,
            $externalOrganizerName,
        ]) {
            if (! isset($typeIds[$typeCode])) {
                continue;
            }

            TrainingEvent::query()->updateOrCreate(
                [
                    'training_type_id' => $typeIds[$typeCode],
                    'start_date' => $startDate,
                ],
                [
                    'start_time' => $startTime,
                    'duration_days' => $durationDays,
                    'location' => $location,
                    'registration_start_date' => $registrationStartDate,
                    'registration_end_date' => $registrationEndDate,
                    'force_registration_open' => false,
                    'internal_capacity' => $internalCapacity,
                    'external_capacity' => $externalCapacity,
                    'external_organizer_name' => $externalOrganizerName,
                    // Rentang predikat belum diisi di data contoh; snapshot
                    // dibuat kosong dan dihitung ulang saat penilaian dimulai.
                    'grade_bands_snapshot' => [],
                ],
            );
        }
    }
}
