<?php

namespace App\Http\Controllers;

use App\Models\CertificateNumber;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Support\Access;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CertificateNumberController extends Controller
{
    /**
     * Daftar nomor sertifikat lintas event.
     *
     * Hanya event dengan peserta disetujui yang dikirim, beserta nomor aktif
     * dan banom penyelenggara agar penerbitan dapat dilakukan dari satu layar.
     */
    public function index(Request $request): Response
    {
        $access = app(Access::class);
        $query = TrainingEvent::query()
            ->with([
                'trainingType:id,code,name',
                'organizationalUnits:id,legacy_name,organization_code',
            ])
            ->whereHas('enrollments', fn ($builder) => $builder->where('status', TrainingEnrollment::STATUS_OK));

        if (! $access->isAdmin($request->user())) {
            $unitIds = $access->units($request->user())
                ->filter(fn (array $row): bool => in_array('event.view', $row['capabilities'], true))
                ->map(fn (array $row): string => $row['unit']->getKey())
                ->values()
                ->all();

            $unitIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereHas('organizationalUnits', fn ($builder) => $builder->whereIn('organizational_units.id', $unitIds));
        }

        $events = $query->orderBy('start_date')->get();

        $enrollments = TrainingEnrollment::query()
            ->with('member:id,name,gender')
            ->whereIn('training_event_id', $events->pluck('id'))
            ->where('status', TrainingEnrollment::STATUS_OK)
            ->orderBy('created_at')
            ->get();

        $certificates = CertificateNumber::query()
            ->active()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->keyBy('enrollment_id');

        $enrollmentsByEvent = $enrollments->groupBy('training_event_id');

        return Inertia::render('Dashboard/NomorSertifikat', [
            'events' => $events->map(fn (TrainingEvent $event): array => [
                'id' => $event->getKey(),
                'code' => $event->trainingType?->code,
                'name' => $event->trainingType?->name,
                'start_date' => $event->start_date?->toDateString(),
                'location' => $event->location,
                'banoms' => $event->organizationalUnits
                    ->pluck('organization_code')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
                'participants' => ($enrollmentsByEvent->get($event->getKey()) ?? collect())
                    ->map(fn (TrainingEnrollment $enrollment): array => [
                        'id' => $enrollment->getKey(),
                        'member_name' => $enrollment->member?->name,
                        'member_gender' => $enrollment->member?->gender,
                        'status' => $enrollment->status,
                        'certificate' => ($number = $certificates->get($enrollment->getKey())) === null ? null : [
                            'id' => $number->getKey(),
                            'number' => $number->number,
                            'banom' => $number->organization_code,
                            'issue_date' => $number->issue_date?->toDateString(),
                        ],
                    ])
                    ->values()
                    ->all(),
            ])->all(),
            'canManage' => $access->hasAnyCapability($request->user(), 'event.manage'),
        ]);
    }
}
