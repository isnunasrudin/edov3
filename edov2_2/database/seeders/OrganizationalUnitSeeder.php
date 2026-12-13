<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\OrganizationalUnit;
use Illuminate\Database\Seeder;
use RuntimeException;

class OrganizationalUnitSeeder extends Seeder
{
    /**
     * Unit organisasi (pimpinan) hasil impor prototipe `seedPimpinan`.
     *
     * Kolom: [id prototipe, organization_code, level, nama, induk, kode alamat, alamat sekretariat, kanal resmi].
     * `induk` memakai nama unit dan `kode alamat` memakai `addresses.code`, bukan ULID.
     * Nama unit disimpan di `legacy_name` sekaligus menjadi kunci idempoten seeder.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: ?string, 5: ?string, 6: string, 7: array<string, string>}>
     */
    private const UNITS = [
        ['pim-01', 'IPNU', 'pp', 'PP IPNU', null, null, 'Jl. Kramat Raya No. 164, Jakarta Pusat', []],
        ['pim-02', 'IPPNU', 'pp', 'PP IPPNU', null, null, 'Jl. Kramat Raya No. 164, Jakarta Pusat', []],
        ['pim-03', 'IPNU', 'pw', 'PW IPNU Jawa Timur', 'PP IPNU', '35', 'Jl. Masjid Al-Akbar Timur, Surabaya', []],
        ['pim-04', 'IPPNU', 'pw', 'PW IPPNU Jawa Timur', 'PP IPPNU', '35', 'Jl. Masjid Al-Akbar Timur, Surabaya', []],
        ['pim-05', 'IPNU', 'pci', 'PCI IPNU Malaysia', 'PP IPNU', null, 'Kuala Lumpur, Malaysia', []],
        ['pim-06', 'IPPNU', 'pci', 'PCI IPPNU Malaysia', 'PP IPPNU', null, 'Kuala Lumpur, Malaysia', []],
        ['pim-07', 'IPNU', 'pc', 'PC IPNU Trenggalek', 'PW IPNU Jawa Timur', '3503', 'Jl. Raya Trenggalek No. 12', [
            'website' => 'https://pcipnu-trenggalek.or.id',
            'instagram' => '@pcipnutrenggalek',
            'facebook' => 'PC IPNU Trenggalek',
            'youtube' => '@pcipnutrenggalek',
            'tiktok' => '@pcipnutrenggalek',
            'email' => 'sekretariat@pcipnu-trenggalek.or.id',
            'telepon' => '0822-3344-1765',
        ]],
        ['pim-08', 'IPPNU', 'pc', 'PC IPPNU Trenggalek', 'PW IPPNU Jawa Timur', '3503', 'Jl. Raya Trenggalek No. 12', [
            'website' => 'https://pcippnu-trenggalek.or.id',
            'instagram' => '@pcippnutrenggalek',
            'facebook' => 'PC IPPNU Trenggalek',
            'youtube' => '@pcippnutrenggalek',
            'tiktok' => '@pcippnutrenggalek',
            'email' => 'sekretariat@pcippnu-trenggalek.or.id',
            'telepon' => '0822-3344-1766',
        ]],
        ['pim-09', 'IPNU', 'pac', 'PAC IPNU Pogalan', 'PC IPNU Trenggalek', '350302', 'Kantor Kec. Pogalan', []],
        ['pim-10', 'IPPNU', 'pac', 'PAC IPPNU Pogalan', 'PC IPPNU Trenggalek', '350302', 'Kantor Kec. Pogalan', []],
        ['pim-11', 'IPNU', 'pac', 'PAC IPNU Karangan', 'PC IPNU Trenggalek', '350303', 'Kantor Kec. Karangan', []],
        ['pim-12', 'IPPNU', 'pac', 'PAC IPPNU Karangan', 'PC IPPNU Trenggalek', '350303', 'Kantor Kec. Karangan', []],
        ['pim-13', 'IPNU', 'pac', 'PAC IPNU Watulimo', 'PC IPNU Trenggalek', '350304', 'Kantor Kec. Watulimo', []],
        ['pim-14', 'IPPNU', 'pac', 'PAC IPPNU Watulimo', 'PC IPPNU Trenggalek', '350304', 'Kantor Kec. Watulimo', []],
        ['pim-15', 'IPNU', 'pac', 'PAC IPNU Panggul', 'PC IPNU Trenggalek', '350305', 'Kantor Kec. Panggul', []],
        ['pim-16', 'IPPNU', 'pac', 'PAC IPPNU Panggul', 'PC IPPNU Trenggalek', '350305', 'Kantor Kec. Panggul', []],
        ['pim-17', 'IPNU', 'pk', 'PK IPNU SMKN 1 Trenggalek', 'PC IPNU Trenggalek', '3503-PK-SMKN1', 'SMKN 1 Trenggalek', []],
        ['pim-18', 'IPPNU', 'pk', 'PK IPPNU SMAN 1 Trenggalek', 'PC IPPNU Trenggalek', '3503-PK-SMAN1', 'SMAN 1 Trenggalek', []],
        ['pim-19', 'IPNU', 'pk', 'PK IPNU SMAN 1 Trenggalek', 'PC IPNU Trenggalek', '3503-PK-SMAN1', 'SMAN 1 Trenggalek', []],
        ['pim-20', 'IPNU', 'pr', 'PR IPNU Ngantru', 'PAC IPNU Pogalan', '3503022001', 'Balai Desa Ngantru', []],
        ['pim-21', 'IPPNU', 'pr', 'PR IPPNU Ngantru', 'PAC IPPNU Pogalan', '3503022001', 'Balai Desa Ngantru', []],
        ['pim-22', 'IPNU', 'pr', 'PR IPNU Sumbergedong', 'PC IPNU Trenggalek', '3503012001', 'Balai Desa Sumbergedong', []],
        ['pim-23', 'IPPNU', 'pr', 'PR IPPNU Sumbergedong', 'PC IPPNU Trenggalek', '3503012001', 'Balai Desa Sumbergedong', []],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $addressIds = Address::query()->pluck('id', 'code');
        $unitIds = [];

        foreach (self::UNITS as [, $organizationCode, $level, $name, , $addressCode, $secretariat, $channels]) {
            if ($addressCode !== null && ! isset($addressIds[$addressCode])) {
                throw new RuntimeException("Kode alamat {$addressCode} untuk unit {$name} tidak ditemukan.");
            }

            $unit = OrganizationalUnit::query()->updateOrCreate(
                ['organization_code' => $organizationCode, 'legacy_name' => $name],
                [
                    'address_id' => $addressCode === null ? null : $addressIds[$addressCode],
                    'level' => $level,
                    'secretariat_address' => $secretariat,
                    'official_channels' => $channels,
                ],
            );

            $unitIds[$organizationCode.'|'.$name] = $unit->getKey();
        }

        foreach (self::UNITS as [, $organizationCode, , $name, $parentName]) {
            if ($parentName === null) {
                continue;
            }

            $parentKey = $organizationCode.'|'.$parentName;

            if (! isset($unitIds[$parentKey])) {
                throw new RuntimeException("Unit induk {$parentName} untuk {$name} tidak ditemukan.");
            }

            OrganizationalUnit::query()
                ->whereKey($unitIds[$organizationCode.'|'.$name])
                ->update(['parent_id' => $unitIds[$parentKey]]);
        }
    }
}
