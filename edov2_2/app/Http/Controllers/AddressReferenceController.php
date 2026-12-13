<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AddressReferenceController extends Controller
{
    private const SEARCH_LIMIT = 50;

    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->validate([
            'parentId' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        // Satu fixture memasok endpoint baca sekaligus relasi prototipe frontend.
        $rows = File::json(resource_path('data/alamat.json'), JSON_THROW_ON_ERROR);
        usort($rows, fn (array $a, array $b): int => strcmp($a['kode'], $b['kode']));

        $childCounts = [];
        foreach ($rows as $row) {
            if ($row['parentId'] !== null) {
                $childCounts[$row['parentId']] = ($childCounts[$row['parentId']] ?? 0) + 1;
            }
        }

        $byId = [];
        foreach ($rows as $row) {
            $byId[$row['id']] = $row + ['childCount' => $childCounts[$row['id']] ?? 0];
        }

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
