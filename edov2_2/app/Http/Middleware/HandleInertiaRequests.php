<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private Access $access) {}

    /**
     * Templat root yang dimuat pada kunjungan halaman pertama.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Menentukan versi aset saat ini.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Definisikan prop yang dibagikan secara bawaan.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn (): ?array => $request->user() instanceof User ? [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'ulid' => $request->user()->ulid,
                ] : null,
            ],
            'context' => fn (): ?array => $this->context($request),
            'hasMemberProfile' => fn (): bool => $request->user() instanceof User && $request->user()->member()->exists(),
        ];
    }

    /**
     * Ringkasan konteks jabatan untuk klien.
     *
     * @return array{
     *     admin: bool,
     *     active_organizational_unit_id: ?string,
     *     active_membership_id: ?string,
     *     units: list<array<string, mixed>>
     * }|null
     */
    private function context(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $units = $this->access
            ->units($user)
            ->map(fn (array $row): array => [
                'id' => $row['unit']->getKey(),
                'name' => $row['unit']->legacy_name,
                'level' => $row['unit']->level,
                'organization_code' => $row['unit']->organization_code,
                'roles' => $row['roles'],
                'capabilities' => $row['capabilities'],
            ])
            ->values()
            ->all();

        return [
            'admin' => $this->access->isAdmin($user),
            'active_organizational_unit_id' => $request->session()->get('active_organizational_unit_id'),
            'active_membership_id' => $request->session()->get('active_membership_id'),
            'units' => $units,
        ];
    }
}
