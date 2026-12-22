<?php

namespace App\Http\Controllers;

use App\Models\PositionType;
use App\Support\Access;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            $query->where(fn ($builder) => $builder
                ->where('name', 'ilike', '%'.$search.'%')
                ->orWhere('code', 'ilike', '%'.$search.'%'));
        }

        $positions = $query
            ->withCount('memberships')
            ->orderBy('organization_code')
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->paginate(8)
            ->withQueryString();

        return Inertia::render('Dashboard/JenisJabatan', [
            'positions' => $positions->through(fn (PositionType $type): array => [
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
                'used' => $type->memberships_count,
            ]),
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
