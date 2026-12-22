<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Member;
use App\Models\OrganizationalUnit;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    /**
     * Halaman pohon alamat + statistik per tingkat.
     */
    public function index(Request $request): Response
    {
        $counts = Address::query()
            ->selectRaw('level, count(*) as total')
            ->groupBy('level')
            ->pluck('total', 'level');

        return Inertia::render('Dashboard/Alamat', [
            'stats' => [
                'total' => Address::query()->count(),
                'provinsi' => (int) ($counts['provinsi'] ?? 0),
                'kabupaten' => (int) ($counts['kabupaten'] ?? 0),
                'kecamatan' => (int) ($counts['kecamatan'] ?? 0),
                'desa' => (int) ($counts['desa'] ?? 0),
            ],
        ]);
    }

    /**
     * Tambah wilayah.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Address::query()->create($data);

        return back();
    }

    /**
     * Ubah wilayah.
     */
    public function update(Request $request, Address $address): RedirectResponse
    {
        $data = $this->validated($request, $address);

        if ($data['level'] !== $address->level) {
            throw ValidationException::withMessages([
                'tingkat' => 'Tingkat alamat tidak dapat diubah; buat wilayah baru bila perlu.',
            ]);
        }

        $address->update($data);

        return back();
    }

    /**
     * Hapus wilayah yang belum punya turunan dan belum dipakai.
     */
    public function destroy(Address $address): RedirectResponse
    {
        $used = Member::query()->where('address_id', $address->getKey())->exists()
            || OrganizationalUnit::query()->where('address_id', $address->getKey())->exists()
            || Address::query()->where('parent_id', $address->getKey())->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'address' => 'Alamat yang masih dipakai atau memiliki turunan tidak dapat dihapus.',
            ]);
        }

        $address->delete();

        return back();
    }

    /**
     * @return array{parent_id: string|null, code: string, name: string, level: string}
     */
    private function validated(Request $request, ?Address $address = null): array
    {
        $data = $request->validate([
            'parentId' => ['nullable', 'string', 'max:120', 'exists:addresses,id'],
            'kode' => ['required', 'string', 'max:120', Rule::unique(Address::class, 'code')->ignore($address?->getKey())],
            'nama' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', Rule::in(Address::LEVELS)],
        ]);

        $parentId = $data['parentId'] ?? null;

        $name = TextNormalizer::pascal($data['nama']) ?? '';

        $duplicate = Address::query()
            ->where('parent_id', $parentId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($address !== null, fn ($query) => $query->whereKeyNot($address->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['nama' => 'Nama wilayah sudah ada pada induk ini.']);
        }

        return [
            'parent_id' => $parentId,
            'code' => trim($data['kode']),
            'name' => $name,
            'level' => $data['tingkat'],
        ];
    }
}
