<?php

namespace Database\Seeders;

use App\Models\TrainingMaterial;
use App\Models\TrainingType;
use App\Models\TrainingTypeMaterial;
use Illuminate\Database\Seeder;

class TrainingTypeMaterialSeeder extends Seeder
{
    /**
     * Pemetaan materi ke jenis pengkaderan.
     *
     * Materi dasar berlaku untuk semua jenis formal; materi praktik hanya
     * untuk LATIN 1 dan LATPEL 1 (mengikuti `seedKatalogMateri`).
     */
    public function run(): void
    {
        $typeIds = TrainingType::query()->pluck('id', 'code');
        $formalTypeCodes = TrainingType::query()
            ->where('type', TrainingType::TYPE_FORMAL)
            ->pluck('code');
        $materialIds = TrainingMaterial::query()->pluck('id', 'code');

        foreach ($formalTypeCodes as $code) {
            if (! isset($typeIds[$code])) {
                continue;
            }

            foreach (['MAT-01', 'MAT-02', 'MAT-03'] as $materialCode) {
                if (! isset($materialIds[$materialCode])) {
                    continue;
                }

                TrainingTypeMaterial::assign($typeIds[$code], $materialIds[$materialCode]);
            }
        }

        foreach (['LATIN 1', 'LATPEL 1'] as $code) {
            if (! isset($typeIds[$code], $materialIds['MAT-04'])) {
                continue;
            }

            TrainingTypeMaterial::assign($typeIds[$code], $materialIds['MAT-04']);
        }
    }
}
