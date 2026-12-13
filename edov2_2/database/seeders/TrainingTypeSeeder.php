<?php

namespace Database\Seeders;

use App\Models\TrainingType;
use Illuminate\Database\Seeder;

class TrainingTypeSeeder extends Seeder
{
    /**
     * Jenis pengkaderan formal yang dipakai katalog materi.
     *
     * Kolom: [kode, nama panjang]. Kode mengikuti `FORMAL_PENGKADERAN` di
     * frontend agar pemetaan materi tetap sama.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const FORMAL_TYPES = [
        ['MAKESTA', 'Masa Kesetiaan Anggota'],
        ['LAKMUD', 'Latihan Kader Muda'],
        ['LAKUT', 'Latihan Kader Utama'],
        ['LATIN 1', 'Latihan Instruktur 1'],
        ['LATIN 2', 'Latihan Instruktur 2'],
        ['LATINAS', 'Latihan Instruktur Nasional'],
        ['LATPEL 1', 'Latihan Pelatih 1'],
        ['LATPEL 2', 'Latihan Pelatih 2'],
        ['LATPELNAS', 'Latihan Pelatih Nasional'],
        ['DIKLATAMA', 'Pendidikan dan Latihan Pertama'],
        ['DIKLATMAD', 'Pendidikan dan Latihan Madya'],
        ['DIKLATNAS', 'Pendidikan dan Latihan Nasional'],
        ['DIKLATPEL', 'Pendidikan dan Latihan Pelatih'],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        foreach (self::FORMAL_TYPES as [$code, $name]) {
            TrainingType::query()->updateOrCreate(
                ['code' => $code],
                ['type' => TrainingType::TYPE_FORMAL, 'name' => $name],
            );
        }

        TrainingType::query()->updateOrCreate(
            ['code' => 'SEKOLAH KADER DIGITAL'],
            [
                'type' => TrainingType::TYPE_NONFORMAL,
                'name' => 'Sekolah Kader Digital',
            ],
        );
    }
}
