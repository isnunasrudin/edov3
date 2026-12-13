<?php

namespace Database\Seeders;

use App\Models\MaterialScore;
use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterialAssignment;
use Illuminate\Database\Seeder;

class MaterialScoreSeeder extends Seeder
{
    /**
     * Nilai contoh peserta MAKESTA, mengikuti `seedNilai`.
     *
     * Kunci: nama anggota; nilai berurutan untuk MAT-01 sampai MAT-03.
     *
     * @var array<string, list<int>>
     */
    private const SCORES = [
        'Ahmad Fauzan Hidayat' => [88, 84, 90],
        'M. Rizal Fahmi' => [82, 85, 80],
        'Agus Setiawan' => [90, 88, 92],
        'Nur Kholis Majid' => [78, 80, 76],
        'Bagus Dwi Prasetyo' => [85, 86, 88],
        'Syaiful Anam' => [80, 82, 84],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $event = TrainingEvent::query()
            ->whereDate('start_date', '2026-12-12')
            ->first();

        if ($event === null) {
            return;
        }

        $assignments = TrainingMaterialAssignment::query()
            ->where('training_event_id', $event->getKey())
            ->orderBy('sort_order')
            ->get()
            ->values();

        if ($assignments->isEmpty()) {
            return;
        }

        $memberIds = Member::query()
            ->whereIn('name', array_keys(self::SCORES))
            ->pluck('id', 'name');

        foreach (self::SCORES as $memberName => $scores) {
            $memberId = $memberIds[$memberName] ?? null;

            if ($memberId === null) {
                continue;
            }

            $enrollment = TrainingEnrollment::query()
                ->where('training_event_id', $event->getKey())
                ->where('member_id', $memberId)
                ->first();

            if ($enrollment === null) {
                continue;
            }

            foreach ($scores as $index => $score) {
                $assignment = $assignments[$index] ?? null;

                if ($assignment === null) {
                    continue;
                }

                MaterialScore::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->getKey(),
                        'material_assignment_id' => $assignment->getKey(),
                    ],
                    [
                        'training_event_id' => $event->getKey(),
                        'component_scores' => ['nilai' => $score],
                        'calculated_score' => $score,
                    ],
                );
            }
        }
    }
}
