<?php

namespace App\Http\Controllers;

use App\Models\LeadershipApplication;
use App\Models\LeadershipApplicationEvent;
use App\Models\LeadershipTerm;
use App\Models\Letter;
use App\Models\LetterIndexCode;
use App\Models\OrganizationalUnit;
use App\Models\StoredFile;
use App\Support\Access;
use App\Support\LeadershipApplicationRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LeadershipApplicationController extends Controller
{
    public function __construct(private Access $access, private LeadershipApplicationRules $rules) {}

    public function index(Request $request): Response
    {
        $unitId = $request->session()->get('active_organizational_unit_id');
        $unit = is_string($unitId) ? OrganizationalUnit::query()->active()->find($unitId) : null;
        abort_unless($unit !== null && $this->access->can($request->user(), $unit, 'letter.view'), 403);
        $canManage = $this->access->can($request->user(), $unit, 'letter.manage');
        $applications = LeadershipApplication::query()
            ->where(fn ($query) => $query->where('applicant_id', $unit->id)->orWhere('authority_id', $unit->id))
            ->with([
                'term', 'applicant', 'authority', 'requestLetter', 'resultLetter',
                'recommendationRequestLetter', 'recommendationResultLetter',
                'events' => fn ($query) => $query->orderByDesc('id')->with('actor:id,name'),
            ])->orderByDesc('id')->get();
        $own = $applications->filter(fn (LeadershipApplication $application): bool => $application->applicant_id === $unit->id)->values();
        $incoming = $applications->filter(fn (LeadershipApplication $application): bool => $application->authority_id === $unit->id && $application->status !== 'DRAFT')->values();

        $ownRows = $own->map(function (LeadershipApplication $application) use ($unit, $canManage): array {
            $nextAction = null;
            if ($canManage && $application->kind === 'RECOMMENDATION' && $application->status === 'ISSUED' && $application->term !== null) {
                $hasRatification = LeadershipApplication::query()->whereKeyNot($application->getKey())
                    ->where('leadership_term_id', $application->leadership_term_id)->where('kind', 'RATIFICATION')
                    ->where('status', '!=', 'REJECTED')->exists();
                if ($application->term->approval_letter_file_id === null && ! $hasRatification
                    && $this->rules->authority($unit, 'RATIFICATION') !== null) {
                    $nextAction = [
                        'kind' => 'RATIFICATION',
                        'label' => 'Ajukan Pengesahan',
                        'url' => route('pimpinan.periode.pengajuan', [$unit, $application->term]),
                    ];
                }
            }
            $latestEvent = $application->events->first();

            return [
                'id' => $application->getKey(),
                'kind' => $application->kind,
                'kind_label' => $application->kind === 'RECOMMENDATION' ? 'Rekomendasi Pengesahan' : 'Pengesahan',
                'status' => $application->status,
                'status_label' => $application->statusLabel(),
                'period' => [
                    'start' => $application->term_start?->toDateString(),
                    'end' => $application->term_end?->toDateString(),
                    'term_number' => $application->term?->term_number,
                ],
                'authority' => $application->authority ? $this->unitName($application->authority) : '—',
                'request_number' => $application->requestLetter?->full_number,
                'result_number' => $application->resultLetter?->full_number,
                'recommendation_number' => $application->recommendationResultLetter?->full_number,
                'latest_note' => $latestEvent?->note,
                'detail_url' => route('persuratan.pengajuan.show', $application),
                'can_delete' => $canManage && $this->isDeletableDraft($application),
                'delete_url' => route('persuratan.pengajuan.destroy', $application),
                'next_action' => $nextAction,
                'action_label' => match ($application->status) {
                    'DRAFT' => 'Lanjutkan',
                    'REVISION' => 'Perbaiki & Kirim Ulang',
                    'SUBMITTED', 'PROCESSING' => 'Lihat Pengajuan',
                    'REJECTED' => 'Lihat Riwayat',
                    'ISSUED' => 'Lihat '.(in_array($application->kind, ['RECOMMENDATION'], true) ? 'Rekomendasi' : 'Pengesahan'),
                    default => 'Lihat Detail',
                },
            ];
        })->values();

        $incomingRows = $incoming->map(function (LeadershipApplication $application): array {
            $latestEvent = $application->events->first();
            $actionRequired = in_array($application->status, ['SUBMITTED', 'PROCESSING'], true);

            return [
                'id' => $application->getKey(),
                'kind' => $application->kind,
                'kind_label' => $application->kind === 'RECOMMENDATION' ? 'Rekomendasi Pengesahan' : 'Pengesahan',
                'status' => $application->status,
                'status_label' => $application->statusLabel(),
                'applicant' => $application->applicant ? $this->unitName($application->applicant) : '—',
                'period' => [
                    'start' => $application->term_start?->toDateString(),
                    'end' => $application->term_end?->toDateString(),
                    'term_number' => $application->term?->term_number,
                ],
                'request_number' => $application->requestLetter?->full_number,
                'result_number' => $application->resultLetter?->full_number,
                'recommendation_number' => $application->recommendationResultLetter?->full_number,
                'latest_note' => $latestEvent?->note,
                'action_required' => $actionRequired,
                'action_label' => match ($application->status) {
                    'SUBMITTED' => 'Tinjau Permohonan',
                    'PROCESSING' => 'Tindak Lanjuti',
                    default => 'Lihat Riwayat',
                },
                'detail_url' => route('persuratan.pengajuan.show', $application),
            ];
        })->sortBy(fn (array $row): int => $row['action_required'] ? 0 : 1)->values();

        return Inertia::render('Dashboard/PersuratanPengesahan', [
            'unit' => [
                'id' => $unit->id,
                'name' => $this->unitName($unit),
                'level' => $unit->level,
                'organization_code' => $unit->organization_code,
                'can_manage' => $canManage,
            ],
            'canApply' => $canManage && in_array($unit->level, ['pac', 'pr', 'pk'], true),
            'canReview' => $canManage && in_array($unit->level, ['pac', 'pc'], true),
            'wizardUrl' => route('persuratan.pengesahan.wizard'),
            'ownApplications' => $ownRows,
            'incomingApplications' => $incomingRows,
        ]);
    }

    public function wizard(Request $request): Response
    {
        $unitId = $request->session()->get('active_organizational_unit_id');
        $unit = is_string($unitId) ? OrganizationalUnit::query()->active()->find($unitId) : null;
        abort_unless($unit !== null && $this->access->can($request->user(), $unit, 'letter.manage'), 403);
        abort_unless(in_array($unit->level, ['pac', 'pr', 'pk'], true), 403);
        $terms = LeadershipTerm::query()->where('organizational_unit_id', $unit->id)
            ->orderByDesc('start_date')->orderByDesc('id')->get();
        $applications = LeadershipApplication::query()->where('applicant_id', $unit->id)
            ->whereIn('leadership_term_id', $terms->pluck('id'))
            ->with(['resultLetter', 'recommendationResultLetter'])
            ->orderByDesc('id')->get()->groupBy('leadership_term_id');

        $periods = $terms->map(function (LeadershipTerm $term) use ($unit, $applications): ?array {
            $active = $applications->get($term->id, collect())->where('status', '!=', 'REJECTED')->sortByDesc('id')->first();
            $choices = [];
            $existing = null;
            $recommendationNumber = null;

            if ($active !== null) {
                $recommendationNumber = $active->kind === 'RECOMMENDATION'
                    ? $active->resultLetter?->full_number
                    : $active->recommendationResultLetter?->full_number;
                $existing = [
                    'id' => $active->getKey(),
                    'kind' => $active->kind,
                    'kind_label' => $active->kind === 'RECOMMENDATION' ? 'Rekomendasi Pengesahan' : 'Pengesahan',
                    'status' => $active->status,
                    'status_label' => $active->statusLabel(),
                    'detail_url' => route('persuratan.pengajuan.show', $active),
                    'can_delete' => $this->isDeletableDraft($active),
                    'delete_url' => route('persuratan.pengajuan.destroy', $active),
                ];
                if ($active->kind === 'RECOMMENDATION' && $active->status === 'ISSUED'
                    && $term->approval_letter_file_id === null && $this->rules->authority($unit, 'RATIFICATION') !== null) {
                    $choices[] = [
                        'kind' => 'RATIFICATION',
                        'label' => 'Ajukan Pengesahan ke PC',
                        'description' => 'Gunakan Rekomendasi Pengesahan PAC'.($recommendationNumber ? ' '.$recommendationNumber : '').' yang sudah terbit.',
                    ];
                }
            } elseif (in_array($unit->level, ['pr', 'pk'], true)) {
                if ($term->approval_letter_file_id === null && $this->rules->authority($unit, 'RATIFICATION') !== null) {
                    $choices[] = [
                        'kind' => 'RATIFICATION',
                        'label' => 'Sudah punya Rekomendasi PAC',
                        'description' => 'Lampirkan PDF Rekomendasi PAC pada formulir pengajuan ke PC.',
                    ];
                }
                if ($this->rules->authority($unit, 'RECOMMENDATION') !== null) {
                    $choices[] = [
                        'kind' => 'RECOMMENDATION',
                        'label' => 'Belum punya Rekomendasi PAC',
                        'description' => 'Ajukan permohonan rekomendasi ke PAC terlebih dahulu; setelah terbit lanjutkan ke PC.',
                    ];
                }
            } elseif ($term->approval_letter_file_id === null && $this->rules->authority($unit, 'RATIFICATION') !== null) {
                $choices[] = [
                    'kind' => 'RATIFICATION',
                    'label' => 'Ajukan Pengesahan ke PC',
                    'description' => 'Langsung ajukan pengesahan kepengurusan ke PC.',
                ];
            }
            if ($active === null && $choices === []) {
                return null;
            }

            return [
                'id' => $term->getKey(),
                'start' => $term->start_date?->toDateString(),
                'end' => $term->end_date?->toDateString(),
                'term_number' => $term->term_number,
                'active' => (bool) $term->is_active,
                'existing' => $existing,
                'recommendation_number' => $recommendationNumber,
                'choices' => $choices,
                'action_url' => route('pimpinan.periode.pengajuan', [$unit, $term]),
            ];
        })->filter()->values();

        return Inertia::render('Dashboard/PersuratanPengesahanWizard', [
            'unit' => [
                'id' => $unit->id,
                'name' => $this->unitName($unit),
                'level' => $unit->level,
                'organization_code' => $unit->organization_code,
            ],
            'periods' => $periods,
            'backUrl' => route('persuratan.pengesahan'),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('persuratan.pengesahan');
    }

    public function destroy(Request $request, LeadershipApplication $application): RedirectResponse
    {
        $this->authorizeAction($request, $application->applicant);
        if (! $this->isDeletableDraft($application)) {
            throw ValidationException::withMessages(['application' => 'Hanya draf yang belum pernah dikirim yang dapat dihapus.']);
        }

        DB::transaction(function () use ($application): void {
            $locked = LeadershipApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! $this->isDeletableDraft($locked)) {
                throw ValidationException::withMessages(['application' => 'Hanya draf yang belum pernah dikirim yang dapat dihapus.']);
            }
            $locked->delete();
        });

        return redirect()->route('persuratan.pengesahan')->with('status', 'Draf pengajuan dihapus.');
    }

    private function isDeletableDraft(LeadershipApplication $application): bool
    {
        return $application->status === 'DRAFT'
            && $application->request_letter_id === null
            && $application->result_letter_id === null
            && $application->recommendation_request_letter_id === null
            && $application->recommendation_result_letter_id === null
            && $application->events()->doesntExist();
    }

    public function start(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): RedirectResponse
    {
        abort_unless($term->organizational_unit_id === $unit->id && $unit->archived_at === null, 404);
        $this->authorizeAction($request, $unit);
        $kind = $request->validate(['kind' => ['required', Rule::in(array_keys(LeadershipApplication::LEVELS))]])['kind'];
        $authority = $this->rules->authority($unit, $kind);
        if ($authority === null) {
            throw ValidationException::withMessages(['kind' => 'Pimpinan tujuan belum dapat ditentukan. Periksa wilayah dan banom pimpinan.']);
        }

        $application = DB::transaction(function () use ($unit, $term, $kind, $authority, $request): LeadershipApplication {
            $term = LeadershipTerm::query()->lockForUpdate()->findOrFail($term->id);
            $active = LeadershipApplication::query()->where('leadership_term_id', $term->id)
                ->where('status', '!=', 'REJECTED')->latest('id')->lockForUpdate()->first();
            if ($active !== null) {
                if ($active->kind === $kind) {
                    return $active;
                }
                if ($active->kind === 'RECOMMENDATION' && $kind === 'RATIFICATION') {
                    if ($active->status !== 'ISSUED') {
                        throw ValidationException::withMessages(['kind' => 'Rekomendasi PAC belum terbit untuk periode ini.']);
                    }
                    if ($term->approval_letter_file_id !== null) {
                        throw ValidationException::withMessages(['kind' => 'Periode ini sudah memiliki Surat Pengesahan.']);
                    }
                    $active->update([
                        'recommendation_request_letter_id' => $active->request_letter_id,
                        'recommendation_result_letter_id' => $active->result_letter_id,
                        'kind' => 'RATIFICATION',
                        'authority_id' => $authority->id,
                        'status' => 'DRAFT',
                        'request_letter_id' => null,
                        'result_letter_id' => null,
                        'checklist' => null,
                    ]);
                    $active->events()->create([
                        'actor_id' => $request->user()->getKey(), 'stage' => 'RATIFICATION',
                        'action' => 'RATIFICATION_STARTED', 'note' => 'Diajukan ke '.$this->unitName($authority).'.',
                    ]);

                    return $active->refresh();
                }
                if ($active->kind === 'RATIFICATION' && $kind === 'RECOMMENDATION') {
                    throw ValidationException::withMessages(['kind' => 'Pengajuan pengesahan sudah berjalan untuk periode ini.']);
                }
            }
            if ($kind === 'RATIFICATION' && $term->approval_letter_file_id !== null) {
                throw ValidationException::withMessages(['kind' => 'Periode ini sudah memiliki Surat Pengesahan.']);
            }

            return LeadershipApplication::query()->create([
                'leadership_term_id' => $term->id, 'applicant_id' => $unit->id, 'authority_id' => $authority->id,
                'kind' => $kind, 'status' => 'DRAFT', 'term_start' => $term->start_date, 'term_end' => $term->end_date,
            ]);
        });

        return redirect()->route('persuratan.pengajuan.show', $application);
    }

    public function show(Request $request, LeadershipApplication $application): Response
    {
        $this->authorizeView($request, $application);
        $latest = $this->latestAttachments($application);
        $recommendationLetter = $this->rules->recommendationLetter($application);
        $current = $this->actions($request, $application);
        $eventRows = $application->events()->with('actor:id,name')->orderByDesc('id')->get()->map(fn (LeadershipApplicationEvent $event): array => [
            'id' => $event->id, 'stage' => $event->stage, 'action' => $event->action, 'note' => $event->note, 'actor' => $event->actor?->name,
            'date' => $event->created_at->toIso8601String(), 'files' => collect($event->attachments ?? [])->map(
                fn (array $file, $key): array => [
                    ...$file, 'url' => route('persuratan.pengajuan.file', [$application, $event, $key]),
                ],
            )->values(),
        ]);
        $requestLetter = Letter::query()->find($application->request_letter_id);
        $resultLetter = Letter::query()->find($application->result_letter_id);
        $nextAction = null;
        if ($application->kind === 'RECOMMENDATION' && $application->status === 'ISSUED'
            && $request->session()->get('active_organizational_unit_id') === $application->applicant_id
            && $this->access->can($request->user(), $application->applicant, 'letter.manage')) {
            $term = LeadershipTerm::query()->find($application->leadership_term_id);
            $hasRatification = LeadershipApplication::query()->where('leadership_term_id', $application->leadership_term_id)
                ->where('kind', 'RATIFICATION')->where('status', '!=', 'REJECTED')->exists();
            if ($term !== null && $term->approval_letter_file_id === null && ! $hasRatification
                && $this->rules->authority($application->applicant, 'RATIFICATION') !== null) {
                $nextAction = [
                    'kind' => 'RATIFICATION',
                    'label' => 'Ajukan Pengesahan',
                    'url' => route('pimpinan.periode.pengajuan', [$application->applicant, $term]),
                ];
            }
        }
        $resultAttachment = $resultLetter?->attachments()->where('role', 'FINAL_PDF')->first();
        $resultEntry = $resultLetter?->archiveEntries()->unarchived()->where('organizational_unit_id', $request->session()->get('active_organizational_unit_id'))->first();
        if ($resultEntry === null && $resultLetter !== null) {
            $resultEntry = $resultLetter->archiveEntries()->unarchived()->get()->first(
                fn ($entry) => $this->access->can($request->user(), $entry->organizationalUnit, 'letter.view'),
            );
        }

        return Inertia::render('Dashboard/PersuratanPengajuan', [
            'application' => [
                'id' => $application->id, 'kind' => $application->kind, 'status' => $application->status,
                'applicant' => $this->unitName($application->applicant), 'authority' => $this->unitName($application->authority),
                'term_start' => $application->term_start->toDateString(), 'term_end' => $application->term_end->toDateString(),
                'checklist' => $this->checklist($application), 'attachments' => $latest, 'history' => $eventRows,
                'request_number' => $requestLetter?->full_number, 'request_date' => $requestLetter?->letter_date?->toDateString(),
                'result_number' => $resultLetter?->full_number, 'result_date' => $resultLetter?->letter_date?->toDateString(),
                'result_url' => $resultEntry ? route('persuratan.surat.show', $resultEntry) : null,
                'result_pdf' => $resultAttachment ? route('persuratan.berkas.download', [$resultLetter, $resultAttachment]) : null,
                'period_url' => route('pimpinan.detail', [$application->applicant_id, 'tab' => 'periode']),
                'pengesahan_url' => route('persuratan.pengesahan'),
                'inbox_url' => route($request->session()->get('active_organizational_unit_id') === $application->authority_id ? 'persuratan.masuk' : 'persuratan.keluar'),
            ],
            'actions' => $current,
            'nextAction' => $nextAction,
            'canDelete' => $this->access->can($request->user(), $application->applicant, 'letter.manage')
                && $request->session()->get('active_organizational_unit_id') === $application->applicant_id
                && $this->isDeletableDraft($application),
            'deleteUrl' => route('persuratan.pengajuan.destroy', $application),
            'recommendation' => $recommendationLetter === null ? null : [
                'id' => $recommendationLetter->getKey(),
                'number' => $recommendationLetter->full_number,
            ],
            'saveUrl' => route('persuratan.pengajuan.act', $application),
        ]);
    }

    public function act(Request $request, LeadershipApplication $application): RedirectResponse
    {
        $this->authorizeView($request, $application);
        $data = $request->validate([
            'action' => ['required', Rule::in(['submit', 'revise', 'accept', 'reject', 'issue'])],
            'note' => ['required_if:action,revise,reject', 'nullable', 'string', 'max:2000'],
            'number' => ['nullable', 'string', 'max:160'], 'date' => ['nullable', 'date_format:Y-m-d'],
            'files' => ['array', 'max:30'], 'files.*' => ['file', 'mimes:pdf,docx', 'max:10240'],
            'links' => ['array', 'max:30'], 'links.*' => ['string', 'max:26'],
            'pdf' => ['required_if:action,issue', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        $paths = [];
        $disk = (string) config('filesystems.attachments_disk', 'local');
        try {
            DB::transaction(function () use ($request, $application, $data, $disk, &$paths): void {
                $application = LeadershipApplication::query()->lockForUpdate()->findOrFail($application->id);
                $action = $data['action'];
                $stage = $application->kind;
                $unit = $action === 'submit' ? $application->applicant : $application->authority;
                $this->authorizeAction($request, $unit);
                if (! in_array($action, $this->actions($request, $application), true)) {
                    throw ValidationException::withMessages(['action' => 'Tindakan tidak tersedia pada status pengajuan ini.']);
                }
                $attachments = null;
                $actor = $request->user()->getKey();
                $state = match ($action) {
                    'submit' => 'SUBMITTED', 'revise' => 'REVISION', 'accept' => 'PROCESSING', 'reject' => 'REJECTED', 'issue' => 'ISSUED',
                };
                if (in_array($action, ['submit', 'issue'], true)) {
                    $term = LeadershipTerm::query()->lockForUpdate()->findOrFail($application->leadership_term_id);
                    if (! $application->term_start->isSameDay($term->start_date) || ! $application->term_end->isSameDay($term->end_date)
                        || $this->rules->authority($application->applicant, $application->kind)?->id !== $application->authority_id) {
                        throw ValidationException::withMessages(['action' => 'Periode atau pimpinan tujuan sudah berubah. Hubungi pengelola untuk menutup pengajuan lama.']);
                    }
                }
                if ($action === 'submit') {
                    $checklist = $this->checklist($application);
                    $attachments = $this->collectAttachments($application, $checklist, $data, $actor, $disk, $paths);
                    if ($application->request_letter_id === null) {
                        $letter = $this->recordLetter($application, $data, $actor, false);
                        $application->request_letter_id = $letter->id;
                        $application->checklist = $checklist;
                    }
                }
                if ($action === 'issue') {
                    if ($application->kind === 'RATIFICATION' && $term->approval_letter_file_id !== null) {
                        throw ValidationException::withMessages(['action' => 'Periode ini sudah memiliki Surat Pengesahan.']);
                    }
                    $letter = $this->recordLetter($application, $data, $actor, true);
                    $file = $this->storeFile($data['pdf'], $application, $actor, $disk, $paths);
                    $letter->attachments()->create(['file_id' => $file->id, 'role' => 'FINAL_PDF']);
                    $application->result_letter_id = $letter->id;
                    if ($application->kind === 'RATIFICATION') {
                        $term->update(['approval_letter_number' => $letter->full_number, 'approval_letter_file_id' => $file->id]);
                    }
                }
                $application->status = $state;
                $application->save();
                $application->events()->create(['actor_id' => $actor, 'stage' => $stage, 'action' => $state, 'note' => $data['note'] ?? null, 'attachments' => $attachments]);
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($paths);

            throw $exception;
        }

        return redirect()->route('persuratan.pengajuan.show', $application);
    }

    public function download(Request $request, LeadershipApplication $application, LeadershipApplicationEvent $event, string $slot): StreamedResponse
    {
        $this->authorizeView($request, $application);
        abort_unless($event->leadership_application_id === $application->id, 404);
        $evidence = $event->attachments[$slot] ?? null;
        abort_if($evidence === null, 404);
        $file = StoredFile::query()->findOrFail($evidence['file_id']);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name, ['Cache-Control' => 'private, no-store']);
    }

    private function checklist(LeadershipApplication $application): array
    {
        return $application->checklist ?? $this->rules->checklist($application->kind, $application->applicant->level, $application->applicant->organization_code);
    }

    private function latestAttachments(LeadershipApplication $application): array
    {
        return $application->events()->where('stage', $application->kind)->where('action', 'SUBMITTED')->latest('id')->first()?->attachments ?? [];
    }

    private function collectAttachments(LeadershipApplication $application, array $checklist, array $data, int $actor, string $disk, array &$paths): array
    {
        $evidence = $this->latestAttachments($application);
        $recommendationLetter = $this->rules->recommendationLetter($application);
        foreach ($checklist as $slot => $item) {
            $file = $data['files'][$slot] ?? null;
            $link = $data['links'][$slot] ?? null;
            if ($file !== null && $link !== null) {
                throw ValidationException::withMessages(["files.$slot" => 'Pilih satu sumber lampiran untuk '.$item['name'].'.']);
            }
            if ($file !== null) {
                if ($item['source'] === 'LINK') {
                    throw ValidationException::withMessages(["files.$slot" => 'Syarat ini harus memakai surat rekomendasi dari EDO.']);
                }
                $saved = $this->storeFile($file, $application, $actor, $disk, $paths);
                $evidence[$slot] = ['file_id' => $saved->id, 'name' => $saved->original_name, 'source' => 'UPLOAD', 'label' => $item['name']];
            } elseif ($link !== null) {
                if ($item['source'] === 'UPLOAD' || $recommendationLetter === null || $recommendationLetter->getKey() !== $link) {
                    throw ValidationException::withMessages(["links.$slot" => 'Rekomendasi tidak cocok dengan pemohon, PAC, atau periode ini.']);
                }
                $attachment = Letter::query()->findOrFail($link)->attachments()->where('role', 'FINAL_PDF')->with('file')->firstOrFail();
                $evidence[$slot] = ['file_id' => $attachment->file_id, 'name' => $attachment->file->original_name, 'source' => 'LINK', 'letter_id' => $link, 'label' => $item['name']];
            }
            if ($item['required'] && ! isset($evidence[$slot])) {
                throw ValidationException::withMessages(["files.$slot" => 'Lengkapi '.$item['name'].'.']);
            }
        }

        return $evidence;
    }

    private function recordLetter(LeadershipApplication $application, array $data, int $actor, bool $result): Letter
    {
        if (blank($data['number'] ?? null) || blank($data['date'] ?? null)) {
            throw ValidationException::withMessages(['number' => 'Isi nomor dan tanggal surat.']);
        }
        [$sender, $recipient] = $result ? [$application->authority, $application->applicant] : [$application->applicant, $application->authority];
        $name = $application->kind === 'RECOMMENDATION' ? 'Rekomendasi Pengesahan' : 'Pengesahan';
        $code = $result && $application->kind === 'RATIFICATION'
            ? LetterIndexCode::query()->where('scope', $sender->organization_code)->where('code', 'SP')->where('is_active', true)->first() : null;
        $letter = Letter::query()->create([
            'status' => 'ISSUED', 'created_by_user_id' => $actor, 'issued_at' => now(), 'number_source' => 'MANUAL',
            'full_number' => $data['number'], 'letter_date' => $data['date'], 'index_code_id' => $code?->id,
            'index_code_snapshot' => $code?->only(['id', 'scope', 'code', 'name', 'category']),
            'subject' => ($result ? 'Surat ' : 'Permohonan ').$name.' '.$this->unitName($application->applicant),
        ]);
        try {
            $letter->registeredNumbers()->create(['organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'normalized_number' => Str::of($data['number'])->lower()->squish()->value()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['number' => 'Nomor surat sudah dipakai oleh pimpinan penerbit.']);
        }
        $letter->parties()->createMany([
            ['organizational_unit_id' => $sender->id, 'party_role' => 'SENDER', 'name_snapshot' => $this->unitName($sender)],
            ['organizational_unit_id' => $recipient->id, 'party_role' => 'RECIPIENT', 'name_snapshot' => $this->unitName($recipient)],
        ]);
        $letter->fillPartyMailboxes(now()->toDateString());

        return $letter;
    }

    private function storeFile(UploadedFile $upload, LeadershipApplication $application, int $actor, string $disk, array &$paths): StoredFile
    {
        $path = Storage::disk($disk)->putFile('leadership-applications/'.$application->id, $upload, 'private');
        if ($path === false) {
            throw ValidationException::withMessages(['files' => 'Berkas gagal disimpan. Coba unggah kembali.']);
        }
        $paths[] = $path;

        return StoredFile::query()->create([
            'disk' => $disk, 'storage_key' => $path, 'uploader_user_id' => $actor, 'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getMimeType(), 'size_bytes' => $upload->getSize(), 'visibility' => 'private',
            'checksum' => hash_file('sha256', $upload->getRealPath()),
        ]);
    }

    private function authorizeAction(Request $request, OrganizationalUnit $unit): void
    {
        abort_unless($request->session()->get('active_organizational_unit_id') === $unit->id && $unit->archived_at === null
            && $this->access->can($request->user(), $unit, 'letter.manage'), 403);
    }

    private function authorizeView(Request $request, LeadershipApplication $application): void
    {
        $active = $request->session()->get('active_organizational_unit_id');
        $party = $active === $application->applicant_id ? $application->applicant : ($active === $application->authority_id ? $application->authority : null);
        abort_unless($this->access->isAdmin($request->user()) || ($party !== null && $party->archived_at === null
            && ($active === $application->applicant_id || $application->status !== 'DRAFT')
            && $this->access->can($request->user(), $party, 'letter.view')), 403);
    }

    private function actions(Request $request, LeadershipApplication $application): array
    {
        $active = $request->session()->get('active_organizational_unit_id');
        if ($active === $application->applicant_id && $this->access->can($request->user(), $application->applicant, 'letter.manage')) {
            return in_array($application->status, ['DRAFT', 'REVISION'], true) ? ['submit'] : [];
        }
        if ($active === $application->authority_id && $this->access->can($request->user(), $application->authority, 'letter.manage')) {
            return match ($application->status) {
                'SUBMITTED' => ['accept', 'revise', 'reject'], 'PROCESSING' => ['issue', 'revise', 'reject'], default => [],
            };
        }

        return [];
    }

    private function unitName(OrganizationalUnit $unit): string
    {
        return $unit->legacy_name ?: strtoupper($unit->level).' '.$unit->organization_code;
    }
}
