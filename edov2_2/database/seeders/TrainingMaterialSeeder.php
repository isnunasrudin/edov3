<?php

namespace Database\Seeders;

use App\Models\TrainingMaterial;
use Illuminate\Database\Seeder;

class TrainingMaterialSeeder extends Seeder
{
    /**
     * Katalog materi contoh mengikuti `seedKatalogMateri`.
     *
     * Kolom: [kode, nama, wajib].
     *
     * @var list<array{0: string, 1: string, 2: bool}>
     */
    private const MATERIALS = [
        ['MAT-01', 'Orientasi Kader', true],
        ['MAT-02', 'Ke-NU-an', true],
        ['MAT-03', 'Kepemimpinan', true],
        ['MAT-04', 'Praktik Fasilitasi', false],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        foreach (self::MATERIALS as [$code, $name, $isRequired]) {
            TrainingMaterial::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'names_by_gender' => ['L' => $name, 'P' => $name],
                    'is_active' => true,
                    'is_required' => $isRequired,
                ],
            );
        }
    }
}
