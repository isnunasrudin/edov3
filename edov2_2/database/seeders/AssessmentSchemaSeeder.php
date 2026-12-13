<?php

namespace Database\Seeders;

use App\Models\AssessmentSchema;
use App\Models\TrainingMaterial;
use App\Models\TrainingType;
use Illuminate\Database\Seeder;

class AssessmentSchemaSeeder extends Seeder
{
    /**
     * Skema penilaian bawaan.
     *
     * Jenis formal memakai satu komponen `nilai` (bobot 100). Materi praktik
     * fasilitasi memakai dua komponen: praktik 60 dan refleksi 40.
     */
    public function run(): void
    {
        $typeCodes = TrainingType::query()
            ->where('type', TrainingType::TYPE_FORMAL)
            ->pluck('code');
        $typeIds = TrainingType::query()->pluck('id', 'code');
        $materialIds = TrainingMaterial::query()->pluck('id', 'code');

        foreach ($typeCodes as $code) {
            if (! isset($typeIds[$code])) {
                continue;
            }

            AssessmentSchema::query()->updateOrCreate(
                ['training_type_id' => $typeIds[$code], 'training_material_id' => null],
                ['components' => [
                    ['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100],
                ]],
            );
        }

        foreach (['LATIN 1', 'LATPEL 1'] as $code) {
            if (! isset($typeIds[$code], $materialIds['MAT-04'])) {
                continue;
            }

            AssessmentSchema::query()->updateOrCreate(
                [
                    'training_type_id' => $typeIds[$code],
                    'training_material_id' => $materialIds['MAT-04'],
                ],
                ['components' => [
                    ['key' => 'praktik', 'label' => 'Praktik', 'weight' => 60, 'maxScore' => 100],
                    ['key' => 'refleksi', 'label' => 'Refleksi', 'weight' => 40, 'maxScore' => 100],
                ]],
            );
        }
    }
}
