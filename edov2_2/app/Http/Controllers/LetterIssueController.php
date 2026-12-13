<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\OrganizationalUnit;
use App\Support\Access;
use App\Support\LetterIssuance;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LetterIssueController extends Controller
{
    /**
     * Terbitkan draf menjadi surat bernomor.
     */
    public function store(Request $request, Letter $letter): RedirectResponse
    {
        $data = $request->validate([
            'organizational_unit_id' => ['required', 'string', 'max:26', 'exists:organizational_units,id'],
            'joint_partner_id' => ['nullable', 'string', 'max:26', 'exists:organizational_units,id'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        Gate::authorize('issue', $letter);

        $access = app(Access::class);
        $user = $request->user();

        $publisher = OrganizationalUnit::query()->active()->findOrFail($data['organizational_unit_id']);
        $partner = isset($data['joint_partner_id'])
            ? OrganizationalUnit::query()->active()->find($data['joint_partner_id'])
            : null;

        abort_unless($access->can($user, $publisher, 'letter.manage'), 403);

        if ($partner !== null) {
            abort_unless($access->can($user, $partner, 'letter.manage'), 403);
        }

        try {
            $issued = app(LetterIssuance::class)->issue(
                $letter,
                $publisher,
                $partner,
                $data['idempotency_key'] ?? null,
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['letter' => $exception->getMessage()]);
        }

        return back()->with('status', 'Letter issued: '.$issued->full_number);
    }
}
