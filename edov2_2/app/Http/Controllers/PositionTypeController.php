<?php

namespace App\Http\Controllers;

use App\Models\OrganizationalUnit;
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
            'parentOptions' => $this->parentOptions(),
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
            'parent_id' => $type->parent_id,
            'org' => $type->organization_code,
            'code' => $type->code,
            'name' => $type->name,
            'category' => $type->category,
            'type' => $type->type,
            'active' => (bool) $type->is_active,
            'default' => (bool) $type->is_default,
            'multiple' => (bool) $type->allows_multiple_holders,
            'restricted' => (bool) $type->restricted_to_village_or_institution_units,
            'allowed_levels' => $type->effectiveAllowedLevels(),
            'own_allowed_levels' => $type->ownAllowedLevels() ?? [],
            'order' => $type->sort_order,
            'used' => (int) ($type->memberships_count ?? 0),
        ];
    }

    private function positionSortKey(PositionType $type): string
    {
        return sprintf(
            '%s-%s-%s',
            $type->is_default ? '1' : '0',
            str_pad((string) $type->sort_order, 3, '0', STR_PAD_LEFT),
            mb_strtolower((string) $type->name),
        );
    }

    /**
     * Opsi induk jabatan untuk pemilih hierarki di form.
     *
     * @return list<array<string, mixed>>
     */
    private function parentOptions(): array
    {
        return PositionType::query()
            ->orderBy('organization_code')
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'organization_code', 'code', 'name', 'category', 'type', 'restricted_to_village_or_institution_units', 'allowed_levels'])
            ->map(fn (PositionType $type): array => [
                'id' => $type->getKey(),
                'parent_id' => $type->parent_id,
                'organization_code' => $type->organization_code,
                'code' => $type->code,
                'name' => $type->name,
                'category' => $type->category,
                'allowed_levels' => $type->effectiveAllowedLevels(),
            ])
            ->values()
            ->all();
    }

    /**
     * Susun jenis jabatan menjadi pohon banom -> kategori -> jabatan bertingkat.
     *
     * @param  Collection<int, PositionType>  $positions
     * @return list<array<string, mixed>>
     */
    private function buildTree($positions, bool $showEmptyCategories, ?string $orgFilter = null): array
    {
        $tree = [];
        $organizations = $orgFilter === null ? ['IPNU', 'IPPNU'] : [$orgFilter];

        foreach ($organizations as $org) {
            $orgPositions = $positions->where('organization_code', $org)->values();

            if ($orgPositions->isEmpty() && ! $showEmptyCategories) {
                continue;
            }

            $byId = $orgPositions->keyBy(fn (PositionType $type): string => (string) $type->getKey());
            $childrenByParent = [];

            foreach ($orgPositions as $position) {
                $parentId = $position->parent_id !== null ? (string) $position->parent_id : null;

                if ($parentId === null || $parentId === (string) $position->getKey() || ! $byId->has($parentId)) {
                    continue;
                }

                $childrenByParent[$parentId][] = $position;
            }

            $buildNode = function (PositionType $position, array $visited) use (&$buildNode, $childrenByParent): array {
                $id = (string) $position->getKey();
                $visited[$id] = true;
                $children = [];

                $childRows = collect($childrenByParent[$id] ?? [])
                    ->sortBy(fn (PositionType $child): string => $this->positionSortKey($child))
                    ->values();

                foreach ($childRows as $child) {
                    if (isset($visited[(string) $child->getKey()])) {
                        continue;
                    }

                    $children[] = $buildNode($child, $visited);
                }

                $row = $this->positionRow($position);
                $row['children'] = $children;

                return $row;
            };

            $categories = [];
            $unknownCategories = $orgPositions
                ->pluck('category')
                ->filter(fn ($category): bool => ! in_array($category, PositionType::CATEGORIES, true))
                ->unique()
                ->values()
                ->all();

            foreach ([...PositionType::CATEGORIES, ...$unknownCategories] as $category) {
                $categoryPositions = $orgPositions->where('category', $category);
                $roots = $categoryPositions
                    ->filter(function (PositionType $position) use ($byId): bool {
                        $parentId = $position->parent_id !== null ? (string) $position->parent_id : null;

                        return $parentId === null
                            || $parentId === (string) $position->getKey()
                            || ! $byId->has($parentId);
                    })
                    ->sortBy(fn (PositionType $type): string => $this->positionSortKey($type))
                    ->values();

                if ($roots->isEmpty() && ! $showEmptyCategories) {
                    continue;
                }

                $categories[] = [
                    'id' => 'kategori:'.$org.':'.$category,
                    'type' => 'category',
                    'name' => $category,
                    'organization_code' => $org,
                    'count' => $categoryPositions->count(),
                    'children' => $roots->map(fn (PositionType $type): array => $buildNode($type, []))->all(),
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
        $hasChildren = PositionType::query()->where('parent_id', $positionType->getKey())->exists();

        if ($positionType->is_default || $positionType->memberships()->exists() || $hasChildren) {
            throw ValidationException::withMessages([
                'position' => 'Jabatan bawaan, sudah dipakai, atau masih memiliki sub-jabatan tidak dapat dihapus.',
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
        if (! $request->exists('allowed_levels') && $request->exists('levels')) {
            $request->merge(['allowed_levels' => $request->input('levels')]);
        }

        if ($request->exists('allowed_levels') && is_array($request->input('allowed_levels'))) {
            $request->merge([
                'allowed_levels' => array_values(array_map(
                    fn (mixed $level): string => strtolower(trim((string) $level)),
                    $request->input('allowed_levels'),
                )),
            ]);
        }

        $data = $request->validate([
            'organization_code' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'parent_id' => ['nullable', 'string', 'max:26', 'exists:position_types,id'],
            'code' => [
                'required', 'string', 'max:100',
                Rule::unique(PositionType::class)->where('organization_code', $request->input('organization_code'))->ignore($positionType?->getKey()),
            ],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(PositionType::CATEGORIES)],
            'type' => ['required', Rule::in(PositionType::TYPES)],
            'allows_multiple_holders' => ['boolean'],
            'restricted_to_village_or_institution_units' => ['boolean'],
            'allowed_levels' => ['sometimes', 'array'],
            'allowed_levels.*' => ['string', Rule::in(OrganizationalUnit::LEVELS)],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_default' => ['boolean'],
        ]);

        if (($data['is_default'] ?? false) && $data['type'] !== 'Anggota') {
            throw ValidationException::withMessages(['is_default' => 'Hanya jabatan tipe Anggota yang boleh menjadi bawaan.']);
        }

        $parentId = $data['parent_id'] ?? null;
        $parent = null;

        if ($parentId !== null) {
            if ($positionType !== null && $parentId === $positionType->getKey()) {
                throw ValidationException::withMessages(['parent_id' => 'Jabatan tidak boleh menjadi induk dirinya sendiri.']);
            }

            $parent = PositionType::query()->find($parentId);

            if ($parent !== null && $parent->organization_code !== $data['organization_code']) {
                throw ValidationException::withMessages(['parent_id' => 'Induk jabatan harus berasal dari banom yang sama.']);
            }

            if ($parent !== null && $positionType !== null) {
                $cursor = $parent;
                $guard = 0;

                while ($cursor !== null && $guard < 100) {
                    if ($cursor->getKey() === $positionType->getKey()) {
                        throw ValidationException::withMessages(['parent_id' => 'Induk jabatan tidak boleh berupa turunan dari jabatan ini.']);
                    }

                    $cursor = $cursor->parent_id !== null ? PositionType::query()->find($cursor->parent_id) : null;
                    $guard++;
                }
            }
        }

        if (array_key_exists('allowed_levels', $data)) {
            $allowedLevels = array_values(array_unique(array_map(
                fn (mixed $level): string => strtolower((string) $level),
                (array) ($data['allowed_levels'] ?? []),
            )));
        } elseif (array_key_exists('restricted_to_village_or_institution_units', $data)) {
            $allowedLevels = $data['restricted_to_village_or_institution_units'] ? ['pk', 'pr'] : [];
        } else {
            $allowedLevels = array_values(array_unique(array_map(
                fn (mixed $level): string => strtolower((string) $level),
                (array) ($positionType?->allowed_levels ?? []),
            )));
        }

        if ($parent !== null && $allowedLevels !== []) {
            $parentSet = $parent->allowedLevelSet();

            if ($parentSet !== null && array_diff($allowedLevels, $parentSet) !== []) {
                throw ValidationException::withMessages([
                    'allowed_levels' => 'Level jabatan turunan harus mengikuti atau lebih sempit dari induknya.',
                ]);
            }
        }

        $ownSet = $allowedLevels === [] ? null : $allowedLevels;
        $parentSet = $parent?->allowedLevelSet();
        $effectiveSet = $ownSet === null
            ? $parentSet
            : ($parentSet === null ? $ownSet : array_values(array_intersect($ownSet, $parentSet)));

        if ($positionType !== null && $effectiveSet !== null) {
            $queue = [[$positionType->getKey(), $effectiveSet]];
            $visited = [];

            while ($queue !== []) {
                [$nodeId, $nodeSet] = array_shift($queue);

                if (isset($visited[$nodeId])) {
                    continue;
                }

                $visited[$nodeId] = true;

                foreach (PositionType::query()->where('parent_id', $nodeId)->get() as $child) {
                    $childOwn = $child->ownAllowedLevels();

                    if ($childOwn !== null && $nodeSet !== null) {
                        if (array_diff($childOwn, $nodeSet) !== []) {
                            throw ValidationException::withMessages([
                                'allowed_levels' => 'Level sub-jabatan “'.$child->name.'” tidak sesuai dengan induknya.',
                            ]);
                        }

                        $childSet = array_values(array_intersect($childOwn, $nodeSet));
                    } else {
                        $childSet = $childOwn ?? $nodeSet;
                    }

                    $queue[] = [$child->getKey(), $childSet];
                }
            }
        }

        return [
            'organization_code' => $data['organization_code'],
            'parent_id' => $parentId,
            'code' => $data['code'],
            'name' => TextNormalizer::pascal($data['name']) ?? '',
            'category' => $data['category'],
            'type' => $data['type'],
            'allows_multiple_holders' => (bool) ($data['allows_multiple_holders'] ?? false),
            'restricted_to_village_or_institution_units' => $allowedLevels === ['pk', 'pr'],
            'allowed_levels' => $allowedLevels === [] ? null : $allowedLevels,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) $data['sort_order'],
            'is_default' => (bool) ($data['is_default'] ?? false),
        ];
    }
}
