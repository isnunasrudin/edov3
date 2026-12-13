<?php

namespace Database\Seeders;

use App\Models\OrganizationalUnit;
use App\Models\TrainingEvent;
use App\Models\TrainingOrganizer;
use Illuminate\Database\Seeder;

class TrainingOrganizerSeeder extends Seeder
{
    /**
     * Unit penyelenggara per event, mengikuti `seedPenyelenggara` di frontend.
     *
     * Kunci array adalah tanggal mulai event karena satu jenis pengkaderan
     * dapat diadakan lebih dari sekali.
     *
     * @var array<string, list<string>>
     */
    private const ORGANIZERS = [
        '2026-12-12' => ['PC IPNU Trenggalek'],
        '2026-12-05' => ['PAC IPNU Pogalan'],
        '2026-11-20' => ['PAC IPNU Karangan'],
        '2027-01-08' => ['PK IPNU SMKN 1 Trenggalek'],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        $unitIds = OrganizationalUnit::query()->pluck('id', 'legacy_name');

        foreach (self::ORGANIZERS as $startDate => $unitNames) {
            $event = TrainingEvent::query()
                ->whereDate('start_date', $startDate)
                ->first();

            if ($event === null) {
                continue;
            }

            foreach ($unitNames as $unitName) {
                if (! isset($unitIds[$unitName])) {
                    continue;
                }

                TrainingOrganizer::assign($event->getKey(), $unitIds[$unitName]);
            }
        }
    }
}
