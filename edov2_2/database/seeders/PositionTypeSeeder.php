<?php

namespace Database\Seeders;

use App\Models\PositionType;
use Illuminate\Database\Seeder;

class PositionTypeSeeder extends Seeder
{
    /**
     * Jenis jabatan yang diimpor dari Master Data prototipe (`seedJenisJabatan`).
     *
     * Kolom: [organization_code, code, name, category, type, allows multiple, only PR/PK, active, order, default].
     * `allows multiple` mengikuti `jabatanBisaJamak()`: tipe Anggota atau wakil
     * ketua/sekretaris/bendahara. `default` hanya boleh untuk tipe Anggota dan
     * dipakai untuk mengisi jabatan anggota otomatis pada unit PK/PR.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: bool, 6: bool, 7: bool, 8: int, 9: bool}>
     */
    private const POSITION_TYPES = [
        ['IPNU', 'ipnu.ph.ketua', 'Ketua', 'Pengurus Harian', 'Pengurus', false, false, true, 1, false],
        ['IPNU', 'ipnu.ph.ketua_wakil', 'Wakil Ketua', 'Pengurus Harian', 'Pengurus', true, false, true, 2, false],
        ['IPNU', 'ipnu.ph.sekretaris', 'Sekretaris', 'Pengurus Harian', 'Pengurus', false, false, true, 3, false],
        ['IPNU', 'ipnu.ph.sekretaris_wakil', 'Wakil Sekretaris', 'Pengurus Harian', 'Pengurus', true, false, true, 4, false],
        ['IPNU', 'ipnu.ph.bendahara', 'Bendahara', 'Pengurus Harian', 'Pengurus', false, false, true, 5, false],
        ['IPNU', 'ipnu.ph.bendahara_wakil', 'Wakil Bendahara', 'Pengurus Harian', 'Pengurus', true, false, true, 6, false],
        ['IPNU', 'ipnu.departemen.koordinator', 'Koordinator Departemen', 'Departemen', 'Pengurus', false, false, true, 7, false],
        ['IPNU', 'ipnu.lembaga.komandan', 'Komandan Lembaga', 'Lembaga', 'Pengurus', false, false, true, 8, false],
        ['IPNU', 'ipnu.anggota', 'Anggota', 'Anggota', 'Anggota', true, true, true, 99, true],
        ['IPPNU', 'ippnu.ph.ketua', 'Ketua', 'Pengurus Harian', 'Pengurus', false, false, true, 1, false],
        ['IPPNU', 'ippnu.ph.ketua_wakil', 'Wakil Ketua', 'Pengurus Harian', 'Pengurus', true, false, true, 2, false],
        ['IPPNU', 'ippnu.ph.sekretaris', 'Sekretaris', 'Pengurus Harian', 'Pengurus', false, false, true, 3, false],
        ['IPPNU', 'ippnu.ph.sekretaris_wakil', 'Wakil Sekretaris', 'Pengurus Harian', 'Pengurus', true, false, true, 4, false],
        ['IPPNU', 'ippnu.ph.bendahara', 'Bendahara', 'Pengurus Harian', 'Pengurus', false, false, true, 5, false],
        ['IPPNU', 'ippnu.ph.bendahara_wakil', 'Wakil Bendahara', 'Pengurus Harian', 'Pengurus', true, false, true, 6, false],
        ['IPPNU', 'ippnu.departemen.koordinator', 'Koordinator Departemen', 'Departemen', 'Pengurus', false, false, true, 7, false],
        ['IPPNU', 'ippnu.lembaga.komandan', 'Komandan Lembaga', 'Lembaga', 'Pengurus', false, false, true, 8, false],
        ['IPPNU', 'ippnu.anggota', 'Anggota', 'Anggota', 'Anggota', true, true, true, 99, true],
    ];

    /**
     * Jalankan seeder database.
     */
    public function run(): void
    {
        foreach (self::POSITION_TYPES as [$organizationCode, $code, $name, $category, $type, $allowsMultiple, $onlyVillageOrInstitution, $isActive, $sortOrder, $isDefault]) {
            PositionType::query()->updateOrCreate(
                ['organization_code' => $organizationCode, 'code' => $code],
                [
                    'name' => $name,
                    'category' => $category,
                    'type' => $type,
                    'allows_multiple_holders' => $allowsMultiple,
                    'restricted_to_village_or_institution_units' => $onlyVillageOrInstitution,
                    'allowed_levels' => $onlyVillageOrInstitution ? ['pk', 'pr'] : null,
                    'is_active' => $isActive,
                    'sort_order' => $sortOrder,
                    'is_default' => $isDefault,
                ],
            );
        }
    }
}
