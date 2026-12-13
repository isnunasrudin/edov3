<?php

namespace App\Http\Controllers;

use App\Models\LetterArchiveEntry;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class LetterArchiveController extends Controller
{
    /**
     * Arsip surat pada semua pimpinan yang boleh dilihat akun.
     */
    public function index(Request $request): Response
    {
        return $this->render($request, $request->query('jenis') === 'keluar' ? 'OUTGOING' : 'INCOMING');
    }

    /**
     * Daftar surat masuk.
     */
    public function incoming(Request $request): Response
    {
        return $this->render($request, 'INCOMING');
    }

    /**
     * Daftar surat keluar.
     */
    public function outgoing(Request $request): Response
    {
        return $this->render($request, 'OUTGOING');
    }

    private function render(Request $request, ?string $direction): Response
    {
        $units = $this->visibleUnits($request);

        $query = LetterArchiveEntry::query()
            ->whereIn('organizational_unit_id', $units->pluck('id'))
            ->with([
                'letter:id,subject,full_number,letter_date,number_source',
                'organizationalUnit:id,legacy_name,level',
            ])
            ->orderByDesc('sent_or_received_date')
            ->orderByDesc('id')
            ->limit(100);

        if ($direction !== null) {
            $query->where('direction', $direction);
        }

        $entries = $query->get()->map(fn (LetterArchiveEntry $entry): array => [
            'id' => $entry->getKey(),
            'direction' => $entry->direction,
            'status' => $entry->status,
            'date' => $entry->sent_or_received_date?->toDateString(),
            'unit' => [
                'id' => $entry->organizational_unit_id,
                'name' => $entry->organizationalUnit?->legacy_name,
            ],
            'letter' => [
                'id' => $entry->letter?->getKey(),
                'subject' => $entry->letter?->subject,
                'number' => $entry->letter?->full_number,
                'letter_date' => $entry->letter?->letter_date?->toDateString(),
                'number_source' => $entry->letter?->number_source,
            ],
        ]);

        return Inertia::render('Dashboard/Persuratan', [
            'jenis' => $direction === 'OUTGOING' ? 'keluar' : 'masuk',
            'entries' => $entries,
            'units' => $units,
        ]);
    }

    /**
     * Pimpinan tempat akun punya kemampuan melihat surat.
     *
     * @return Collection<int, array<string, string>>
     */
    private function visibleUnits(Request $request): Collection
    {
        $access = app(Access::class);

        return $access->units($request->user())
            ->filter(fn (array $row): bool => in_array('letter.view', $row['capabilities'], true))
            ->map(fn (array $row): array => [
                'id' => $row['unit']->getKey(),
                'name' => $row['unit']->legacy_name,
                'level' => $row['unit']->level,
                'organization_code' => $row['unit']->organization_code,
            ])
            ->values();
    }
}
