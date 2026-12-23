<?php

namespace App\Support;

use App\Models\Address;

/**
 * Shared address option payload with full path labels.
 */
final class AddressTree
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function options(): array
    {
        $addresses = Address::query()
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'level', 'code']);
        $addressById = $addresses->keyBy('id');
        $labels = [];

        foreach ($addresses as $address) {
            $path = [];
            $node = $address;
            $guard = 0;

            while ($node !== null && $guard < 10) {
                $path[] = $node->name;
                $node = $node->parent_id === null ? null : $addressById->get($node->parent_id);
                $guard++;
            }

            $labels[$address->getKey()] = implode(' · ', array_reverse($path));
        }

        return $addresses
            ->map(fn (Address $address): array => [
                'id' => $address->getKey(),
                'parent_id' => $address->parent_id,
                'code' => $address->code,
                'name' => $address->name,
                'level' => $address->level,
                'label' => $labels[$address->getKey()] ?? $address->name,
            ])
            ->values()
            ->all();
    }
}
