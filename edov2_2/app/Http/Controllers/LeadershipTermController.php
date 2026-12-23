<?php

namespace App\Http\Controllers;

use App\Models\LeadershipApplication;
use App\Models\LeadershipTerm;
use App\Models\Letter;
use App\Models\OrganizationalUnit;
use App\Models\StoredFile;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadershipTermController extends Controller
{
    public function store(Request $request, OrganizationalUnit $unit): RedirectResponse
    {
        $this->authorizeManage($request, $unit);

        $data = $this->validated($request, $unit);
        $start = $data['start_date'];
        $end = $data['end_date'];
        $termNumber = $data['term_number'] ?? null;
        $this->assertNoConflict($unit, $start, $end, $termNumber);

        DB::transaction(function () use ($request, $unit, $data, $start, $end, $termNumber): void {
            $term = $unit->leadershipTerms()->create([
                'start_date' => $start,
                'end_date' => $end,
                'term_number' => $termNumber,
                'approval_letter_number' => $data['approval_letter_number'] ?? null,
                'is_active' => false,
            ]);

            if ($request->hasFile('approval_letter')) {
                $term->update(['approval_letter_file_id' => $this->storeApprovalLetter($request, $unit)->getKey()]);
            }
        });

        return back();
    }

    public function update(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): RedirectResponse
    {
        $this->authorizeManage($request, $unit);
        abort_unless($term->organizational_unit_id === $unit->getKey(), 404);

        $data = $this->validated($request, $unit, $term);
        $hasDates = ($data['start_date'] ?? null) !== null && ($data['end_date'] ?? null) !== null;
        $start = $hasDates ? $data['start_date'] : $term->start_date->toDateString();
        $end = $hasDates ? $data['end_date'] : $term->end_date->toDateString();
        $termNumber = array_key_exists('term_number', $data) ? $data['term_number'] : $term->term_number;
        $letterNumber = array_key_exists('approval_letter_number', $data)
            ? $data['approval_letter_number']
            : $term->approval_letter_number;

        $changesDates = $start !== $term->start_date->toDateString() || $end !== $term->end_date->toDateString();
        $changesApproval = $request->hasFile('approval_letter') || $request->boolean('remove_approval_letter') || $letterNumber !== $term->approval_letter_number;
        if (($changesDates || $changesApproval) && LeadershipApplication::query()->where('leadership_term_id', $term->id)
            ->where('status', '!=', 'REJECTED')->when(! $changesDates, fn ($query) => $query->where('kind', 'RATIFICATION'))->exists()) {
            throw ValidationException::withMessages(['periode' => 'Tanggal atau Surat Pengesahan tidak dapat diubah ketika terkait pengajuan.']);
        }

        if ($hasDates || array_key_exists('term_number', $data)) {
            $this->assertNoConflict($unit, $start, $end, $termNumber, $term);
        }

        $oldFile = $term->approvalLetter;
        $updates = [
            'start_date' => $start,
            'end_date' => $end,
            'term_number' => $termNumber,
            'approval_letter_number' => $letterNumber,
        ];

        if ($request->hasFile('approval_letter')) {
            $updates['approval_letter_file_id'] = $this->storeApprovalLetter($request, $unit)->getKey();
        } elseif ($request->boolean('remove_approval_letter')) {
            $updates['approval_letter_file_id'] = null;
        }

        DB::transaction(function () use ($request, $unit, $term, $updates): void {
            $term->update($updates);

            if ($request->boolean('set_active')) {
                $unit->setActiveTerm($term);
            }
        });

        if ($oldFile !== null && $term->approval_letter_file_id !== $oldFile->getKey()) {
            $this->deleteUnusedLetter($oldFile);
        }

        return back();
    }

    public function destroy(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): RedirectResponse
    {
        $this->authorizeManage($request, $unit);
        abort_unless($term->organizational_unit_id === $unit->getKey(), 404);

        $file = $term->approvalLetter;

        DB::transaction(function () use ($term): void {
            LeadershipTerm::query()->lockForUpdate()->findOrFail($term->id);
            if (LeadershipApplication::query()->where('leadership_term_id', $term->id)->exists()) {
                throw ValidationException::withMessages(['periode' => 'Periode yang terkait riwayat pengajuan tidak dapat dihapus.']);
            }
            if ($term->memberships()->exists()) {
                throw ValidationException::withMessages([
                    'periode' => 'Kosongkan keanggotaan terlebih dahulu pada periode ini.',
                ]);
            }

            $term->delete();
        });

        if ($file !== null) {
            $this->deleteUnusedLetter($file);
        }

        return back();
    }

    public function activate(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): RedirectResponse
    {
        $this->authorizeManage($request, $unit);
        abort_unless($term->organizational_unit_id === $unit->getKey(), 404);

        DB::transaction(fn () => $unit->setActiveTerm($term));

        return back();
    }

    public function letter(Request $request, OrganizationalUnit $unit, LeadershipTerm $term): StreamedResponse
    {
        abort_unless($term->organizational_unit_id === $unit->getKey(), 404);

        $file = $term->approvalLetter;
        abort_if($file === null, 404);
        $resultId = LeadershipApplication::query()->where('leadership_term_id', $term->id)->where('kind', 'RATIFICATION')->where('status', 'ISSUED')->value('result_letter_id');
        if ($resultId !== null) {
            Gate::authorize('view', Letter::query()->findOrFail($resultId));
        }
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name, [
            'Content-Type' => $file->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, OrganizationalUnit $unit, ?LeadershipTerm $term = null): array
    {
        $aliases = $this->normalizeAliases($request);

        $required = $term === null ? 'required' : 'nullable';
        $rule = [
            'start_date' => [$required, 'required_with:end_date', 'date_format:Y-m-d'],
            'end_date' => [$required, 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'term_number' => ['nullable', 'integer', 'min:1', 'max:3999'],
            'approval_letter_number' => ['nullable', 'string', 'max:255'],
            'approval_letter' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'remove_approval_letter' => ['sometimes', 'boolean'],
            'set_active' => ['sometimes', 'boolean'],
        ];

        if ($term === null) {
            $rule['start_date'] = ['required', 'date_format:Y-m-d'];
            $rule['end_date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'];
        }

        try {
            return $request->validate($rule);
        } catch (ValidationException $exception) {
            $validator = $exception->validator;

            foreach ($aliases as $canonical => $alias) {
                if ($validator->errors()->has($canonical)) {
                    foreach ($validator->errors()->get($canonical) as $message) {
                        $validator->errors()->add($alias, $message);
                    }
                }
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, string>
     */
    private function normalizeAliases(Request $request): array
    {
        $aliases = [];

        if (! $request->exists('start_date') && $request->filled('from')) {
            $request->merge(['start_date' => $request->input('from')]);
            $aliases['start_date'] = 'from';
        }
        if (! $request->exists('end_date') && $request->filled('until')) {
            $request->merge(['end_date' => $request->input('until')]);
            $aliases['end_date'] = 'until';
        }
        if (! $request->hasFile('approval_letter') && $request->hasFile('surat_pengesahan')) {
            $request->files->set('approval_letter', $request->file('surat_pengesahan'));
            $aliases['approval_letter'] = 'surat_pengesahan';
        }
        if (! $request->exists('approval_letter_number') && $request->filled('surat_pengesahan_number')) {
            $request->merge(['approval_letter_number' => $request->input('surat_pengesahan_number')]);
            $aliases['approval_letter_number'] = 'surat_pengesahan_number';
        }

        return $aliases;
    }

    private function assertNoConflict(
        OrganizationalUnit $unit,
        string $start,
        string $end,
        ?int $termNumber,
        ?LeadershipTerm $ignore = null,
    ): void {
        if ($termNumber !== null) {
            $duplicate = LeadershipTerm::query()
                ->where('organizational_unit_id', $unit->getKey())
                ->where('term_number', $termNumber)
                ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'term_number' => 'Urutan kepengurusan ke-'.$termNumber.' sudah tercatat pada periode lain di pimpinan ini.',
                ]);
            }
        }

        $overlap = LeadershipTerm::query()
            ->where('organizational_unit_id', $unit->getKey())
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang periode beririsan dengan periode lain di pimpinan ini.',
            ]);
        }
    }

    private function authorizeManage(Request $request, OrganizationalUnit $unit): void
    {
        abort_unless(app(Access::class)->can($request->user(), $unit, 'unit.manage'), 403);
    }

    private function storeApprovalLetter(Request $request, OrganizationalUnit $unit): StoredFile
    {
        $upload = $request->file('approval_letter');
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('approval-letters/'.$unit->getKey(), $upload);

        return StoredFile::query()->create([
            'uploader_user_id' => $request->user()->getKey(),
            'disk' => $disk,
            'storage_key' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType() ?? 'application/octet-stream',
            'size_bytes' => $upload->getSize() ?? 0,
            'checksum' => hash_file('sha256', $upload->getRealPath()),
            'visibility' => 'private',
        ]);
    }

    private function deleteUnusedLetter(StoredFile $file): void
    {
        if (LeadershipTerm::query()->where('approval_letter_file_id', $file->getKey())->exists()) {
            return;
        }

        Storage::disk($file->disk)->delete($file->storage_key);
        $file->delete();
    }
}
