<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterIndexCode;
use App\Models\LetterNumberingRule;
use App\Models\LetterTemplate;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterIndexCodeController extends Controller
{
    /**
     * Katalog kode indeks untuk halaman Data Master.
     */
    public function index(): Response
    {
        $indexCodes = LetterIndexCode::query()
            ->withCount(['templates', 'numberingRules', 'letters'])
            ->orderBy('scope')
            ->orderBy('category')
            ->orderBy('code')
            ->get()
            ->map(fn (LetterIndexCode $code): array => [
                'id' => $code->getKey(),
                'scope' => $code->scope,
                'code' => $code->code,
                'category' => $code->category,
                'name' => $code->name,
                'is_active' => $code->is_active,
                'is_used' => ($code->templates_count + $code->numbering_rules_count + $code->letters_count) > 0,
            ]);

        return Inertia::render('Dashboard/JenisSurat', [
            'indexCodes' => $indexCodes,
        ]);
    }

    /**
     * Tambah kode indeks baru.
     */
    public function store(Request $request): RedirectResponse
    {
        LetterIndexCode::query()->create($this->validated($request));

        return back()->with('status', 'Kode indeks disimpan.');
    }

    /**
     * Perbarui kode indeks. Kode, lingkup, dan kategori terkunci bila sudah dipakai.
     */
    public function update(Request $request, LetterIndexCode $indexCode): RedirectResponse
    {
        $data = $this->validated($request, $indexCode);

        if ($this->isReferenced($indexCode) && (
            $data['code'] !== $indexCode->code
            || $data['scope'] !== $indexCode->scope
            || $data['category'] !== $indexCode->category
        )) {
            throw ValidationException::withMessages([
                'code' => 'Kode yang sudah dipakai tidak dapat diubah kode, lingkup, atau kategorinya. Nonaktifkan saja.',
            ]);
        }

        $indexCode->update($data);

        return back()->with('status', 'Kode indeks diperbarui.');
    }

    /**
     * Hapus kode indeks yang belum dirujuk.
     */
    public function destroy(LetterIndexCode $indexCode): RedirectResponse
    {
        if ($this->isReferenced($indexCode)) {
            throw ValidationException::withMessages([
                'code' => 'Kode sudah dipakai; nonaktifkan saja.',
            ]);
        }

        $indexCode->delete();

        return back()->with('status', 'Kode indeks dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LetterIndexCode $indexCode = null): array
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(LetterIndexCode::SCOPES)],
            'category' => ['required', Rule::in(LetterIndexCode::CATEGORIES)],
            'code' => ['required', 'string', 'max:24', 'regex:/^[A-Za-z0-9][A-Za-z0-9. -]{0,23}$/'],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $data['code'] = trim((string) $data['code']);
        $data['name'] = TextNormalizer::pascal((string) $data['name']) ?? '';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if (($data['scope'] === 'JOINT') !== ($data['category'] === 'JOINT')) {
            throw ValidationException::withMessages([
                'category' => 'Kode bersama wajib memakai lingkup dan kategori JOINT.',
            ]);
        }

        $duplicate = LetterIndexCode::query()
            ->where('scope', $data['scope'])
            ->where('code', $data['code'])
            ->when($indexCode !== null, fn ($query) => $query->where('id', '!=', $indexCode->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'code' => 'Kode sudah ada pada lingkup itu.',
            ]);
        }

        return $data;
    }

    /**
     * Apakah kode sudah dipakai template, aturan penomoran, atau surat.
     */
    private function isReferenced(LetterIndexCode $indexCode): bool
    {
        return LetterTemplate::query()->where('index_code_id', $indexCode->getKey())->exists()
            || LetterNumberingRule::query()->where('index_code_id', $indexCode->getKey())->exists()
            || Letter::query()->where('index_code_id', $indexCode->getKey())->exists();
    }
}
