<?php

namespace App\Http\Controllers;

use App\Models\LetterArchiveEntry;
use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Ringkasan organisasi dari data server.
     */
    public function index(Request $request): Response
    {
        // Tanpa pimpinan aktif, dashboard selalu jatuh ke ruang pribadi.
        // Ini menyamakan tampilan setelah login dengan tampilan setelah
        // keluar dari ruang pimpinan.
        if ($request->session()->get('dashboard_mode') !== 'ORGANIZATION'
            || ! $request->session()->has('active_organizational_unit_id')) {
            $request->session()->put('dashboard_mode', 'PERSONAL');

            return app(PribadiController::class)->beranda($request);
        }

        $members = Member::query()->active()->with('address')->get();
        $incoming = LetterArchiveEntry::query()->where('direction', 'INCOMING')->count();
        $outgoing = LetterArchiveEntry::query()->where('direction', 'OUTGOING')->count();

        $recent = LetterArchiveEntry::query()
            ->with('letter:id,subject,full_number,letter_date')
            ->orderByDesc('sent_or_received_date')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $agenda = TrainingEvent::query()
            ->with('trainingType:id,code,name')
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        $groups = TrainingEnrollment::query()
            ->where('training_enrollments.status', TrainingEnrollment::STATUS_OK)
            ->join('training_events', 'training_events.id', '=', 'training_enrollments.training_event_id')
            ->join('training_types', 'training_types.id', '=', 'training_events.training_type_id')
            ->get(['training_types.code as code', 'training_enrollments.member_id as member_id']);

        $sets = ['MAKESTA' => [], 'LAKMUD' => [], 'Lainnya' => []];
        foreach ($groups as $row) {
            $code = strtoupper((string) $row->code);
            $key = isset($sets[$code]) && $code !== 'Lainnya' ? $code : 'Lainnya';
            $sets[$key][$row->member_id] = true;
        }

        $kecamatan = $members
            ->map(function (Member $member): ?string {
                $address = $member->address;
                while ($address !== null && $address->level !== 'kecamatan') {
                    $address = $address->parent;
                }

                return $address?->name;
            })
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(8)
            ->map(fn (int $total, string $name): array => ['name' => $name, 'total' => $total])
            ->values()
            ->all();

        return Inertia::render('Dashboard/Ringkasan', [
            'kpis' => [
                ['label' => 'Surat Masuk', 'value' => $incoming, 'hint' => 'Arsip masuk tercatat', 'icon' => 'ph-envelope-simple', 'tone' => 'brand'],
                ['label' => 'Surat Keluar', 'value' => $outgoing, 'hint' => 'Arsip keluar tercatat', 'icon' => 'ph-paper-plane-tilt', 'tone' => 'info'],
                ['label' => 'Jumlah Anggota', 'value' => $members->count(), 'hint' => 'IPNU '.$members->where('gender', Member::genderForBanom('IPNU'))->count().' · IPPNU '.$members->where('gender', Member::genderForBanom('IPPNU'))->count(), 'icon' => 'ph-users-three', 'tone' => 'violet'],
            ],
            'pengkaderan' => collect($sets)->map(fn (array $members, string $label): array => ['label' => $label, 'value' => count($members)])->values()->all(),
            'recentLetters' => $recent->map(fn (LetterArchiveEntry $entry): array => [
                'id' => $entry->getKey(),
                'direction' => $entry->direction,
                'subject' => $entry->letter?->subject,
                'number' => $entry->letter?->full_number ?? $entry->local_reference_number,
                'date' => $entry->sent_or_received_date?->toDateString() ?? $entry->created_at?->toDateString(),
                'status' => $entry->status,
            ])->all(),
            'agenda' => $agenda->map(fn (TrainingEvent $event): array => [
                'id' => $event->getKey(),
                'title' => $event->trainingType?->code,
                'date' => $event->start_date?->toDateString(),
                'meta' => $event->location.' · '.$event->duration_days.' hari',
            ])->all(),
            'distribution' => $kecamatan,
            'totalMembers' => $members->count(),
            'today' => now()->locale('id')->isoFormat('dddd, D MMMM Y'),
        ]);
    }
}
