<?php

namespace App\Http\Controllers;

use App\Models\LeadershipApplication;
use App\Support\LeadershipApplicationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeadershipApplicationSettingsController extends Controller
{
    public function index(LeadershipApplicationRules $rules): Response
    {
        $checklists = [];
        foreach (LeadershipApplication::LEVELS as $kind => $levels) {
            foreach ($levels as $level) {
                foreach (['IPNU', 'IPPNU'] as $banom) {
                    $checklists[] = compact('kind', 'level', 'banom') + ['items' => $rules->checklist($kind, $level, $banom)];
                }
            }
        }

        return Inertia::render('Dashboard/PersuratanChecklist', ['checklists' => $checklists, 'saveUrl' => route('persuratan.checklist.update')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(LeadershipApplication::LEVELS))],
            'level' => ['required', Rule::in(['pr', 'pk', 'pac'])],
            'banom' => ['required', Rule::in(['IPNU', 'IPPNU'])],
            'items' => ['present', 'array', 'list', 'max:30'],
            'items.*' => ['required', 'array:name,required,source'],
            'items.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'items.*.required' => ['required', 'boolean'],
            'items.*.source' => ['required', Rule::in(['UPLOAD', 'LINK', 'EITHER'])],
        ]);
        if (! in_array($data['level'], LeadershipApplication::LEVELS[$data['kind']], true)) {
            throw ValidationException::withMessages(['level' => 'Tingkat ini tidak berlaku untuk jenis pengajuan tersebut.']);
        }
        $items = array_map(fn (array $item): array => [...$item, 'required' => (bool) $item['required']], $data['items']);
        if (($data['kind'] !== 'RATIFICATION' || $data['level'] === 'pac') && collect($items)->contains(fn ($item) => $item['source'] !== 'UPLOAD')) {
            throw ValidationException::withMessages(['items' => 'Tautan Rekomendasi PAC hanya tersedia untuk pengesahan PR dan PK.']);
        }
        DB::table('leadership_application_checklists')->upsert([
            ['kind' => $data['kind'], 'level' => $data['level'], 'banom' => $data['banom'], 'items' => json_encode($items, JSON_THROW_ON_ERROR)],
        ], ['kind', 'level', 'banom'], ['items']);

        return back()->with('status', 'Checklist pengajuan disimpan.');
    }
}
