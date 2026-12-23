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

    public function start(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): RedirectResponse
    {
        abort_unless($term->organizational_unit_id === $unit->id && $unit->archived_at === null, 404);
        $this->authorizeAction($request, $unit);
        $kind = $request->validate(['kind' => ['required', Rule::in(array_keys(LeadershipApplication::LEVELS))]])['kind'];
        $authority = $this->rules->authority($unit, $kind);
        if ($authority === null) {
            throw ValidationException::withMessages(['kind' => 'Pimpinan tujuan belum dapat ditentukan. Periksa wilayah dan banom pimpinan.']);
        }

        $application = DB::transaction(function () use ($unit, $term, $kind, $authority): LeadershipApplication {
            $term = LeadershipTerm::query()->lockForUpdate()->findOrFail($term->id);
            $existing = LeadershipApplication::query()->where('leadership_term_id', $term->id)->where('kind', $kind)
                ->where('status', '!=', 'REJECTED')->latest('id')->first();
            if ($existing !== null) {
                return $existing;
            }
            if ($kind === 'RATIFICATION' && ($term->approval_letter_file_id !== null || filled($term->approval_letter_number))) {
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
        $recommendation = $this->rules->recommendation($application);
        $current = $this->actions($request, $application);
        $eventRows = $application->events()->with('actor:id,name')->orderByDesc('id')->get()->map(fn (LeadershipApplicationEvent $event): array => [
            'id' => $event->id, 'action' => $event->action, 'note' => $event->note, 'actor' => $event->actor?->name,
            'date' => $event->created_at->toIso8601String(), 'files' => collect($event->attachments ?? [])->map(
                fn (array $file, $key): array => [
                    ...$file, 'url' => route('persuratan.pengajuan.file', [$application, $event, $key]),
                ],
            )->values(),
        ]);
        $requestLetter = Letter::query()->find($application->request_letter_id);
        $resultLetter = Letter::query()->find($application->result_letter_id);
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
                'inbox_url' => route($request->session()->get('active_organizational_unit_id') === $application->authority_id ? 'persuratan.masuk' : 'persuratan.keluar'),
            ],
            'actions' => $current,
            'recommendation' => $recommendation === null ? null : ['id' => $recommendation->result_letter_id, 'number' => Letter::query()->findOrFail($recommendation->result_letter_id)->full_number],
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
                    if ($application->kind === 'RATIFICATION' && ($term->approval_letter_file_id !== null || filled($term->approval_letter_number))) {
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
                $application->events()->create(['actor_id' => $actor, 'action' => $state, 'note' => $data['note'] ?? null, 'attachments' => $attachments]);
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
        return $application->events()->where('action', 'SUBMITTED')->latest('id')->first()?->attachments ?? [];
    }

    private function collectAttachments(LeadershipApplication $application, array $checklist, array $data, int $actor, string $disk, array &$paths): array
    {
        $evidence = $this->latestAttachments($application);
        $recommendation = $this->rules->recommendation($application);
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
                if ($item['source'] === 'UPLOAD' || $recommendation === null || $recommendation->result_letter_id !== $link) {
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
        $name = $application->kind === 'RECOMMENDATION' ? 'Rekomendasi' : 'Pengesahan';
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
