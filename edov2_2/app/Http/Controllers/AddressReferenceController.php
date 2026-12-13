<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressReferenceController extends Controller
{
    private const SEARCH_LIMIT = 50;

    /**
     * Referensi wilayah dari database untuk pemilih alamat.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->validate([
            'parentId' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $rows = Address::query()->get(['id', 'parent_id', 'code', 'name', 'level']);

        $childCounts = [];
        foreach ($rows as $row) {
            if ($row->parent_id !== null) {
                $childCounts[$row->parent_id] = ($childCounts[$row->parent_id] ?? 0) + 1;
            }
        }

        $byId = [];
        foreach ($rows as $row) {
            $byId[$row->id] = [
                'id' => $row->getKey(),
                'parentId' => $row->parent_id,
                'kode' => $row->code,
                'tingkat' => $row->level,
                'nama' => $row->name,
                'childCount' => $childCounts[$row->getKey()] ?? 0,
            ];
        }
        uasort($byId, fn (array $a, array $b): int => strcmp($a['kode'], $b['kode']));

        $term = trim($input['q'] ?? '');
        if ($term !== '') {
            return $this->search($byId, $term);
        }

        $parentId = $input['parentId'] ?? null;
        abort_if($parentId !== null && ! isset($byId[$parentId]), 404);

        return response()->json([
            'data' => array_values(array_filter($byId, fn (array $row): bool => $row['parentId'] === $parentId)),
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $byId
     */
    private function search(array $byId, string $term): JsonResponse
    {
        $matches = [];
        $paths = [];
        $truncated = false;

        foreach ($byId as $id => $row) {
            if (mb_stripos($row['nama'].' '.$row['kode'], $term) === false) {
                continue;
            }
            if (count($matches) === self::SEARCH_LIMIT) {
                $truncated = true;
                break;
            }

            $matches[] = $id;
            for ($node = $row; $node !== null && ! isset($paths[$node['id']]); $node = $byId[$node['parentId'] ?? ''] ?? null) {
                $paths[$node['id']] = $node;
            }
        }

        return response()->json(['data' => array_values($paths), 'matchIds' => $matches, 'truncated' => $truncated]);
    }
}
