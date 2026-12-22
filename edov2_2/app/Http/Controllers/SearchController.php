<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\Member;
use App\Models\OrganizationalUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Pencarian global dashboard: anggota, surat, dan pimpinan.
     */
    public function index(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $members = Member::query()
            ->active()
            ->where(function ($query) use ($like): void {
                $query->where('name', 'ilike', $like)
                    ->orWhereHas('numbers', fn ($numbers) => $numbers->where('number', 'ilike', $like));
            })
            ->orderBy('name')
            ->limit(4)
            ->get(['id', 'name', 'gender']);

        $letters = Letter::query()
            ->where(function ($query) use ($like): void {
                $query->where('subject', 'ilike', $like)
                    ->orWhere('full_number', 'ilike', $like);
            })
            ->orderByDesc('issued_at')
            ->limit(4)
            ->get(['id', 'subject', 'full_number', 'status', 'issued_at']);

        $units = OrganizationalUnit::query()
            ->active()
            ->where('legacy_name', 'ilike', $like)
            ->orderBy('legacy_name')
            ->limit(4)
            ->get(['id', 'legacy_name', 'level', 'organization_code']);

        $items = [
            ...$members->map(fn (Member $member): array => [
                'route' => '/dashboard/anggota',
                'params' => ['q' => $member->name],
                'icon' => 'ph-user',
                'type' => 'Anggota · '.(Member::banomForGender($member->gender) ?? 'IPNU'),
                'title' => $member->name,
                'meta' => 'Buka profil anggota',
            ])->all(),
            ...$letters->map(fn (Letter $letter): array => [
                'route' => '/dashboard/persuratan',
                'params' => ['q' => $letter->full_number ?? $letter->subject],
                'icon' => $letter->status === 'ISSUED' ? 'ph-file-text' : 'ph-pencil-simple',
                'type' => $letter->status === 'ISSUED' ? 'Surat terbit' : 'Draf surat',
                'title' => $letter->subject ?? 'Tanpa perihal',
                'meta' => $letter->full_number ?? 'Belum bernomor',
            ])->all(),
            ...$units->map(fn (OrganizationalUnit $unit): array => [
                'route' => '/dashboard/pimpinan',
                'params' => ['q' => $unit->legacy_name],
                'icon' => 'ph-buildings',
                'type' => 'Pimpinan · '.$unit->organization_code,
                'title' => $unit->legacy_name,
                'meta' => mb_strtoupper((string) $unit->level),
            ])->all(),
        ];

        return response()->json(['items' => array_slice($items, 0, 8)]);
    }
}
