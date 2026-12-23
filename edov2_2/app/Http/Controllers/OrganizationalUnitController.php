<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\LeadershipApplication;
use App\Models\LeadershipTerm;
use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\LetterNumberSequence;
use App\Models\LetterParty;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\PositionType;
use App\Models\RegisteredLetterNumber;
use App\Models\StoredFile;
use App\Models\TrainingEvent;
use App\Models\TrainingOrganizer;
use App\Support\Access;
use App\Support\AddressTree;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationalUnitController extends Controller
{
    private const LEVEL_BY_ADDRESS = [
        'provinsi' => 'pw',
        'kabupaten' => 'pc',
        'kecamatan' => 'pac',
        'desa' => 'pr',
        'komisariat' => 'pk',
    ];

    /**
     * Daftar pimpinan dengan periode aktif, ketua, sekretaris, dan jumlah pengurus.
     *
     * Filter dan paginasi dijalankan di server.
     */
    public function index(Request $request): Response
    {
        $access = app(Access::class);
        $user = $request->user();
        $query = OrganizationalUnit::query()
            ->active()
            ->with(['address:id,name,parent_id,level', 'parent:id,legacy_name']);

        if (in_array($request->query('org'), ['IPNU', 'IPPNU'], true)) {
            $query->where('organization_code', $request->query('org'));
        }

        $levels = OrganizationalUnit::LEVELS;
        if (in_array($request->query('level'), $levels, true)) {
            $query->where('level', $request->query('level'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('legacy_name', 'ilike', '%'.$search.'%')
                ->orWhereHas('address', fn ($address) => $address->where('name', 'ilike', '%'.$search.'%')));
        }

        if ($request->query('status') === 'aktif') {
            $query->whereHas('leadershipTerms', fn ($term) => $term->where('is_active', true));
        } elseif ($request->query('status') === 'belum') {
            $query->whereDoesntHave('leadershipTerms', fn ($term) => $term->where('is_active', true));
        }

        $units = $query->orderBy('legacy_name')->paginate(8)->withQueryString();

        $termIds = LeadershipTerm::query()
            ->whereIn('organizational_unit_id', $units->pluck('id'))
            ->where('is_active', true)
            ->pluck('id');

        $terms = LeadershipTerm::query()
            ->with(['memberships.positionType:id,name', 'memberships.member:id,name'])
            ->whereIn('id', $termIds)
            ->get()
            ->keyBy('organizational_unit_id');

        return Inertia::render('Dashboard/Pimpinan', [
            'units' => $units->through(fn (OrganizationalUnit $unit): array => [
                'id' => $unit->getKey(),
                'name' => $unit->legacy_name,
                'org' => $unit->organization_code,
                'level' => mb_strtoupper((string) $unit->level),
                'region' => $unit->address?->name,
                'parent' => $unit->parent?->legacy_name,
                'ketua' => $this->leader($terms->get($unit->getKey()), 'Ketua'),
                'sekretaris' => $this->leader($terms->get($unit->getKey()), 'Sekretaris'),
                'members' => $terms->get($unit->getKey())?->memberships->count() ?? 0,
                'status' => $terms->has($unit->getKey()) ? 'Aktif' : 'Belum ada periode',
                'period' => $terms->get($unit->getKey()) === null ? null : [
                    'start' => $terms->get($unit->getKey())?->start_date?->toDateString(),
                    'end' => $terms->get($unit->getKey())?->end_date?->toDateString(),
                ],
                'can_manage' => $access->can($user, $unit, 'unit.manage'),
            ]),
            'addresses' => AddressTree::options(),
            'canManage' => $access->isAdmin($user) || $access->hasAnyCapability($user, 'unit.manage'),
            'filters' => [
                'q' => $search,
                'org' => $request->query('org', 'semua'),
                'level' => $request->query('level', 'semua'),
                'status' => $request->query('status', 'semua'),
            ],
            'stats' => [
                'total' => OrganizationalUnit::query()->active()->count(),
                'ipnu' => OrganizationalUnit::query()->active()->where('organization_code', 'IPNU')->count(),
                'ippnu' => OrganizationalUnit::query()->active()->where('organization_code', 'IPPNU')->count(),
                'pengurus' => $termIds->isEmpty() ? 0 : LeadershipTerm::query()->whereIn('id', $termIds)->withCount('memberships')->get()->sum('memberships_count'),
            ],
        ]);
    }

    /**
     * Tambah pimpinan dari wilayah atau instansi pada tree alamat.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'string', 'max:26', 'exists:addresses,id'],
            'is_komisariat' => ['sometimes', 'boolean'],
            'komisariat_name' => ['nullable', 'string', 'max:120', 'required_if:is_komisariat,true'],
            'organizations' => ['required', 'array', 'min:1'],
            'organizations.*' => ['required', 'string', Rule::in(['IPNU', 'IPPNU'])],
        ]);

        $baseAddress = Address::query()->findOrFail($data['address_id']);
        abort_unless(app(Access::class)->canOnAddress($request->user(), $baseAddress, 'unit.manage'), 403);

        $isKomisariat = $request->boolean('is_komisariat');
        $organizations = array_values(array_unique($data['organizations']));

        DB::transaction(function () use ($baseAddress, $isKomisariat, $organizations, $data): void {
            if ($isKomisariat) {
                if ($baseAddress->level === 'komisariat') {
                    throw ValidationException::withMessages([
                        'address_id' => 'Pilih wilayah induk, bukan alamat komisariat.',
                    ]);
                }

                $name = TextNormalizer::pascal((string) ($data['komisariat_name'] ?? '')) ?? '';

                if ($name === '') {
                    throw ValidationException::withMessages([
                        'komisariat_name' => 'Isi nama instansi komisariat.',
                    ]);
                }

                $address = $this->findOrCreateKomisariatAddress($baseAddress, $name);
                $level = 'pk';
            } else {
                $level = self::LEVEL_BY_ADDRESS[$baseAddress->level] ?? null;

                if ($level === null) {
                    throw ValidationException::withMessages([
                        'address_id' => 'Wilayah yang dipilih tidak dapat dijadikan pimpinan.',
                    ]);
                }

                $address = $baseAddress;
            }

            $duplicates = OrganizationalUnit::query()
                ->where('address_id', $address->getKey())
                ->whereIn('organization_code', $organizations)
                ->orderBy('organization_code')
                ->pluck('organization_code')
                ->all();

            if ($duplicates !== []) {
                throw ValidationException::withMessages([
                    'organizations' => 'Pimpinan '.implode(' dan ', $duplicates).' sudah terdaftar untuk wilayah atau instansi ini.',
                ]);
            }

            $parentIds = [];

            foreach ($organizations as $organization) {
                $parentIds[$organization] = $this->parentUnitId($address, $organization);
            }

            foreach ($organizations as $organization) {
                OrganizationalUnit::query()->create([
                    'address_id' => $address->getKey(),
                    'parent_id' => $parentIds[$organization],
                    'organization_code' => $organization,
                    'level' => $level,
                    'legacy_name' => $this->generatedName($address, $organization, $level),
                    'secretariat_address' => null,
                    'official_channels' => [],
                ]);
            }
        });

        return back();
    }

    /**
     * Detail pimpinan: periode, keanggotaan, dan event yang diselenggarakan.
     */
    public function show(Request $request, string $id): Response
    {
        $unit = OrganizationalUnit::query()->with(['address', 'parent:id,legacy_name'])->find($id);

        abort_if($unit === null, 404);

        $canManage = app(Access::class)->can($request->user(), $unit, 'unit.manage');
        $terms = LeadershipTerm::query()
            ->with(['memberships.positionType:id,name', 'memberships.member:id,name'])
            ->where('organizational_unit_id', $unit->getKey())
            ->orderByDesc('start_date')
            ->get();

        $canApply = $request->session()->get('active_organizational_unit_id') === $unit->id
            && $unit->archived_at === null && app(Access::class)->can($request->user(), $unit, 'letter.manage');
        $applications = $canApply ? LeadershipApplication::query()->where('applicant_id', $unit->id)
            ->whereIn('leadership_term_id', $terms->pluck('id'))->latest('id')->get()->groupBy('leadership_term_id') : collect();

        $requestedTermId = $request->query('periode', $request->query('period'));
        $selectedTerm = is_string($requestedTermId) && $requestedTermId !== ''
            ? $terms->firstWhere('id', $requestedTermId)
            : null;
        $selectedTerm ??= $terms->firstWhere('is_active', true);

        $eligibleGender = Member::genderForBanom($unit->organization_code);
        $members = $canManage && $eligibleGender !== null
            ? Member::query()
                ->active()
                ->where('gender', $eligibleGender)
                ->with('address:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'gender', 'address_id'])
            : collect();
        $numbers = $members->isEmpty()
            ? collect()
            : MemberNumber::query()
                ->active()
                ->whereIn('member_id', $members->pluck('id'))
                ->pluck('number', 'member_id');
        $positions = $canManage
            ? PositionType::query()
                ->where('is_active', true)
                ->where('organization_code', $unit->organization_code)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get([
                    'id',
                    'parent_id',
                    'name',
                    'code',
                    'organization_code',
                    'category',
                    'type',
                    'sort_order',
                    'is_default',
                    'restricted_to_village_or_institution_units',
                    'allowed_levels',
                ])
            : collect();

        $events = TrainingEvent::query()
            ->whereHas('organizationalUnits', fn ($builder) => $builder->where('organizational_units.id', $unit->getKey()))
            ->with('trainingType:id,code,name')
            ->orderByDesc('start_date')
            ->get();

        return Inertia::render('Dashboard/PimpinanDetail', [
            'id' => $unit->getKey(),
            'unit' => [
                'id' => $unit->getKey(),
                'name' => $unit->legacy_name,
                'org' => $unit->organization_code,
                'level' => mb_strtoupper((string) $unit->level),
                'region' => $unit->address?->name,
                'parent' => $unit->parent?->legacy_name,
                'secretariat' => $unit->secretariat_address,
                'logo_url' => $unit->logo_file_id === null
                    ? null
                    : route('pimpinan.logo', $unit).'?v='.$unit->logo_file_id,
                'channels' => $unit->official_channels ?? [],
                'can_manage' => $canManage,
                'selected_term_id' => $selectedTerm?->getKey(),
                'terms' => $terms->map(fn (LeadershipTerm $term): array => [
                    'id' => $term->getKey(),
                    'start' => $term->start_date?->toDateString(),
                    'end' => $term->end_date?->toDateString(),
                    'active' => (bool) $term->is_active,
                    'is_active' => (bool) $term->is_active,
                    'organization_code' => $unit->organization_code,
                    'unit_level' => $unit->level,
                    'term_number' => $term->term_number,
                    'application_start_url' => $canApply ? route('pimpinan.periode.pengajuan', [$unit, $term]) : null,
                    'applications' => $applications->get($term->id, collect())->unique('kind')->map(fn (LeadershipApplication $app): array => [
                        'kind' => $app->kind, 'status' => $app->status, 'url' => route('persuratan.pengajuan.show', $app),
                    ])->values(),
                    'approval_letter_number' => $term->approval_letter_number,
                    'approval_letter_url' => $term->approval_letter_file_id === null
                        ? null
                        : route('pimpinan.periode.letter', [$unit, $term]).'?v='.$term->approval_letter_file_id,
                    'ketua' => $this->leaderFor($term, 'Ketua'),
                    'sekretaris' => $this->leaderFor($term, 'Sekretaris'),
                    'members' => $term->memberships->count(),
                ])->all(),
                'memberships' => $selectedTerm === null
                    ? []
                    : $selectedTerm->memberships->map(fn ($membership): array => [
                        'id' => $membership->getKey(),
                        'term_id' => $selectedTerm->getKey(),
                        'member_id' => $membership->member_id,
                        'position_type_id' => $membership->position_type_id,
                        'period' => $selectedTerm->start_date?->format('Y').'–'.$selectedTerm->end_date?->format('Y'),
                        'member' => $membership->member?->name ?? $membership->historical_name,
                        'position' => $membership->positionType?->name,
                        'status' => $membership->status,
                    ])->values()->all(),
                'options' => [
                    'positions' => $positions->map(fn (PositionType $position): array => [
                        'id' => $position->getKey(),
                        'parent_id' => $position->parent_id,
                        'name' => $position->name,
                        'code' => $position->code,
                        'organization_code' => $position->organization_code,
                        'category' => $position->category,
                        'type' => $position->type,
                        'sort_order' => $position->sort_order,
                        'is_default' => (bool) $position->is_default,
                        'restricted_to_village_or_institution_units' => (bool) $position->restricted_to_village_or_institution_units,
                        'allowed_levels' => $position->effectiveAllowedLevels(),
                    ])->all(),
                    'members' => $members->map(fn (Member $member): array => [
                        'id' => $member->getKey(),
                        'name' => $member->name,
                        'gender' => $member->gender,
                        'description' => implode(' · ', array_filter([
                            ($numbers[$member->getKey()] ?? null) !== null ? 'NIA '.$numbers[$member->getKey()] : null,
                            $member->address?->name,
                        ])),
                    ])->all(),
                ],
                'events' => $events->map(fn (TrainingEvent $event): array => [
                    'id' => $event->getKey(),
                    'code' => $event->trainingType?->code,
                    'name' => $event->trainingType?->name,
                    'start_date' => $event->start_date?->toDateString(),
                    'location' => $event->location,
                ])->all(),
            ],
        ]);
    }

    /**
     * Ubah informasi sekretariat, kanal resmi, dan logo pimpinan.
     */
    public function update(Request $request, OrganizationalUnit $unit): RedirectResponse
    {
        $this->authorizeManage($request, $unit);

        $data = $request->validate([
            'secretariat_address' => ['nullable', 'string', 'max:500'],
            'official_channels' => ['nullable', 'array'],
            'official_channels.website' => ['nullable', 'string', 'max:255', 'url'],
            'official_channels.email' => ['nullable', 'string', 'max:255', 'email'],
            'official_channels.telepon' => ['nullable', 'string', 'max:50'],
            'official_channels.instagram' => ['nullable', 'string', 'max:255'],
            'official_channels.facebook' => ['nullable', 'string', 'max:255'],
            'official_channels.x' => ['nullable', 'string', 'max:255'],
            'official_channels.youtube' => ['nullable', 'string', 'max:255'],
            'official_channels.tiktok' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_logo' => ['sometimes', 'boolean'],
        ]);

        $updates = [];
        $oldLogo = $unit->logo;

        if (array_key_exists('secretariat_address', $data)) {
            $secretariat = trim((string) ($data['secretariat_address'] ?? ''));
            $updates['secretariat_address'] = $secretariat === '' ? null : TextNormalizer::pascal($secretariat);
        }

        if (array_key_exists('official_channels', $data)) {
            $channels = [];
            $officialChannels = (array) ($data['official_channels'] ?? []);

            foreach (['website', 'email', 'telepon', 'instagram', 'facebook', 'x', 'youtube', 'tiktok'] as $key) {
                $value = trim((string) ($officialChannels[$key] ?? ''));

                if ($value === '') {
                    continue;
                }

                $channels[$key] = $key === 'facebook' ? (TextNormalizer::pascal($value) ?? $value) : $value;
            }

            $updates['official_channels'] = $channels;
        }

        if ($request->hasFile('logo')) {
            $upload = $request->file('logo');
            $disk = (string) config('filesystems.attachments_disk', 'local');
            $path = Storage::disk($disk)->putFile('unit-logos/'.$unit->getKey(), $upload);
            $stored = StoredFile::query()->create([
                'uploader_user_id' => $request->user()->getKey(),
                'disk' => $disk,
                'storage_key' => $path,
                'original_name' => $upload->getClientOriginalName(),
                'mime' => $upload->getClientMimeType() ?? 'application/octet-stream',
                'size_bytes' => $upload->getSize() ?? 0,
                'checksum' => hash_file('sha256', $upload->getRealPath()),
                'visibility' => 'private',
            ]);
            $updates['logo_file_id'] = $stored->getKey();
        } elseif ($request->boolean('remove_logo')) {
            $updates['logo_file_id'] = null;
        }

        $unit->update($updates);

        if ($oldLogo !== null && $unit->logo_file_id !== $oldLogo->getKey()) {
            $this->deleteUnusedLogo($oldLogo);
        }

        return back();
    }

    /**
     * Hapus pimpinan yang belum dipakai data lain.
     */
    public function destroy(Request $request, OrganizationalUnit $unit): RedirectResponse
    {
        $this->authorizeManage($request, $unit);

        $used = $unit->leadershipTerms()->exists()
            || $unit->children()->exists()
            || OrganizationalUnitUser::query()->where('organizational_unit_id', $unit->getKey())->exists()
            || TrainingOrganizer::query()->where('organizational_unit_id', $unit->getKey())->exists()
            || Letter::query()->where('draft_organizational_unit_id', $unit->getKey())->exists()
            || LetterArchiveEntry::query()->where('organizational_unit_id', $unit->getKey())->exists()
            || LetterParty::query()->where('organizational_unit_id', $unit->getKey())->exists()
            || LetterNumberSequence::query()->where('organizational_unit_id', $unit->getKey())->exists()
            || RegisteredLetterNumber::query()->where('organizational_unit_id', $unit->getKey())->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'pimpinan' => 'Pimpinan masih dipakai oleh periode, kegiatan, surat, atau penugasan akun lain.',
            ]);
        }

        $logo = $unit->logo;
        $unit->delete();

        if ($logo !== null) {
            $this->deleteUnusedLogo($logo);
        }

        return redirect()->route('pimpinan');
    }

    /**
     * Tampilkan logo pimpinan.
     */
    public function logo(Request $request, OrganizationalUnit $unit): StreamedResponse
    {
        $file = $unit->logo;
        abort_if($file === null, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->response($file->storage_key, $file->original_name, [
            'Content-Type' => $file->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function authorizeManage(Request $request, OrganizationalUnit $unit): void
    {
        abort_unless(app(Access::class)->can($request->user(), $unit, 'unit.manage'), 403);
    }

    private function findOrCreateKomisariatAddress(Address $parent, string $name): Address
    {
        $existing = Address::query()
            ->where('parent_id', $parent->getKey())
            ->where('level', 'komisariat')
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        do {
            $code = $parent->code.'-PK-'.Str::upper(Str::random(4));
        } while (Address::query()->where('code', $code)->exists());

        return Address::query()->create([
            'parent_id' => $parent->getKey(),
            'code' => $code,
            'name' => $name,
            'level' => 'komisariat',
        ]);
    }

    private function parentUnitId(Address $address, string $organization): ?string
    {
        $addressParents = Address::query()->pluck('parent_id', 'id')->all();
        $parentId = $address->parent_id;
        $guard = 0;

        while ($parentId !== null && $guard < 12) {
            $parentUnit = OrganizationalUnit::query()
                ->where('address_id', $parentId)
                ->where('organization_code', $organization)
                ->first();

            if ($parentUnit !== null) {
                return $parentUnit->getKey();
            }

            $parentId = $addressParents[$parentId] ?? null;
            $guard++;
        }

        return null;
    }

    private function generatedName(Address $address, string $organization, string $level): string
    {
        $levelName = strtoupper($level);
        $region = $level === 'pk' ? $address->name : trim(explode(',', $address->name, 2)[0]);

        if ($level !== 'pk') {
            $region = preg_replace('/^(?:kab(?:upaten)?\.?|kec(?:amatan)?\.?|desa|kel(?:urahan)?\.?)\s+/iu', '', $region) ?? $region;
        }

        $raw = trim(sprintf('%s %s %s', $levelName, $organization, trim($region)));

        return TextNormalizer::pascal($raw) ?? $raw;
    }

    private function deleteUnusedLogo(StoredFile $file): void
    {
        if (OrganizationalUnit::query()->where('logo_file_id', $file->getKey())->exists()) {
            return;
        }

        Storage::disk($file->disk)->delete($file->storage_key);
        $file->delete();
    }

    /**
     * Nama ketua/sekretaris pada satu periode.
     */
    private function leaderFor(LeadershipTerm $term, string $position): ?string
    {
        return $term->memberships
            ->firstWhere(fn ($membership): bool => $membership->positionType?->name === $position)
            ?->member?->name;
    }

    /**
     * Nama ketua/sekretaris pada periode aktif.
     */
    private function leader(?LeadershipTerm $term, string $position): ?string
    {
        return $term?->memberships
            ->firstWhere(fn ($membership): bool => $membership->positionType?->name === $position)
            ?->member?->name;
    }
}
