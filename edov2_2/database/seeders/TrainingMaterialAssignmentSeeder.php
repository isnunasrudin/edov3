<?php

namespace Database\Seeders;

use App\Models\AssessmentSchema;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterial;
use App\Models\TrainingMaterialAssignment;
use Illuminate\Database\Seeder;

class TrainingMaterialAssignmentSeeder extends Seeder
{
    /**
     * Tiga materi pertama ditugaskan pada MAKESTA (12 Desember 2026),
     * mengikuti `seedMateriEvent` beserta snapshot katalognya.
     */
    public function run(): void
    {
        $event = TrainingEvent::query()
            ->whereDate('start_date', '2026-12-12')
            ->first();

        if ($event === null) {
            return;
        }

        $materials = TrainingMaterial::query()
            ->whereIn('code', ['MAT-01', 'MAT-02', 'MAT-03'])
            ->orderBy('code')
            ->get();

        foreach ($materials as $index => $material) {
            $schema = AssessmentSchema::query()
                ->where('training_type_id', $event->training_type_id)
                ->where('training_material_id', $material->getKey())
                ->first()
                ?? AssessmentSchema::query()
                    ->where('training_type_id', $event->training_type_id)
                    ->whereNull('training_material_id')
                    ->first();

            if ($schema === null) {
                continue;
            }

            TrainingMaterialAssignment::query()->updateOrCreate(
                [
                    'training_event_id' => $event->getKey(),
                    'training_material_id' => $material->getKey(),
                ],
                [
                    'sort_order' => $index + 1,
                    'is_required' => (bool) $material->is_required,
                    'material_snapshot' => [
                        'code' => $material->code,
                        'name' => $material->name,
                        'names_by_gender' => $material->names_by_gender,
                        'components' => $schema->components,
                        'is_required' => (bool) $material->is_required,
                    ],
                ],
            );
        }
    }
}
