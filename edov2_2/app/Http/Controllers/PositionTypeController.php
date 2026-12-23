<?php

namespace App\Http\Controllers;

use App\Models\PositionType;
use App\Support\Access;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PositionTypeController extends Controller
{
    /**
     * Master data jenis jabatan dengan filter dan paginasi server.
     */
    public function index(Request $request): Response
    {
        $query = PositionType::query();

        if (in_array($request->query('org'), ['IPNU', 'IPPNU'], true)) {
            $query->where('organization_code', $request->query('org'));
        }

        if (in_array($request->query('type'), PositionType::TYPES, true)) {
            $query->where('type', $request->query('type'));
        }

        if ($request->query('status') === 'aktif') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'nonaktif') {
            $query->where('is_active', false);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(fn ($builder) => $builder
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(code) LIKE ?', [$like]));
        }

        $ordered = clone $query;
        $ordered->withCount('memberships')
            ->orderBy('organization_code')
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name');

        $positions = (clone $ordered)->paginate(8)->withQueryString();
        $allPositions = (clone $ordered)->get();
        $showEmptyCategories = $search === ''
            && ! in_array($request->query('type'), PositionType::TYPES, true)
            && ! in_array($request->query('status'), ['aktif', 'nonaktif'], true);
        $orgFilter = in_array($request->query('org'), ['IPNU', 'IPPNU'], true)
            ? (string) $request->query('org')
            : null;

        return Inertia::render('Dashboard/JenisJabatan', [
            'positions' => $positions->through(fn (PositionType $type): array => $this->positionRow($type)),
            'tree' => $this->buildTree($allPositions, $showEmptyCategories, $orgFilter),
            'filters' => [
                'q' => $search,
                'org' => $request->query('org', 'semua'),
                'type' => $request->query('type', 'semua'),
                'status' => $request->query('status', 'semua'),
            ],
            'stats' => [
                'total' => PositionType::query()->count(),
                'pengurus' => PositionType::query()->where('type', 'Pengurus')->count(),
                'anggota' => PositionType::query()->where('type', 'Anggota')->count(),
                'nonaktif' => PositionType::query()->where('is_active', false)->count(),
            ],
            'canManage' => app(Access::class)->hasAnyCapability($request->user(), 'setting.manage'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function positionRow(PositionType $type): array
    {
        return [
            'id' => $type->getKey(),
            'org' => $type->organization_code,
            'code' => $type->code,
            'name' => $type->name,
            'category' => $type->category,
            'type' => $type->type,
            'active' => (bool) $type->is_active,
            'default' => (bool) $type->is_default,
            'multiple' => (bool) $type->allows_multiple_holders,
            'restricted' => (bool) $type->restricted_to_village_or_institution_units,
            'order' => $type->sort_order,
            'used' => (int) ($type->memberships_count ?? 0),
        ];
    }

    /**
     * Susun jenis jabatan menjadi pohon banom -> kategori -> jabatan.
     *
     * @param  Collection<int, PositionType>  $positions
     * @return list<array<string, mixed>>
     */
    private function buildTree($positions, bool $showEmptyCategories, ?string $orgFilter = null): array
    {
        $tree = [];
        $organizations = $orgFilter === null ? ['IPNU', 'IPPNU'] : [$orgFilter];

        foreach ($organizations as $org) {
            $orgPositions = $positions->where('organization_code', $org);

            if ($orgPositions->isEmpty() && ! $showEmptyCategories) {
                continue;
            }

            $categories = [];
            $unknownCategories = $orgPositions
                ->pluck('category')
                ->filter(fn ($category): bool => ! in_array($category, PositionType::CATEGORIES, true))
                ->unique()
                ->values()
                ->all();

            foreach ([...PositionType::CATEGORIES, ...$unknownCategories] as $category) {
                $rows = $orgPositions
                    ->where('category', $category)
                    ->sortBy(fn (PositionType $type): string => sprintf(
                        '%s-%s-%s',
                        $type->is_default ? '1' : '0',
                        str_pad((string) $type->sort_order, 3, '0', STR_PAD_LEFT),
                        mb_strtolower((string) $type->name),
                    ))
                    ->values();

                if ($rows->isEmpty() && ! $showEmptyCategories) {
                    continue;
                }

                $categories[] = [
                    'id' => 'kategori:'.$org.':'.$category,
                    'type' => 'category',
                    'name' => $category,
                    'organization_code' => $org,
                    'count' => $rows->count(),
                    'children' => $rows->map(fn (PositionType $type): array => $this->positionRow($type))->all(),
                ];
            }

            $tree[] = [
                'id' => 'banom:'.$org,
                'type' => 'banom',
                'name' => $org,
                'organization_code' => $org,
                'count' => $orgPositions->count(),
                'children' => $categories,
            ];
        }

        return $tree;
    }

    /**
     * Tambah jenis jabatan.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        PositionType::query()->create($data);

        return back();
    }

    /**
     * Ubah jenis jabatan.
     */
    public function update(Request $request, PositionType $positionType): RedirectResponse
    {
        $data = $this->validated($request, $positionType);

        if ($positionType->is_default && (! $data['is_default'] || ! $data['is_active'])) {
            throw ValidationException::withMessages([
                'is_default' => 'Jabatan bawaan tidak dapat dinonaktifkan atau dilepas status bawaannya.',
            ]);
        }

        $positionType->update($data);

        return back();
    }

    /**
     * Hapus jenis jabatan yang belum dipakai.
     */
    public function destroy(PositionType $positionType): RedirectResponse
    {
        if ($positionType->is_default || $positionType->memberships()->exists()) {
            throw ValidationException::withMessages([
                'position' => 'Jabatan bawaan atau yang sudah dipakai tidak dapat dihapus.',
            ]);
        }

        $positionType->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PositionType $positionType = null): array
    {
        $data = $request->validate([
            'organization_code' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'code' => [
                'required', 'string', 'max:100',
                Rule::unique(PositionType::class)->where('organization_code', $request->input('organization_code'))->ignore($positionType?->getKey()),
            ],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(PositionType::CATEGORIES)],
            'type' => ['required', Rule::in(PositionType::TYPES)],
            'allows_multiple_holders' => ['boolean'],
            'restricted_to_village_or_institution_units' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_default' => ['boolean'],
        ]);

        if (($data['is_default'] ?? false) && $data['type'] !== 'Anggota') {
            throw ValidationException::withMessages(['is_default' => 'Hanya jabatan tipe Anggota yang boleh menjadi bawaan.']);
        }

        return [
            'organization_code' => $data['organization_code'],
            'code' => $data['code'],
            'name' => TextNormalizer::pascal($data['name']) ?? '',
            'category' => $data['category'],
            'type' => $data['type'],
            'allows_multiple_holders' => (bool) ($data['allows_multiple_holders'] ?? false),
            'restricted_to_village_or_institution_units' => (bool) ($data['restricted_to_village_or_institution_units'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) $data['sort_order'],
            'is_default' => (bool) ($data['is_default'] ?? false),
        ];
    }
}
