<?php

namespace Database\Seeders;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PositionType;
use Illuminate\Database\Seeder;
use RuntimeException;

class MembershipSeeder extends Seeder
{
    /**
     * Kepengurusan yang diimpor dari `seedJabatan`.
     *
     * Kolom: [nama unit, awal periode, nama anggota|null, nama historis|null, jabatan, status].
     * Anggota dirujuk lewat nama, jabatan lewat pasangan badan otonom + nama.
     *
     * @var list<array{0: string, 1: string, 2: ?string, 3: ?string, 4: string, 5: string}>
     */
    private const MEMBERSHIPS = [
        ['PC IPNU Trenggalek', '2025-01-01', 'Ahmad Fauzan Hidayat', null, 'Ketua', 'OK'],
        ['PC IPNU Trenggalek', '2025-01-01', 'M. Rizal Fahmi', null, 'Sekretaris', 'OK'],
        ['PC IPPNU Trenggalek', '2025-01-01', 'Nabila Putri Ramadhani', null, 'Ketua', 'OK'],
        ['PC IPPNU Trenggalek', '2025-01-01', 'Siti Nur Aisyah', null, 'Sekretaris', 'OK'],
        ['PAC IPNU Pogalan', '2025-02-01', 'Agus Setiawan', null, 'Ketua', 'OK'],
        ['PAC IPNU Pogalan', '2025-02-01', 'Nur Kholis Majid', null, 'Sekretaris', 'OK'],
        ['PAC IPPNU Pogalan', '2025-02-02', 'Dewi Anggraini', null, 'Ketua', 'OK'],
        ['PAC IPPNU Pogalan', '2025-02-02', 'Lailatul Fitriyah', null, 'Sekretaris', 'OK'],
        ['PAC IPNU Karangan', '2025-04-27', 'Syaiful Anam', null, 'Ketua', 'OK'],
        ['PAC IPNU Karangan', '2025-04-27', 'Bagus Dwi Prasetyo', null, 'Sekretaris', 'OK'],
        ['PAC IPPNU Karangan', '2025-04-27', 'Rina Maulida', null, 'Ketua', 'OK'],
        ['PAC IPPNU Karangan', '2025-04-27', 'Umi Kulsum', null, 'Sekretaris', 'OK'],
        ['PAC IPNU Watulimo', '2023-02-23', 'M. Fahmi Idris', null, 'Ketua', 'ALUMNI'],
        ['PAC IPNU Watulimo', '2023-02-23', 'Dimas Arya Putra', null, 'Sekretaris', 'ALUMNI'],
        ['PAC IPPNU Watulimo', '2023-02-23', 'Frida Aulia Rahma', null, 'Ketua', 'ALUMNI'],
        ['PAC IPPNU Watulimo', '2023-02-23', 'Ayu Wulandari', null, 'Sekretaris', 'ALUMNI'],
        ['PP IPNU', '2024-01-01', 'Ahmad Fauzan Hidayat', null, 'Koordinator Departemen', 'OK'],
        ['PW IPNU Jawa Timur', '2024-01-01', 'Agus Setiawan', null, 'Koordinator Departemen', 'OK'],
        ['PK IPNU SMKN 1 Trenggalek', '2025-07-01', null, 'Rafi Pratama', 'Ketua', 'OK'],
        ['PK IPNU SMKN 1 Trenggalek', '2025-07-01', null, 'Ilham Maulana', 'Sekretaris', 'OK'],
        ['PK IPPNU SMAN 1 Trenggalek', '2025-07-01', null, 'Zahra Amelia', 'Ketua', 'OK'],
        ['PK IPPNU SMAN 1 Trenggalek', '2025-07-01', null, 'Putri Ayu', 'Sekretaris', 'OK'],
        ['PP IPNU', '2024-01-01', null, 'M. Rifqi Maulana', 'Ketua', 'OK'],
        ['PP IPNU', '2024-01-01', null, 'Ahmad Fauzi', 'Sekretaris', 'OK'],
        ['PW IPNU Jawa Timur', '2024-01-01', null, 'Bagas Adi Nugroho', 'Ketua', 'OK'],
        ['PW IPNU Jawa Timur', '2024-01-01', null, 'Rizal Fahmi', 'Sekretaris', 'OK'],
        ['PP IPPNU', '2024-01-01', null, 'Nadia Salsabila', 'Ketua', 'OK'],
        ['PP IPPNU', '2024-01-01', null, 'Aisyah Nur Fadhilah', 'Sekretaris', 'OK'],
        ['PW IPPNU Jawa Timur', '2024-01-01', null, 'Aisyah Rahmawati', 'Ketua', 'OK'],
        ['PW IPPNU Jawa Timur', '2024-01-01', null, 'Nurul Hidayah', 'Sekretaris', 'OK'],
        ['PCI IPNU Malaysia', '2025-01-01', null, 'Hasan Basri', 'Ketua', 'OK'],
        ['PCI IPNU Malaysia', '2025-01-01', null, 'Fikri Ramadhan', 'Sekretaris', 'OK'],
        ['PCI IPPNU Malaysia', '2025-01-01', null, 'Nur Aini', 'Ketua', 'OK'],
        ['PCI IPPNU Malaysia', '2025-01-01', null, 'Salma Kamila', 'Sekretaris', 'OK'],
        ['PAC IPNU Panggul', '2025-01-01', null, 'Eko Prasetyo', 'Ketua', 'OK'],
        ['PAC IPNU Panggul', '2025-01-01', null, 'Wahyu Saputra', 'Sekretaris', 'OK'],
        ['PAC IPPNU Panggul', '2025-01-01', null, 'Indah Permata', 'Ketua', 'OK'],
        ['PAC IPPNU Panggul', '2025-01-01', null, 'Dina Ayu', 'Sekretaris', 'OK'],
        ['PK IPNU SMAN 1 Trenggalek', '2025-01-01', null, 'Fajar Ramadhan', 'Ketua', 'ALUMNI'],
        ['PK IPNU SMAN 1 Trenggalek', '2025-01-01', null, 'Yoga Pratama', 'Sekretaris', 'ALUMNI'],
        ['PR IPNU Ngantru', '2025-01-01', null, 'Ridho Saputra', 'Ketua', 'OK'],
        ['PR IPNU Ngantru', '2025-01-01', null, 'Andi Wijaya', 'Sekretaris', 'OK'],
        ['PR IPPNU Ngantru', '2025-01-01', null, 'Salsa Nabila', 'Ketua', 'OK'],
        ['PR IPPNU Ngantru', '2025-01-01', null, 'Fitri Handayani', 'Sekretaris', 'OK'],
        ['PR IPNU Sumbergedong', '2024-01-01', null, 'Arif Hidayat', 'Ketua', 'OK'],
        ['PR IPNU Sumbergedong', '2024-01-01', null, 'Doni Setiawan', 'Sekretaris', 'OK'],
        ['PR IPPNU Sumbergedong', '2024-01-01', null, 'Nisa Aulia', 'Ketua', 'ALUMNI'],
        ['PR IPPNU Sumbergedong', '2024-01-01', null, 'Rahma Wati', 'Sekretaris', 'ALUMNI'],
    ];

    /**
     * Isi kepengurusan untuk periode yang sudah dibuat `LeadershipTermSeeder`.
     */
    public function run(): void
    {
        $terms = LeadershipTerm::query()
            ->with('organizationalUnit')
            ->get()
            ->keyBy(fn (LeadershipTerm $term): string => $term->organizationalUnit->legacy_name.'|'.$term->start_date->toDateString());

        $memberIds = Member::query()->pluck('id', 'name');
        $positionIds = PositionType::query()->get()
            ->keyBy(fn (PositionType $position): string => $position->organization_code.'|'.$position->name);

        foreach (self::MEMBERSHIPS as [$unitName, $startDate, $memberName, $historicalName, $positionName, $status]) {
            $term = $terms[$unitName.'|'.$startDate] ?? throw new RuntimeException("Period {$unitName} {$startDate} not found.");

            $organizationCode = $term->organizationalUnit->organization_code;
            $position = $positionIds[$organizationCode.'|'.$positionName] ?? throw new RuntimeException("Position {$positionName} ({$organizationCode}) not found.");

            $memberId = null;
            if ($memberName !== null) {
                $memberId = $memberIds[$memberName] ?? throw new RuntimeException("Member {$memberName} not found.");
            }

            Membership::query()->create([
                'leadership_term_id' => $term->getKey(),
                'member_id' => $memberId,
                'position_type_id' => $position->getKey(),
                'historical_name' => $historicalName,
                'status' => $status,
            ]);
        }
    }
}
