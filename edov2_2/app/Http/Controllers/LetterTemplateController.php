<?php

namespace App\Http\Controllers;

use App\Models\LetterIndexCode;
use App\Models\LetterTemplate;
use App\Models\User;
use App\Support\Access;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterTemplateController extends Controller
{
    /**
     * Template admin dan template privat milik akun.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $templates = LetterTemplate::query()
            ->active()
            ->where(function ($query) use ($user): void {
                $query->where('scope', 'ADMIN')
                    ->orWhere(function ($private) use ($user): void {
                        $private->where('scope', 'PRIVATE')->where('owner_user_id', $user->getKey());
                    });
            })
            ->with('indexCode:id,code,scope,category,name')
            ->orderBy('scope')
            ->orderBy('name')
            ->get()
            ->map(fn (LetterTemplate $template): array => [
                'id' => $template->getKey(),
                'name' => $template->name,
                'scope' => $template->scope,
                'is_owner' => $template->owner_user_id === $user->getKey(),
                'can_manage' => $this->canManage($user, $template),
                'index_code' => $template->indexCode?->only(['id', 'code', 'scope', 'category', 'name']),
                'document' => $template->document,
                'updated_at' => $template->updated_at?->toIso8601String(),
            ]);

        $indexCodes = LetterIndexCode::query()
            ->where('is_active', true)
            ->orderBy('scope')
            ->orderBy('category')
            ->orderBy('code')
            ->get(['id', 'scope', 'code', 'category', 'name']);

        return Inertia::render('Dashboard/TemplateSurat', [
            'templates' => $templates,
            'indexCodes' => $indexCodes,
            'canManageAdmin' => $this->canManageAdmin($user),
        ]);
    }

    /**
     * Katalog template admin untuk halaman publik (tanpa login).
     */
    public function publicIndex(Request $request): Response
    {
        $templates = LetterTemplate::query()
            ->active()
            ->where('scope', 'ADMIN')
            ->with('indexCode:id,code,scope,category,name')
            ->orderBy('name')
            ->get()
            ->map(fn (LetterTemplate $template): array => [
                'id' => $template->getKey(),
                'name' => $template->name,
                'scope' => $template->scope,
                'can_manage' => false,
                'index_code' => $template->indexCode?->only(['id', 'code', 'scope', 'category', 'name']),
                'document' => $template->document,
                'updated_at' => $template->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Public/TemplateSurat', ['templates' => $templates]);
    }

    /**
     * Editor template dashboard: muat template dari database bila ada.
     */
    public function editor(Request $request): Response|RedirectResponse
    {
        return $this->renderEditor($request, public: false);
    }

    /**
     * Editor salinan publik dari template admin.
     */
    public function publicEditor(Request $request): Response|RedirectResponse
    {
        return $this->renderEditor($request, public: true);
    }

    /**
     * Simpan dokumen template dari editor.
     */
    public function updateDocument(Request $request, LetterTemplate $template): RedirectResponse
    {
        abort_unless($this->canManage($request->user(), $template), 403);

        $data = $request->validate([
            'document' => ['required', 'array'],
        ]);

        if (isset($data['document']['title']) && is_string($data['document']['title'])) {
            $data['document']['title'] = TextNormalizer::pascal($data['document']['title']);
        }

        $template->update(['document' => $data['document']]);

        return back();
    }

    /**
     * Render editor dengan data template server.
     */
    private function renderEditor(Request $request, bool $public): Response|RedirectResponse
    {
        $id = $request->query('template');

        if (! is_string($id) || $id === '') {
            return redirect()->route($public ? 'template-surat' : 'persuratan.template-surat');
        }

        $template = LetterTemplate::query()->active()->with('indexCode:id,code,scope,category,name')->find($id);
        abort_if($template === null, 404);

        if ($template !== null && $public && $template->scope !== 'ADMIN') {
            $template = null;
        }

        if ($template !== null && ! $public) {
            abort_unless($this->canManage($request->user(), $template), 403);
        }

        return Inertia::render('Dashboard/TemplateSuratEditor', [
            'salinan' => $public,
            'publik' => $public,
            'templateData' => $template === null ? null : [
                'id' => $template->getKey(),
                'name' => $template->name,
                'scope' => $template->scope,
                'can_manage' => $public ? false : $this->canManage($request->user(), $template),
                'index_code' => $template->indexCode?->only(['id', 'code', 'scope', 'category', 'name']),
                'document' => $template->document,
                'updated_at' => $template->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Simpan template baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);
        $scope = $data['scope'];

        if ($scope === 'ADMIN' && ! $this->canManageAdmin($user)) {
            abort(403, 'Only application administrators may create admin templates.');
        }

        if ($scope === 'PRIVATE' && ! app(Access::class)->hasAnyCapability($user, 'letter.manage')) {
            abort(403, 'This account cannot manage private templates.');
        }

        $this->assertUniqueName($scope, $data['name'], $scope === 'PRIVATE' ? (int) $user->getKey() : null);

        $document = $data['document'] ?? [
            'title' => $data['name'],
            'pages' => [],
            'settings' => ['size' => 'A4', 'orientation' => 'portrait'],
        ];

        LetterTemplate::query()->create([
            'owner_user_id' => $scope === 'PRIVATE' ? $user->getKey() : null,
            'index_code_id' => $data['index_code_id'],
            'scope' => $scope,
            'name' => $data['name'],
            'normalized_name' => LetterTemplate::normalizeName($data['name']),
            'document' => $document,
            'archived_at' => null,
        ]);

        return back()->with('status', 'Template disimpan.');
    }

    /**
     * Perbarui nama, kode indeks, atau isi dokumen template.
     */
    public function update(Request $request, LetterTemplate $template): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user, $template), 403);

        $data = $this->validated($request, partial: true);

        if (isset($data['name']) && $data['name'] !== $template->name) {
            $this->assertUniqueName(
                $template->scope,
                $data['name'],
                $template->scope === 'PRIVATE' ? (int) $template->owner_user_id : null,
                $template->getKey(),
            );
            $data['normalized_name'] = LetterTemplate::normalizeName($data['name']);
        }

        $template->update($data);

        return back()->with('status', 'Template diperbarui.');
    }

    /**
     * Arsipkan template sehingga tidak tampil lagi di katalog.
     */
    public function destroy(Request $request, LetterTemplate $template): RedirectResponse
    {
        abort_unless($this->canManage($request->user(), $template), 403);

        $template->update(['archived_at' => now()]);

        return back()->with('status', 'Template diarsipkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        $data = $request->validate([
            'scope' => [$required, Rule::in(LetterTemplate::SCOPES)],
            'name' => [$required, 'string', 'max:100'],
            'index_code_id' => [$required, 'string', 'max:26', 'exists:letter_index_codes,id'],
            'document' => ['sometimes', 'array'],
        ]);

        if (isset($data['name'])) {
            $data['name'] = TextNormalizer::pascal((string) $data['name']) ?? '';

            if ($data['name'] === '') {
                throw ValidationException::withMessages(['name' => 'Template name is required.']);
            }
        }

        return $data;
    }

    private function assertUniqueName(string $scope, string $name, ?int $ownerId, ?string $ignoreId = null): void
    {
        $query = LetterTemplate::query()
            ->where('scope', $scope)
            ->where('normalized_name', LetterTemplate::normalizeName($name))
            ->whereNull('archived_at')
            ->when($scope === 'PRIVATE', fn ($builder) => $builder->where('owner_user_id', $ownerId))
            ->when($ignoreId !== null, fn ($builder) => $builder->where('id', '!=', $ignoreId));

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A template with this name already exists in that scope.',
            ]);
        }
    }

    private function canManageAdmin(User $user): bool
    {
        return app(Access::class)->hasAnyCapability($user, 'setting.manage');
    }

    private function canManage(User $user, LetterTemplate $template): bool
    {
        if ($template->scope === 'ADMIN') {
            return $this->canManageAdmin($user);
        }

        return (int) $template->owner_user_id === (int) $user->getKey();
    }
}
