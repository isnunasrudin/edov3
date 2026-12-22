<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\LetterIndexCode;
use App\Models\LetterParty;
use App\Models\LetterTemplate;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use App\Support\Access;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterArchiveController extends Controller
{
    /**
     * Arsip surat pada semua pimpinan yang boleh dilihat akun.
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

    /**
     * Catat surat masuk atau keluar ke arsip pimpinan.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(LetterArchiveEntry::DIRECTIONS)],
            'organizational_unit_id' => ['required', 'string', 'max:26', 'exists:organizational_units,id'],
            'counterpart_name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date_format:Y-m-d'],
            'number' => ['nullable', 'string', 'max:160'],
            'letter_index_code_id' => ['nullable', 'string', 'max:26', 'exists:letter_index_codes,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $access = app(Access::class);
        $user = $request->user();
        $unit = OrganizationalUnit::query()->active()->findOrFail($data['organizational_unit_id']);

        abort_unless($access->can($user, $unit, 'letter.manage'), 403);

        $number = trim((string) ($data['number'] ?? ''));
        $direction = $data['direction'];

        $letter = DB::transaction(function () use ($data, $unit, $user, $number, $direction): Letter {
            $letter = Letter::query()->create([
                'created_by_user_id' => $user->getKey(),
                'draft_organizational_unit_id' => $unit->getKey(),
                'status' => 'ISSUED',
                'subject' => $data['subject'],
                'letter_date' => $data['letter_date'],
                'number_source' => 'MANUAL',
                'full_number' => $number !== '' ? $number : null,
                'index_code_id' => $data['letter_index_code_id'] ?? null,
                'issued_at' => now(),
            ]);

            $counterpart = [
                'letter_id' => $letter->getKey(),
                'organizational_unit_id' => null,
                'name_snapshot' => $data['counterpart_name'],
            ];

            LetterParty::query()->create($counterpart + ['party_role' => $direction === 'OUTGOING' ? 'RECIPIENT' : 'SENDER']);
            LetterParty::query()->create([
                'letter_id' => $letter->getKey(),
                'organizational_unit_id' => $unit->getKey(),
                'party_role' => $direction === 'OUTGOING' ? 'SENDER' : 'RECIPIENT',
                'name_snapshot' => (string) $unit->legacy_name,
            ]);

            LetterArchiveEntry::query()->create([
                'letter_id' => $letter->getKey(),
                'organizational_unit_id' => $unit->getKey(),
                'direction' => $direction,
                'sent_or_received_date' => $data['letter_date'],
                'status' => 'ISSUED',
                'notes' => $data['notes'] ?? null,
                'archived_at' => null,
            ]);

            if ($number !== '') {
                try {
                    RegisteredLetterNumber::query()->create([
                        'letter_id' => $letter->getKey(),
                        'organizational_unit_id' => $unit->getKey(),
                        'direction' => $direction,
                        'normalized_number' => Str::of($number)->lower()->squish()->value(),
                    ]);
                } catch (QueryException $exception) {
                    throw ValidationException::withMessages([
                        'number' => 'This letter number is already registered for the unit.',
                    ]);
                }
            }

            return $letter;
        });

        return back()->with('status', 'Arsip surat dicatat: '.($letter->full_number ?? 'tanpa nomor').'.');
    }

    /**
     * Arsipkan entri (tidak tampil lagi di daftar).
     */
    public function destroy(Request $request, LetterArchiveEntry $entry): RedirectResponse
    {
        abort_unless(app(Access::class)->can($request->user(), $entry->organizationalUnit, 'letter.manage'), 403);

        $entry->update(['archived_at' => now()]);

        return back()->with('status', 'Entri arsip diarsipkan.');
    }

    private function render(Request $request, ?string $direction): Response
    {
        $units = $this->visibleUnits($request);

        $query = LetterArchiveEntry::query()
            ->whereIn('organizational_unit_id', $units->pluck('id'))
            ->whereNull('archived_at')
            ->with([
                'letter:id,subject,full_number,letter_date,number_source,index_code_id',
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

        if ($direction === 'OUTGOING' && in_array($statusFilter, ['', 'DRAFT'], true)) {
            $drafts = $this->draftQuery($request);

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
            ],
            'units' => $units,
            'indexCodes' => LetterIndexCode::query()
                ->where('is_active', true)
                ->orderBy('scope')
                ->orderBy('code')
                ->get(['id', 'scope', 'code', 'name']),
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

    private function archiveRow(LetterArchiveEntry $entry): array
    {
        return [
            'id' => $entry->getKey(),
            'direction' => $entry->direction,
            'status' => $entry->status,
            'date' => $entry->sent_or_received_date?->toDateString(),
            'unit' => [
                'id' => $entry->organizational_unit_id,
                'name' => $entry->organizationalUnit?->legacy_name,
            ],
            'berkas' => ($attachment = $entry->letter?->attachments
                ->sortByDesc('created_at')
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
                'index_code' => $entry->letter?->indexCode?->only(['code', 'name']),
                'sender_name' => $entry->letter?->parties
                    ->firstWhere('party_role', 'SENDER')?->name_snapshot,
                'recipient_name' => $entry->letter?->parties
                    ->firstWhere('party_role', 'RECIPIENT')?->name_snapshot,
            ],
        ];
    }

    /** @return Builder<Letter> */
    private function draftQuery(Request $request): Builder
    {
        $access = app(Access::class);
        $user = $request->user();

        $unitIds = $access->units($user)
            ->filter(fn (array $row): bool => in_array('letter.manage', $row['capabilities'], true))
            ->map(fn (array $row): string => $row['unit']->getKey())
            ->values();

        if ($access->isAdmin($user)) {
            $active = $request->session()->get('active_organizational_unit_id');

            if (is_string($active) && $active !== '') {
                $unitIds = collect([$active]);
            }
        }

        return Letter::query()->drafts()->whereIn('draft_organizational_unit_id', $unitIds);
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
     * @return Collection<int, array<string, string>>
     */
    private function visibleUnits(Request $request): Collection
    {
        $access = app(Access::class);

        return $access->units($request->user())
            ->filter(fn (array $row): bool => in_array('letter.view', $row['capabilities'], true))
            ->map(fn (array $row): array => [
                'id' => $row['unit']->getKey(),
                'name' => $row['unit']->legacy_name,
                'level' => $row['unit']->level,
                'organization_code' => $row['unit']->organization_code,
            ])
            ->values();
    }
}
