<?php

namespace Database\Seeders;

use App\Models\LeadershipTerm;
use App\Models\Membership;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Seeder;
use RuntimeException;

class LeadershipTermSeeder extends Seeder
{
    /**
     * Periode kepengurusan yang diimpor dari `seedPeriode`.
     *
     * Kolom: [id prototipe, nama unit, mulai, selesai, nomor periode, aktif, nomor SK].
     * Unit dirujuk lewat `legacy_name`; fixture tidak punya nomor
     * periode, jadi diisi 1 (satu periode per unit pada data prototipe).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: int, 5: bool, 6: ?string}>
     */
    private const TERMS = [
        ['per-01', 'PC IPNU Trenggalek', '2025-01-01', '2027-12-31', 1, true, 'SK/07/PC/IPNU/TGL/2025'],
        ['per-02', 'PC IPPNU Trenggalek', '2025-01-01', '2027-12-31', 1, true, 'SK/08/PC/IPPNU/TGL/2025'],
        ['per-03', 'PAC IPNU Pogalan', '2025-02-01', '2027-01-31', 1, true, 'SK/09/PAC/IPNU/PGL/2025'],
        ['per-04', 'PAC IPPNU Pogalan', '2025-02-02', '2027-02-01', 1, true, 'SK/10/PAC/IPPNU/PGL/2025'],
        ['per-05', 'PAC IPNU Karangan', '2025-04-27', '2027-04-27', 1, true, 'SK/11/PAC/IPNU/KRG/2025'],
        ['per-06', 'PAC IPPNU Karangan', '2025-04-27', '2027-04-27', 1, true, 'SK/12/PAC/IPPNU/KRG/2025'],
        ['per-07', 'PAC IPNU Watulimo', '2023-02-23', '2025-02-23', 1, false, 'SK/13/PAC/IPNU/WTL/2023'],
        ['per-08', 'PAC IPPNU Watulimo', '2023-02-23', '2025-02-23', 1, false, 'SK/14/PAC/IPPNU/WTL/2023'],
        ['per-09', 'PK IPNU SMKN 1 Trenggalek', '2025-07-01', '2026-06-30', 1, true, 'SK/17/PK/IPNU/SMKN1/2025'],
        ['per-10', 'PK IPPNU SMAN 1 Trenggalek', '2025-07-01', '2026-06-30', 1, true, 'SK/18/PK/IPPNU/SMAN1/2025'],
        ['per-11', 'PP IPNU', '2024-01-01', '2028-12-31', 1, true, 'SK/01/PP/IPNU/2024'],
        ['per-12', 'PW IPNU Jawa Timur', '2024-01-01', '2028-12-31', 1, true, 'SK/03/PW/IPNU/JTM/2024'],
        ['per-auto-pim-02', 'PP IPPNU', '2024-01-01', '2028-12-31', 1, true, 'SK/02/PP/IPPNU/2024'],
        ['per-auto-pim-04', 'PW IPPNU Jawa Timur', '2024-01-01', '2028-12-31', 1, true, 'SK/04/PW/IPPNU/JTM/2024'],
        ['per-auto-pim-05', 'PCI IPNU Malaysia', '2025-01-01', '2027-12-31', 1, true, 'SK/05/PCI/IPNU/MYS/2025'],
        ['per-auto-pim-06', 'PCI IPPNU Malaysia', '2025-01-01', '2027-12-31', 1, true, 'SK/06/PCI/IPPNU/MYS/2025'],
        ['per-auto-pim-15', 'PAC IPNU Panggul', '2025-01-01', '2027-12-31', 1, true, 'SK/15/PAC/IPNU/PGL/2025'],
        ['per-auto-pim-16', 'PAC IPPNU Panggul', '2025-01-01', '2027-12-31', 1, true, 'SK/16/PAC/IPPNU/PGL/2025'],
        ['per-auto-pim-19', 'PK IPNU SMAN 1 Trenggalek', '2025-01-01', '2026-12-31', 1, false, 'SK/19/PK/IPNU/SMAN1/2025'],
        ['per-auto-pim-20', 'PR IPNU Ngantru', '2025-01-01', '2027-12-31', 1, true, 'SK/20/PR/IPNU/NGT/2025'],
        ['per-auto-pim-21', 'PR IPPNU Ngantru', '2025-01-01', '2027-12-31', 1, true, 'SK/21/PR/IPPNU/NGT/2025'],
        ['per-auto-pim-22', 'PR IPNU Sumbergedong', '2024-01-01', '2026-12-31', 1, true, 'SK/22/PR/IPNU/SGD/2024'],
        ['per-auto-pim-23', 'PR IPPNU Sumbergedong', '2024-01-01', '2026-12-31', 1, false, 'SK/23/PR/IPPNU/SGD/2024'],
    ];

    /**
     * Isi periode. Baris lama dihapus lebih dulu (anak lalu induk)
     * agar seeder dapat dijalankan berulang tanpa melanggar constraint unik unit + nomor periode.
     */
    public function run(): void
    {
        Membership::query()->delete();
        LeadershipTerm::query()->delete();

        $unitIds = OrganizationalUnit::query()->pluck('id', 'legacy_name');

        foreach (self::TERMS as [, $unitName, $startDate, $endDate, $termNumber, $isActive, $skNumber]) {
            if (! isset($unitIds[$unitName])) {
                throw new RuntimeException("Unit {$unitName} for period {$startDate} not found.");
            }

            LeadershipTerm::query()->create([
                'organizational_unit_id' => $unitIds[$unitName],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'term_number' => $termNumber,
                'is_active' => $isActive,
                'approval_letter_number' => $skNumber,
            ]);
        }
    }
}
