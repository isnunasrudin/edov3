<?php

namespace App\Support;

use App\Models\OrganizationalUnit;

/**
 * Pilihan unit penyelenggara event beserta pasangan banom satu alamat.
 */
final class OrganizerUnits
{
    /**
     * @return list<array{id: string, name: string, address_id: string|null, organization_code: string, level: string}>
     */
    public static function options(): array
    {
        return OrganizationalUnit::query()
            ->active()
            ->orderBy('legacy_name')
            ->get(['id', 'legacy_name', 'address_id', 'organization_code', 'level'])
            ->map(fn (OrganizationalUnit $unit): array => [
                'id' => $unit->getKey(),
                'name' => (string) $unit->legacy_name,
                'address_id' => $unit->address_id,
                'organization_code' => (string) $unit->organization_code,
                'level' => (string) $unit->level,
            ])
            ->values()
            ->all();
    }

    /**
     * Tambahkan banom pasangan dari unit pertama bila alamatnya sama.
     *
     * Hanya dipakai saat daftar penyelenggara masih kosong; hasilnya tetap
     * dapat dilepas atau diubah lewat form edit event.
     *
     * @param  array<int, mixed>  $unitIds
     * @return list<string>
     */
    public static function withCounterpart(array $unitIds): array
    {
        $ids = [];

        foreach ($unitIds as $unitId) {
            $id = trim((string) $unitId);

            if ($id !== '' && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        if ($ids === []) {
            return [];
        }

        $first = OrganizationalUnit::query()->active()->find($ids[0]);

        if ($first === null || $first->address_id === null || ! in_array($first->organization_code, ['IPNU', 'IPPNU'], true)) {
            return $ids;
        }

        $candidates = OrganizationalUnit::query()
            ->active()
            ->where('address_id', $first->address_id)
            ->whereIn('organization_code', ['IPNU', 'IPPNU'])
            ->where('organization_code', '!=', $first->organization_code)
            ->orderBy('legacy_name')
            ->get(['id', 'level']);

        $counterpart = $candidates->firstWhere('level', $first->level) ?? $candidates->first();

        if ($counterpart !== null && ! in_array((string) $counterpart->getKey(), $ids, true)) {
            $ids[] = (string) $counterpart->getKey();
        }

        return $ids;
    }
}
