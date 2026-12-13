<?php

namespace App\Http\Controllers;

use App\Models\CertificateNumberingRule;
use App\Support\Access;
use App\Support\CertificateNumbering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CertificateNumberingRuleController extends Controller
{
    /**
     * Pengaturan format nomor sertifikat per banom.
     *
     * Yang dikirim adalah versi terbaru tiap banom; versi lama tetap
     * tersimpan untuk nomor yang sudah terbit.
     */
    public function index(Request $request): Response
    {
        $rules = CertificateNumberingRule::query()
            ->orderByDesc('version')
            ->get()
            ->unique('organization_code')
            ->values()
            ->map(fn (CertificateNumberingRule $rule): array => [
                'organization_code' => $rule->organization_code,
                'version' => $rule->version,
                'number_format' => $rule->number_format,
                'reset_policy' => $rule->reset_policy,
                'minimum_digits' => $rule->minimum_digits,
            ])
            ->all();

        return Inertia::render('Dashboard/NomorSertifikatPengaturan', [
            'rules' => $rules,
            'canManage' => app(Access::class)->hasAnyCapability($request->user(), 'setting.manage'),
        ]);
    }

    /**
     * Simpan aturan baru sebagai versi berikutnya.
     */
    public function update(Request $request, string $banom): RedirectResponse
    {
        abort_unless(in_array($banom, CertificateNumbering::BANOMS, true), 404);

        $data = $request->validate([
            'number_format' => ['required', 'string', 'max:160'],
            'reset_policy' => ['required', Rule::in([CertificateNumberingRule::RESET_YEAR, CertificateNumberingRule::RESET_TERM])],
            'minimum_digits' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        $error = app(CertificateNumbering::class)->formatError($data['number_format'], $data['reset_policy']);

        if ($error !== null) {
            throw ValidationException::withMessages(['number_format' => $error]);
        }

        $latest = CertificateNumberingRule::query()
            ->where('organization_code', $banom)
            ->orderByDesc('version')
            ->first();

        $unchanged = $latest !== null
            && $latest->number_format === $data['number_format']
            && $latest->reset_policy === $data['reset_policy']
            && $latest->minimum_digits === $data['minimum_digits'];

        if (! $unchanged) {
            CertificateNumberingRule::query()->create([
                'organization_code' => $banom,
                'version' => ($latest?->version ?? 0) + 1,
                'number_format' => $data['number_format'],
                'reset_policy' => $data['reset_policy'],
                'minimum_digits' => $data['minimum_digits'],
            ]);
        }

        return back();
    }
}
