<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterIndexCode;
use App\Models\LetterTemplate;
use App\Models\OrganizationalUnit;
use App\Support\Access;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterDraftController extends Controller
{
    /**
     * Halaman editor. Tanpa `?draft=` halaman tetap tampil tanpa dokumen.
     */
    public function edit(Request $request): Response
    {
        $letter = null;

        if ($request->filled('draft')) {
            $letter = Letter::query()->findOrFail($request->query('draft'));
            abort_unless($letter->isDraft(), 403);
            Gate::authorize('update', $letter);
        }

        return Inertia::render('Dashboard/PersuratanTulisBaru', [
            'letter' => $letter === null ? null : $this->payload($letter),
            'recipientOptions' => fn () => $letter === null ? [] : OrganizationalUnit::query()->active()
                ->whereKeyNot($letter->draft_organizational_unit_id)
                ->with('address:id,name')->orderBy('legacy_name')->orderBy('id')->get()
                ->map(fn (OrganizationalUnit $unit): array => [
                    'value' => $unit->getKey(),
                    'label' => $unit->legacy_name ?: trim(strtoupper($unit->level).' '.$unit->organization_code.' '.$unit->address?->name),
                ]),
        ]);
    }

    /**
     * Buat draf baru dari template atau dari nol.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organizational_unit_id' => ['required', 'string', 'max:26', 'exists:organizational_units,id'],
            'template_id' => ['nullable', 'string', 'max:26', 'exists:letter_templates,id'],
            'index_code_id' => ['nullable', 'string', 'max:26', 'exists:letter_index_codes,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'letter_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (array_key_exists('subject', $data)) {
            $data['subject'] = TextNormalizer::pascal($data['subject']);
        }

        $user = $request->user();
        $unit = OrganizationalUnit::query()->active()->findOrFail($data['organizational_unit_id']);

        abort_unless(app(Access::class)->can($user, $unit, 'letter.manage'), 403);

        $template = null;

        if (! empty($data['template_id'])) {
            $template = LetterTemplate::query()->active()->with('indexCode')->findOrFail($data['template_id']);
            $allowed = $template->scope === 'ADMIN' || (int) $template->owner_user_id === (int) $user->getKey();

            if (! $allowed) {
                abort(403, 'This template belongs to another account.');
            }
        }

        $indexCodeId = $data['index_code_id'] ?? $template?->index_code_id;

        if ($indexCodeId !== null) {
            $indexCode = LetterIndexCode::query()->findOrFail($indexCodeId);

            if (! $indexCode->is_active) {
                throw ValidationException::withMessages(['index_code_id' => 'The index code is not active.']);
            }
        }

        $document = $template?->document ?? [
            'title' => $data['subject'] ?? 'Surat baru',
            'pages' => [],
            'settings' => ['size' => 'A4', 'orientation' => 'portrait'],
        ];

        $letter = Letter::query()->create([
            'template_id' => $template?->getKey(),
            'created_by_user_id' => $user->getKey(),
            'draft_organizational_unit_id' => $unit->getKey(),
            'status' => 'DRAFT',
            'document' => $document,
            'draft_form_data' => [
                'organizational_unit_id' => $unit->getKey(),
                'template_id' => $template?->getKey(),
            ],
            'index_code_id' => $indexCodeId,
            'subject' => $data['subject'] ?? null,
            'letter_date' => $data['letter_date'] ?? null,
        ]);

        return redirect()
            ->route('persuratan.tulis-baru', ['draft' => $letter->getKey()])
            ->with('status', 'Draf surat dibuat.');
    }

    /**
     * Simpan dokumen dan metadata draf.
     */
    public function update(Request $request, Letter $letter): RedirectResponse
    {
        abort_unless($letter->isDraft(), 403);
        Gate::authorize('update', $letter);

        $data = $request->validate([
            'document' => ['required', 'array'],
            'subject' => ['nullable', 'string', 'max:255'],
            'letter_date' => ['nullable', 'date_format:Y-m-d'],
            'index_code_id' => ['nullable', 'string', 'max:26', 'exists:letter_index_codes,id'],
            'updated_at' => ['nullable', 'string', 'max:40'],
        ]);

        if (array_key_exists('subject', $data)) {
            $data['subject'] = TextNormalizer::pascal($data['subject']);
        }

        if (isset($data['updated_at']) && $data['updated_at'] !== $letter->updated_at?->toIso8601String()) {
            throw ValidationException::withMessages([
                'document' => 'This draft changed elsewhere. Reload the page before saving again.',
            ]);
        }

        if (! empty($data['index_code_id'])) {
            $indexCode = LetterIndexCode::query()->findOrFail($data['index_code_id']);

            if (! $indexCode->is_active) {
                throw ValidationException::withMessages(['index_code_id' => 'The index code is not active.']);
            }
        }

        $letter->update([
            'document' => $data['document'],
            'subject' => $data['subject'] ?? $letter->subject,
            'letter_date' => $data['letter_date'] ?? $letter->letter_date,
            'index_code_id' => $data['index_code_id'] ?? $letter->index_code_id,
        ]);

        return back()->with('status', 'Draf disimpan.');
    }

    /**
     * Hapus draf yang belum terbit.
     */
    public function destroy(Request $request, Letter $letter): RedirectResponse
    {
        abort_unless($letter->isDraft(), 403);
        Gate::authorize('delete', $letter);

        $letter->delete();

        return redirect()
            ->route('persuratan.keluar')
            ->with('status', 'Draf dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Letter $letter): array
    {
        return [
            'id' => $letter->getKey(),
            'document' => $letter->document,
            'subject' => $letter->subject,
            'letter_date' => $letter->letter_date?->toDateString(),
            'index_code_id' => $letter->index_code_id,
            'index_code' => $letter->indexCode?->only(['id', 'code', 'name']),
            'unit' => [
                'id' => $letter->draft_organizational_unit_id,
                'name' => $letter->draftUnit?->legacy_name,
            ],
            'updated_at' => $letter->updated_at?->toIso8601String(),
            'berkas' => ($attachment = $letter->attachments()
                ->where('role', 'FINAL_PDF')
                ->with('file:id,original_name')
                ->orderByDesc('created_at')
                ->first()) === null ? null : [
                    'id' => $attachment->getKey(),
                    'role' => $attachment->role,
                    'name' => $attachment->file?->original_name,
                    'url' => route('persuratan.berkas.download', [
                        'letter' => $letter->getKey(),
                        'attachment' => $attachment->getKey(),
                    ]),
                ],
        ];
    }
}
