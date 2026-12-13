<?php

namespace App\Http\Controllers;

use App\Models\LetterNumberingRule;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterNumberingRuleController extends Controller
{
    /**
     * Komponen format nomor surat yang dikenali.
     *
     * @var list<string>
     */
    private const TOKENS = [
        'urut', 'tingkat', 'kode', 'periode', 'banom', 'tahun_lahir', 'bulan',
        'bulan_romawi', 'tahun', 'tahun_2',
    ];

    /**
     * Aturan penomoran surat per banom dan aturan Surat Bersama.
     */
    public function index(Request $request): Response
    {
        $rules = LetterNumberingRule::query()
            ->orderByDesc('version')
            ->get()
            ->unique(fn (LetterNumberingRule $rule): string => $rule->scope.'|'.($rule->index_code_id ?? ''))
            ->values()
            ->map(fn (LetterNumberingRule $rule): array => [
                'scope' => $rule->scope,
                'index_code_id' => $rule->index_code_id,
                'number_format' => $rule->number_format,
                'sequence_scope' => $rule->sequence_scope,
                'reset_policy' => $rule->reset_policy,
                'minimum_digits' => $rule->minimum_digits,
                'version' => $rule->version,
            ])
            ->all();

        return Inertia::render('Dashboard/PersuratanPengaturan', [
            'rules' => $rules,
            'canManage' => app(Access::class)->hasAnyCapability($request->user(), 'setting.manage'),
        ]);
    }

    /**
     * Simpan aturan baru sebagai versi berikutnya.
     */
    public function update(Request $request, string $banom): RedirectResponse
    {
        abort_unless(in_array($banom, ['IPNU', 'IPPNU'], true), 404);

        $data = $request->validate([
            'number_format' => ['required', 'string', 'max:160'],
            'sequence_scope' => ['required', Rule::in(LetterNumberingRule::SEQUENCE_SCOPES)],
            'reset_policy' => ['required', Rule::in(LetterNumberingRule::RESET_POLICIES)],
            'minimum_digits' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        $error = $this->formatError($data['number_format'], $data['reset_policy']);

        if ($error !== null) {
            throw ValidationException::withMessages(['number_format' => $error]);
        }

        $latest = LetterNumberingRule::query()
            ->where('scope', $banom)
            ->whereNull('index_code_id')
            ->orderByDesc('version')
            ->first();

        LetterNumberingRule::query()->create([
            'scope' => $banom,
            'index_code_id' => null,
            'version' => ($latest?->version ?? 0) + 1,
            'number_format' => $data['number_format'],
            'sequence_scope' => $data['sequence_scope'],
            'reset_policy' => $data['reset_policy'],
            'minimum_digits' => $data['minimum_digits'],
        ]);

        return back();
    }

    private function formatError(string $format, string $resetPolicy): ?string
    {
        $format = trim($format);

        if ($format === '' || mb_strlen($format) > 160 || preg_match('/[\r\n\t]/', $format) === 1) {
            return 'Format nomor surat wajib satu baris, maksimal 160 karakter.';
        }

        preg_match_all('/\{([^{}]+)\}/', $format, $matches);
        $tokens = $matches[1] ?? [];

        if (preg_match('/[{}]/', preg_replace('/\{[^{}]+\}/', '', $format) ?? '') === 1) {
            return 'Kurung kurawal tidak lengkap.';
        }

        foreach ($tokens as $token) {
            if (! in_array($token, self::TOKENS, true)) {
                return 'Komponen format tidak dikenal: {'.$token.'}.';
            }
        }

        if (count(array_keys($tokens, 'urut', true)) !== 1) {
            return 'Sertakan tepat satu komponen {urut}.';
        }

        if (! in_array('kode', $tokens, true)) {
            return 'Sertakan komponen {kode}.';
        }

        if ($resetPolicy === 'YEAR' && ! in_array('tahun', $tokens, true) && ! in_array('tahun_2', $tokens, true)) {
            return 'Reset tahunan membutuhkan {tahun} atau {tahun_2}.';
        }

        if ($resetPolicy === 'TERM' && ! in_array('periode', $tokens, true)) {
            return 'Reset per periode membutuhkan {periode}.';
        }

        return null;
    }
}
