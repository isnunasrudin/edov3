<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\LetterIndexCode;
use App\Models\LetterTemplate;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use App\Models\StoredFile;
use App\Support\Access;
use App\Support\LetterNumbering;
use App\Support\LetterRevision;
use App\Support\TextNormalizer;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LetterArchiveController extends Controller
{
    /**
     * List correspondence in the selected archive scope.
     */
    public function index(Request $request): Response
    {
        return $this->render($request, $request->query('jenis') === 'keluar' ? 'OUTGOING' : 'INCOMING');
    }

    /**
     * Daftar surat masuk.
     */
    public function incoming(Request $request): Response
    {
        return $this->render($request, 'INCOMING');
    }

    /**
     * Daftar surat keluar.
     */
    public function outgoing(Request $request): Response
    {
        return $this->render($request, 'OUTGOING');
    }

    public function create(Request $request, string $jenis): Response
    {
        $units = $this->visibleUnits($request)->where('can_manage', true)->values();

        return Inertia::render('Dashboard/PersuratanCatat', [
            'jenis' => $jenis,
            'units' => $units,
            'activeUnitId' => $request->session()->get('active_organizational_unit_id'),
            'partyUnits' => fn () => OrganizationalUnit::query()->active()->with('address:id,name')
                ->orderBy('legacy_name')->orderBy('id')->get(['id', 'legacy_name', 'level', 'organization_code', 'address_id'])
                ->map(fn (OrganizationalUnit $unit): array => ['id' => $unit->getKey(), 'name' => $this->unitName($unit)]),
            'indexCodes' => $this->activeIndexCodes(),
            'storeUrl' => route('persuratan.arsip.store'),
        ]);
    }

    public function previewNumber(Request $request, LetterNumbering $numbering): JsonResponse
    {
        $data = $request->validate([
            'organizational_unit_id' => ['required', 'string', 'max:26'],
            'letter_index_code_id' => ['required', 'string', 'max:26'],
            'joint_partner_id' => ['nullable', 'string', 'max:26'],
            'letter_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $unit = OrganizationalUnit::query()->active()->findOrFail($data['organizational_unit_id']);
        abort_unless(app(Access::class)->can($request->user(), $unit, 'letter.manage'), 403);

        $result = $this->automaticNumber($request, $numbering, $data, $unit);

        return response()->json(['number' => $result['number']])->header('Cache-Control', 'no-store');
    }

    private function automaticNumber(Request $request, LetterNumbering $numbering, array $data, OrganizationalUnit $unit, bool $allocate = false): array
    {
        $code = LetterIndexCode::query()->where('is_active', true)->find($data['letter_index_code_id']);
        if ($code === null) {
            throw ValidationException::withMessages(['letter_index_code_id' => 'Pilih kode indeks yang masih aktif.']);
        }

        $partner = null;
        if ($code->scope === 'JOINT') {
            $partner = OrganizationalUnit::query()->active()->find($data['joint_partner_id'] ?? null);
            if ($partner === null) {
                throw ValidationException::withMessages(['joint_partner_id' => 'Pilih penerbit pasangan untuk Surat Bersama.']);
            }
            abort_unless(app(Access::class)->can($request->user(), $partner, 'letter.manage'), 403);
        }

        try {
            $result = $allocate
                ? $numbering->allocate($unit, $code, $data['letter_date'], jointPartner: $partner)
                : $numbering->preview($unit, $code, $data['letter_date'], jointPartner: $partner);

            return $result + ['code' => $code, 'partner' => $partner];
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['number' => $exception->getMessage()]);
        }
    }

    /**
     * Catat surat masuk atau keluar ke arsip pimpinan.
     */
    public function store(Request $request, LetterNumbering $numbering): RedirectResponse
    {
        $automatic = $request->input('number_mode') === 'AUTO';
        $data = $request->validate([
            'direction' => ['required', Rule::in(LetterArchiveEntry::DIRECTIONS)],
            'organizational_unit_id' => ['required', 'string', 'max:26', 'exists:organizational_units,id'],
            'senders' => ['required_if:direction,INCOMING', 'array', 'list', 'max:50'],
            'recipients' => ['required_if:direction,OUTGOING', 'array', 'list', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date_format:Y-m-d'],
            'sent_or_received_date' => ['required', 'date_format:Y-m-d'],
            'number' => ['required', 'string', 'max:160'],
            'number_mode' => ['nullable', Rule::in($request->input('direction') === 'OUTGOING' ? ['MANUAL', 'AUTO'] : ['MANUAL'])],
            'joint_partner_id' => ['nullable', 'string', 'max:26'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'letter_index_code_id' => [Rule::requiredIf($automatic), 'nullable', 'string', 'max:26', 'exists:letter_index_codes,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->partyRules('senders'),
            ...$this->partyRules('recipients'),
        ]);

        $access = app(Access::class);
        $user = $request->user();
        $unit = OrganizationalUnit::query()->active()->findOrFail($data['organizational_unit_id']);

        abort_unless($access->can($user, $unit, 'letter.manage'), 403);

        $direction = $data['direction'];
        $data['subject'] = TextNormalizer::pascal($data['subject']) ?? '';
        $ownerRole = $direction === 'OUTGOING' ? 'SENDER' : 'RECIPIENT';
        $parties = $this->archiveParties($data, $unit, $ownerRole);
        $indexCode = isset($data['letter_index_code_id']) ? LetterIndexCode::find($data['letter_index_code_id']) : null;
        $diskName = (string) config('filesystems.attachments_disk', 'local');
        $disk = Storage::disk($diskName);
        $path = null;

        try {
            DB::transaction(function () use ($request, $numbering, $automatic, $data, $unit, $user, $direction, $parties, $indexCode, $disk, $diskName, &$path): void {
                $result = $automatic ? $this->automaticNumber($request, $numbering, $data, $unit, allocate: true) : null;
                if ($automatic && $result['number'] !== $data['number']) {
                    throw ValidationException::withMessages(['number' => 'Nomor usulan sudah berubah. Hitung ulang dan cocokkan dengan PDF sebelum menyimpan.']);
                }
                if ($automatic) {
                    $indexCode = $result['code'];
                    $partner = $result['partner'];
                    if ($partner !== null && ! collect($parties)->contains(fn (array $party): bool => $party['party_role'] === 'SENDER' && $party['organizational_unit_id'] === $partner->getKey())) {
                        $parties[] = ['organizational_unit_id' => $partner->getKey(), 'party_role' => 'SENDER', 'name_snapshot' => $this->unitName($partner)];
                    }
                }

                $letter = Letter::query()->create([
                    'created_by_user_id' => $user->getKey(),
                    'status' => 'ISSUED',
                    'subject' => $data['subject'],
                    'letter_date' => $data['letter_date'],
                    'number_source' => $automatic ? 'AUTO' : 'MANUAL',
                    'full_number' => $data['number'],
                    'index_code_id' => $indexCode?->getKey(),
                    'index_code_snapshot' => $indexCode?->only(['code', 'name', 'scope', 'category']),
                    'issued_at' => now(),
                ]);
                $letter->parties()->createMany($parties);
                $letter->archiveEntries()->create([
                    'organizational_unit_id' => $unit->getKey(),
                    'direction' => $direction,
                    'sent_or_received_date' => $data['sent_or_received_date'],
                    'status' => 'ISSUED',
                    'notes' => $data['notes'] ?? null,
                ]);
                $letter->fillPartyMailboxes($data['sent_or_received_date']);

                // Nomor Surat Masuk berasal dari penerbit, bukan seri atau nomor lokal penerima.
                $allocations = $result['allocations'] ?? [];
                foreach ($allocations as $allocation) {
                    $letter->numberAllocations()->create([
                        'number_sequence_id' => $allocation['sequence_id'],
                        'numbering_rule_id' => $result['rule']->getKey(),
                        'sequence_number' => $allocation['sequence_number'],
                        'full_number_snapshot' => $data['number'],
                    ]);
                }
                $registerUnits = $automatic ? array_column($allocations, 'organizational_unit_id') : ($direction === 'OUTGOING' ? [$unit->getKey()] : []);
                foreach ($registerUnits as $unitId) {
                    try {
                        RegisteredLetterNumber::query()->create([
                            'letter_id' => $letter->getKey(),
                            'organizational_unit_id' => $unitId,
                            'direction' => $direction,
                            'normalized_number' => Str::of($data['number'])->lower()->squish()->value(),
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        throw ValidationException::withMessages(['number' => 'Nomor surat ini sudah dipakai oleh pimpinan pencatat.']);
                    }
                }

                $upload = $data['file'];
                $path = $disk->putFile('letters/'.$letter->getKey(), $upload, 'private');
                if ($path === false) {
                    throw ValidationException::withMessages(['file' => 'PDF tidak dapat disimpan. Coba unggah kembali.']);
                }

                $file = StoredFile::query()->create([
                    'uploader_user_id' => $user->getKey(),
                    'disk' => $diskName,
                    'storage_key' => $path,
                    'original_name' => $upload->getClientOriginalName(),
                    'mime' => 'application/pdf',
                    'size_bytes' => $upload->getSize(),
                    'checksum' => hash_file('sha256', $upload->getRealPath()),
                    'visibility' => 'private',
                ]);
                $letter->attachments()->create([
                    'file_id' => $file->getKey(),
                    'role' => $direction === 'OUTGOING' ? 'FINAL_PDF' : 'SCAN',
                ]);
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                $disk->delete($path);
            }

            throw $exception;
        }

        return redirect()->route($direction === 'OUTGOING' ? 'persuratan.keluar' : 'persuratan.masuk')
            ->with('status', 'Surat dicatat: '.$data['number'].'.');
    }

    private function partyRules(string $field): array
    {
        return [
            "$field.*" => ['required', 'array:organizational_unit_id,name'],
            "$field.*.organizational_unit_id" => ['nullable', 'required_without:'.$field.'.*.name', 'prohibits:'.$field.'.*.name', 'string', 'max:26'],
            "$field.*.name" => ['nullable', 'string', 'max:255'],
        ];
    }

    private function archiveParties(array $data, ?OrganizationalUnit $owner = null, ?string $ownerRole = null): array
    {
        $units = OrganizationalUnit::query()->active()
            ->whereKey(collect([...($data['senders'] ?? []), ...($data['recipients'] ?? [])])->pluck('organizational_unit_id')->filter()->unique()->values()->all())
            ->with('address:id,name')->get()->keyBy('id');
        $parties = $owner === null ? [] : [[
            'organizational_unit_id' => $owner->getKey(),
            'party_role' => $ownerRole,
            'name_snapshot' => $this->unitName($owner),
        ]];

        foreach (['senders' => 'SENDER', 'recipients' => 'RECIPIENT'] as $field => $role) {
            $seen = $owner !== null && $role === $ownerRole ? ['unit:'.$owner->getKey() => true] : [];
            foreach ($data[$field] ?? [] as $index => $party) {
                $id = $party['organizational_unit_id'] ?? null;
                $unit = $id === null ? null : $units->get($id);
                if ($id !== null && $unit === null) {
                    throw ValidationException::withMessages(["$field.$index.organizational_unit_id" => 'Pilih pimpinan terdaftar yang masih aktif.']);
                }

                $name = $unit ? $this->unitName($unit) : (TextNormalizer::pascal($party['name']) ?? '');
                $key = $id === null ? 'name:'.Str::of($name)->lower()->squish()->value() : 'unit:'.$id;
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages(["$field.$index" => 'Pihak ini sudah tercantum pada sisi yang sama.']);
                }

                $seen[$key] = true;
                $parties[] = ['organizational_unit_id' => $id, 'party_role' => $role, 'name_snapshot' => $name];
            }
        }

        return $parties;
    }

    private function unitName(OrganizationalUnit $unit): string
    {
        return $unit->legacy_name ?: strtoupper($unit->level).' '.$unit->organization_code.($unit->address ? ' '.$unit->address->name : '');
    }

    public function show(Request $request, LetterArchiveEntry $entry): Response
    {
        return $this->detail($request, $entry, false);
    }

    public function edit(Request $request, LetterArchiveEntry $entry): Response
    {
        return $this->detail($request, $entry, true);
    }

    private function detail(Request $request, LetterArchiveEntry $entry, bool $editing): Response
    {
        $this->authorizeMailboxView($request, $entry);
        $canEdit = ! $entry->letter->isApplicationLetter() && Gate::allows('revise', $entry->letter);
        abort_if($editing && ! $canEdit, 403);
        $entry->load(['letter.parties', 'letter.indexCode', 'letter.attachments.file', 'letter.applicationRequest', 'letter.applicationResult']);

        return Inertia::render('Dashboard/PersuratanSurat', [
            'entry' => $this->archiveRow($entry),
            'editing' => $editing,
            'canEdit' => $canEdit,
            'listUrl' => route($entry->isOutgoing() ? 'persuratan.keluar' : 'persuratan.masuk'),
            'editUrl' => route('persuratan.surat.edit', $entry),
            'updateUrl' => route('persuratan.surat.update', $entry),
            'editParties' => $editing ? app(LetterRevision::class)->parties($entry->letter) : [],
            'partyOptions' => $editing ? OrganizationalUnit::query()->active()->with('address:id,name')->orderBy('legacy_name')->get()
                ->map(fn (OrganizationalUnit $unit): array => ['value' => $unit->getKey(), 'label' => $this->unitName($unit)]) : [],
            'indexCodes' => $editing ? $this->activeIndexCodes() : [],
        ]);
    }

    private function authorizeMailboxView(Request $request, LetterArchiveEntry $entry): void
    {
        abort_if($entry->archived_at !== null || $entry->organizationalUnit?->archived_at !== null
            || $entry->letter?->status !== 'ISSUED' || $entry->letter->deleted_at !== null, 404);
        abort_unless(app(Access::class)->can($request->user(), $entry->organizationalUnit, 'letter.view'), 403);
    }

    public function update(Request $request, LetterArchiveEntry $entry, LetterRevision $revision): RedirectResponse
    {
        $this->authorizeMailboxView($request, $entry);
        abort_if($entry->letter->isApplicationLetter(), 403);
        Gate::authorize('revise', $entry->letter);
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date_format:Y-m-d'],
            'number' => ['sometimes', 'required', 'string', 'max:160'],
            'letter_index_code_id' => ['nullable', 'string', 'max:26', 'exists:letter_index_codes,id'],
            'sent_or_received_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'replace_parties' => ['sometimes', 'boolean'],
            'senders' => ['sometimes', 'array', 'list', 'max:50'],
            'recipients' => ['sometimes', 'array', 'list', 'max:50'],
            ...$this->partyRules('senders'),
            ...$this->partyRules('recipients'),
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        $diskName = (string) config('filesystems.attachments_disk', 'local');
        $disk = Storage::disk($diskName);
        $path = null;

        try {
            DB::transaction(function () use ($request, $entry, $revision, $data, $disk, $diskName, &$path): void {
                $letter = Letter::query()->lockForUpdate()->findOrFail($entry->letter_id);
                $entry->refresh();
                $this->authorizeMailboxView($request, $entry);
                Gate::authorize('revise', $letter);
                $user = $request->user();
                $before = $revision->snapshot($letter, $entry);
                $number = $data['number'] ?? $letter->full_number;
                $replaceParties = (bool) ($data['replace_parties'] ?? false) || isset($data['senders'], $data['recipients']);
                if (! $replaceParties && (isset($data['senders']) || isset($data['recipients']))) {
                    throw ValidationException::withMessages(['senders' => 'Kirim daftar pengirim dan penerima untuk mengubah pihak surat.']);
                }
                if ($replaceParties) {
                    $parties = $this->archiveParties($data);
                    if (! collect($parties)->contains(fn (array $party): bool => $party['organizational_unit_id'] !== null)) {
                        throw ValidationException::withMessages(['senders' => 'Surat harus terkait dengan setidaknya satu pimpinan EDO.']);
                    }
                    $revision->replaceParties($letter, $user, $parties);
                }
                $changes = ['subject' => TextNormalizer::pascal($data['subject']), 'letter_date' => $data['letter_date']];
                if ($number !== $letter->full_number) {
                    $changes['full_number'] = $number;
                    $changes['number_source'] = 'MANUAL';
                }
                $parties = $revision->parties($letter);
                $previousSenders = collect($before['parties'])->where('party_role', 'SENDER')->pluck('organizational_unit_id')->filter()->sort()->values()->all();
                $currentSenders = collect($parties)->where('party_role', 'SENDER')->pluck('organizational_unit_id')->filter()->sort()->values()->all();
                if ($number !== null && ($number !== $letter->full_number || $previousSenders !== $currentSenders)) {
                    $revision->reserveNumber($letter, $parties, $number);
                }
                if (array_key_exists('letter_index_code_id', $data) && $data['letter_index_code_id'] !== $letter->index_code_id) {
                    $code = isset($data['letter_index_code_id']) ? LetterIndexCode::query()->where('is_active', true)->find($data['letter_index_code_id']) : null;
                    if (isset($data['letter_index_code_id']) && $code === null) {
                        throw ValidationException::withMessages(['letter_index_code_id' => 'Pilih kode indeks yang masih aktif.']);
                    }
                    $changes['index_code_id'] = $code?->getKey();
                    $changes['index_code_snapshot'] = $code?->only(['id', 'code', 'name', 'scope', 'category']);
                }
                $letter->update($changes);
                $entry->update(array_intersect_key($data, array_flip(['sent_or_received_date', 'notes'])));

                if (! isset($data['file'])) {
                    $revision->audit($letter, $user, $before, $revision->snapshot($letter, $entry));

                    return;
                }

                $upload = $data['file'];
                $path = $disk->putFile('letters/'.$letter->getKey(), $upload, 'private');
                if ($path === false) {
                    throw ValidationException::withMessages(['file' => 'PDF tidak dapat disimpan. Coba unggah kembali.']);
                }

                $stored = StoredFile::query()->create([
                    'uploader_user_id' => $request->user()->getKey(),
                    'disk' => $diskName,
                    'storage_key' => $path,
                    'original_name' => $upload->getClientOriginalName(),
                    'mime' => $upload->getMimeType(),
                    'size_bytes' => $upload->getSize(),
                    'checksum' => hash_file('sha256', $upload->getRealPath()),
                    'visibility' => 'private',
                ]);
                $mainAttachments = $letter->attachments()->whereIn('role', ['SCAN', 'FINAL_PDF']);
                $role = (clone $mainAttachments)->where('role', 'FINAL_PDF')->exists() || $entry->isOutgoing() ? 'FINAL_PDF' : 'SCAN';
                $mainAttachments->delete();
                $letter->attachments()->create(['file_id' => $stored->getKey(), 'role' => $role]);
                $revision->audit($letter, $user, $before, $revision->snapshot($letter, $entry));
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                $disk->delete($path);
            }

            throw $exception;
        }

        return ($entry->fresh()->archived_at === null
            ? redirect()->route('persuratan.surat.show', $entry)
            : redirect()->route($entry->isOutgoing() ? 'persuratan.keluar' : 'persuratan.masuk'))
            ->with('status', 'Perubahan surat disimpan.');
    }

    public function updateStatus(Request $request, LetterArchiveEntry $entry): RedirectResponse
    {
        abort_unless(app(Access::class)->can($request->user(), $entry->organizationalUnit, 'letter.manage'), 403);
        abort_if($entry->archived_at !== null, 404);
        abort_if($entry->letter->applicationRequest()->exists(), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(LetterArchiveEntry::STATUS_LABELS))],
        ]);
        DB::transaction(function () use ($entry, $data): void {
            Letter::query()->lockForUpdate()->findOrFail($entry->letter_id);
            $entry->refresh();
            abort_if($entry->archived_at !== null, 404);
            if (! $entry->isOutgoing() && $entry->first_received_at === null
                && ($entry->status !== 'PENDING' || $data['status'] !== 'PENDING')) {
                $entry->first_received_at = now();
            }
            $entry->status = $data['status'];
            $entry->save();
        });

        return back()->with('status', 'Status surat diperbarui.');
    }

    private function render(Request $request, ?string $direction): Response
    {
        $units = $this->visibleUnits($request);
        $activeUnitId = $request->session()->get('active_organizational_unit_id');
        $scope = $request->query('scope') === 'all' ? 'all' : '';
        $listedUnits = $scope === 'all'
            ? $units
            : $units->filter(fn (array $unit): bool => $unit['id'] === $activeUnitId);

        $query = LetterArchiveEntry::query()
            ->whereIn('organizational_unit_id', $listedUnits->pluck('id'))
            ->whereNull('archived_at')
            ->with([
                'letter:id,subject,full_number,letter_date,number_source,index_code_id',
                'letter.applicationRequest:id,request_letter_id,status,kind',
                'letter.applicationResult:id,result_letter_id,status,kind',
                'letter.indexCode:id,code,name,scope,category',
                'letter.parties:id,letter_id,party_role,name_snapshot,organizational_unit_id',
                'letter.attachments.file:id,original_name',
                'organizationalUnit:id,legacy_name,level',
            ]);

        if ($direction !== null) {
            $query->where('direction', $direction);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->whereHas('letter', fn ($letter) => $letter
                ->where('subject', 'ilike', '%'.$q.'%')
                ->orWhere('full_number', 'ilike', '%'.$q.'%')
                ->orWhereHas('parties', fn ($party) => $party->where('name_snapshot', 'ilike', '%'.$q.'%')));
        }

        $statusFilter = trim((string) $request->query('status', ''));
        if ($statusFilter === 'DRAFT') {
            $query->whereRaw('1 = 0');
        } elseif ($statusFilter !== '') {
            $query->where('status', $statusFilter === 'Selesai' ? 'ISSUED' : $statusFilter);
        }

        $kodeFilter = trim((string) $request->query('kode', ''));
        if ($kodeFilter !== '') {
            $query->whereHas('letter.indexCode', fn ($code) => $code->where('code', $kodeFilter));
        }

        $document = $request->query('document');
        $document = in_array($document, ['ordinary', 'application', 'recommendation', 'ratification'], true) ? $document : '';
        $actionable = $request->query('actionable') === '1';
        match ($document) {
            'ordinary' => $query->whereDoesntHave('letter.applicationRequest')->whereDoesntHave('letter.applicationResult'),
            'application' => $query->whereHas('letter.applicationRequest'),
            'recommendation', 'ratification' => $query->whereHas('letter.applicationResult', fn ($app) => $app->where('kind', strtoupper($document === 'ratification' ? 'RATIFICATION' : 'RECOMMENDATION'))),
            default => null,
        };
        if ($actionable) {
            $query->whereHas('letter.applicationRequest', fn ($app) => $app->whereIn('status', $direction === 'INCOMING' ? ['SUBMITTED', 'PROCESSING'] : ['REVISION']));
        }

        if ($direction === 'OUTGOING' && in_array($statusFilter, ['', 'DRAFT'], true) && ! $actionable && in_array($document, ['', 'ordinary'], true)) {
            $drafts = Letter::query()->drafts()->whereIn(
                'draft_organizational_unit_id',
                $listedUnits->where('can_manage', true)->pluck('id'),
            );

            if ($q !== '') {
                $drafts->where(fn (Builder $letter) => $letter
                    ->where('subject', 'ilike', '%'.$q.'%')
                    ->orWhereHas('draftUnit', fn (Builder $unit) => $unit->where('legacy_name', 'ilike', '%'.$q.'%')));
            }

            if ($kodeFilter !== '') {
                $drafts->whereHas('indexCode', fn (Builder $code) => $code->where('code', $kodeFilter));
            }

            // Page the visible archive entries and editable drafts together before loading their details.
            $keys = (clone $query)->selectRaw('id, 0 AS is_draft, COALESCE(sent_or_received_date, created_at) AS listed_at')->toBase()
                ->unionAll((clone $drafts)->selectRaw('id, 1 AS is_draft, updated_at AS listed_at')->toBase());
            $entries = DB::query()->fromSub($keys, 'outgoing_items')
                ->orderByDesc('listed_at')->orderByDesc('id')->orderByDesc('is_draft')
                ->paginate(8)->withQueryString();
            $archiveRows = $query->whereKey($entries->getCollection()->filter(fn ($row) => ! $row->is_draft)->pluck('id')->all())->get()->keyBy('id');
            $draftRows = $drafts->whereKey($entries->getCollection()->filter(fn ($row) => $row->is_draft)->pluck('id')->all())
                ->with(['draftUnit:id,legacy_name', 'indexCode:id,code,name', 'creator:id,name'])->get()->keyBy('id');

            $entries->setCollection($entries->getCollection()->map(function ($row) use ($archiveRows, $draftRows, $request): ?array {
                if ($row->is_draft) {
                    $draft = $draftRows->get($row->id);

                    return $draft ? $this->draftRow($draft, $request) : null;
                }

                $entry = $archiveRows->get($row->id);

                return $entry ? $this->archiveRow($entry) : null;
            })->filter()->values());
        } else {
            $entries = $query->orderByDesc('sent_or_received_date')->orderByDesc('id')
                ->paginate(8)->withQueryString()->through($this->archiveRow(...));
        }

        return Inertia::render('Dashboard/Persuratan', [
            'jenis' => $direction === 'OUTGOING' ? 'keluar' : 'masuk',
            'entries' => $entries,
            'filters' => [
                'q' => $q,
                'status' => $statusFilter,
                'kode' => $kodeFilter,
                'scope' => $scope,
                'document' => $document,
                'actionable' => $actionable,
            ],
            'units' => $units,
            'archiveUnits' => $units->filter(fn (array $unit): bool => $unit['can_manage'])->values(),
            'archiveStatuses' => collect(LetterArchiveEntry::STATUS_LABELS)
                ->map(fn (string $label, string $value): array => compact('value', 'label'))->values(),
            'indexCodes' => $this->activeIndexCodes(),
            'templates' => LetterTemplate::query()
                ->active()
                ->where(function ($query) use ($request): void {
                    $query->where('scope', 'ADMIN')
                        ->orWhere(function ($private) use ($request): void {
                            $private->where('scope', 'PRIVATE')->where('owner_user_id', $request->user()->getKey());
                        });
                })
                ->with('indexCode:id,code,name,scope,category')
                ->orderBy('name')
                ->get()
                ->map(fn (LetterTemplate $template): array => [
                    'id' => $template->getKey(),
                    'name' => $template->name,
                    'scope' => $template->scope,
                    'index_code' => $template->indexCode?->only(['id', 'code', 'name']),
                ]),
        ]);
    }

    private function activeIndexCodes(): Collection
    {
        return LetterIndexCode::query()->where('is_active', true)->orderBy('scope')->orderBy('code')
            ->get(['id', 'scope', 'code', 'name']);
    }

    private function archiveRow(LetterArchiveEntry $entry): array
    {
        return [
            'id' => $entry->getKey(),
            'show_url' => $entry->letter?->applicationRequest === null ? route('persuratan.surat.show', $entry) : route('persuratan.pengajuan.show', $entry->letter->applicationRequest),
            'application_url' => ($application = $entry->letter?->applicationRequest ?? $entry->letter?->applicationResult) ? route('persuratan.pengajuan.show', $application) : null,
            'workflow_status' => $entry->letter?->applicationRequest?->status,
            'document_kind' => $entry->letter?->applicationRequest !== null ? 'application' : ($entry->letter?->applicationResult === null ? 'ordinary' : strtolower($entry->letter->applicationResult->kind)),
            'direction' => $entry->direction,
            'status' => $entry->status,
            'date' => $entry->sent_or_received_date?->toDateString(),
            'notes' => $entry->notes,
            'unit' => [
                'id' => $entry->organizational_unit_id,
                'name' => $entry->organizationalUnit?->legacy_name,
            ],
            'berkas' => ($attachment = $entry->letter?->attachments
                ->sortByDesc('created_at')
                ->sortByDesc(fn ($file) => $file->role === ($entry->direction === 'INCOMING' ? 'SCAN' : 'FINAL_PDF'))
                ->first()) === null ? null : [
                    'id' => $attachment->getKey(),
                    'name' => $attachment->file?->original_name,
                    'url' => route('persuratan.berkas.download', [
                        'letter' => $entry->letter_id,
                        'attachment' => $attachment->getKey(),
                    ]),
                ],
            'letter' => [
                'id' => $entry->letter?->getKey(),
                'subject' => $entry->letter?->subject,
                'number' => $entry->letter?->full_number,
                'letter_date' => $entry->letter?->letter_date?->toDateString(),
                'number_source' => $entry->letter?->number_source,
                'index_code_id' => $entry->letter?->index_code_id,
                'index_code' => $entry->letter?->indexCode?->only(['code', 'name']),
                'sender_names' => $entry->letter?->parties->where('party_role', 'SENDER')->sortBy('id')->pluck('name_snapshot')->values()->all() ?? [],
                'recipient_names' => $entry->letter?->parties->where('party_role', 'RECIPIENT')->sortBy('id')->pluck('name_snapshot')->values()->all() ?? [],
            ],
        ];
    }

    private function draftRow(Letter $letter, Request $request): array
    {
        return [
            'id' => $letter->getKey(),
            'direction' => 'OUTGOING',
            'status' => 'DRAFT',
            'date' => null,
            'unit' => ['name' => $letter->draftUnit?->legacy_name],
            'letter' => [
                'subject' => $letter->subject,
                'letter_date' => $letter->letter_date?->toDateString(),
                'index_code' => $letter->indexCode?->only(['code', 'name']),
            ],
            'creator_name' => $letter->creator?->name,
            'is_mine' => (int) $letter->created_by_user_id === (int) $request->user()->getKey(),
            'updated_at' => $letter->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Pimpinan tempat akun punya kemampuan melihat surat.
     *
     * @return Collection<int, array<string, string|bool|null>>
     */
    private function visibleUnits(Request $request): Collection
    {
        $access = app(Access::class);

        return $access->units($request->user())
            ->filter(fn (array $row): bool => in_array('letter.view', $row['capabilities'], true))
            ->map(fn (array $row): array => [
                'id' => $row['unit']->getKey(),
                'name' => $this->unitName($row['unit']),
                'can_manage' => in_array('letter.manage', $row['capabilities'], true),
                'level' => $row['unit']->level,
                'organization_code' => $row['unit']->organization_code,
                'address_id' => $row['unit']->address_id,
            ])
            ->values();
    }
}
