<?php

namespace App\Http\Controllers;

use App\Models\MaterialScore;
use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterialAssignment;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TrainingEventController extends Controller
{
    /**
     * Daftar event pengkaderan beserta ringkasan peserta.
     *
     * Hanya akun yang memegang `event.view` pada salah satu unitnya (atau
     * Admin Aplikasi) yang boleh membuka halaman ini. Pemfilteran per unit
     * belum diterapkan karena daftar event masih lintas pimpinan.
     */
    public function index(Request $request): Response
    {
        $events = TrainingEvent::query()
            ->with(['trainingType:id,code,name,type', 'organizationalUnits:id,legacy_name'])
            ->withCount('enrollments')
            ->orderBy('start_date')
            ->orderBy('created_at')
            ->get();

        $access = app(Access::class);
        $canManage = $access->hasAnyCapability($request->user(), 'event.manage');

        return Inertia::render('Dashboard/Kaderisasi', [
            'events' => $events->map(fn (TrainingEvent $event): array => [
                'id' => $event->getKey(),
                'code' => $event->trainingType?->code,
                'name' => $event->trainingType?->name,
                'type' => $event->trainingType?->type === 'FORMAL' ? 'formal' : 'nonformal',
                'start_date' => $event->start_date?->toDateString(),
                'duration_days' => $event->duration_days,
                'location' => $event->location,
                'organizers' => $event->organizationalUnits
                    ->pluck('legacy_name')
                    ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                    ->values()
                    ->all(),
                'external_organizer_name' => $event->external_organizer_name,
                'enrollments_count' => $event->enrollments_count,
                'registration_start_date' => $event->registration_start_date?->toDateString(),
                'registration_end_date' => $event->registration_end_date?->toDateString(),
                'force_registration_open' => (bool) $event->force_registration_open,
            ])->all(),
            'stats' => $this->memberStats(),
            'canManage' => $canManage,
        ]);
    }

    /**
     * Detail satu event beserta pendaftar (baca saja pada tahap ini).
     *
     * Materi, penilaian, administrasi, dan sertifikat belum punya tabel,
     * sehingga halaman hanya menampilkan kegiatan dan peserta.
     */
    public function show(Request $request, string $id): Response
    {
        $event = TrainingEvent::query()
            ->with([
                'trainingType:id,code,name,type',
                'organizationalUnits:id,legacy_name',
            ])
            ->findOrFail($id);

        $enrollments = $event->enrollments()
            ->with('member:id,name,gender')
            ->orderBy('created_at')
            ->get();

        $assignments = $event->materialAssignments()
            ->orderBy('sort_order')
            ->get();

        $scores = MaterialScore::query()
            ->where('training_event_id', $event->getKey())
            ->get();

        $accepted = $enrollments->where('status', '!=', TrainingEnrollment::STATUS_REJECTED);
        $usedInternal = $accepted->where('is_external', false)->count();
        $usedExternal = $accepted->where('is_external', true)->count();
        $canManage = app(Access::class)->hasAnyCapability($request->user(), 'event.manage');

        return Inertia::render('Dashboard/KaderisasiDetail', [
            'id' => $event->getKey(),
            'event' => [
                'id' => $event->getKey(),
                'code' => $event->trainingType?->code,
                'name' => $event->trainingType?->name,
                'type' => $event->trainingType?->type === 'FORMAL' ? 'formal' : 'nonformal',
                'start_date' => $event->start_date?->toDateString(),
                'start_time' => $event->start_time === null ? null : substr((string) $event->start_time, 0, 5),
                'duration_days' => $event->duration_days,
                'location' => $event->location,
                'organizers' => $event->organizationalUnits
                    ->pluck('legacy_name')
                    ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                    ->values()
                    ->all(),
                'external_organizer_name' => $event->external_organizer_name,
                'enrollments_count' => $enrollments->count(),
                'registration_start_date' => $event->registration_start_date?->toDateString(),
                'registration_end_date' => $event->registration_end_date?->toDateString(),
                'force_registration_open' => (bool) $event->force_registration_open,
                'grade_bands' => $event->grade_bands_snapshot ?? [],
                'quotas' => [
                    'internal' => $this->quota($event->internal_capacity, $usedInternal),
                    'external' => $this->quota($event->external_capacity, $usedExternal),
                ],
            ],
            'participants' => $enrollments->map(fn (TrainingEnrollment $enrollment): array => [
                'id' => $enrollment->getKey(),
                'member_id' => $enrollment->member_id,
                'member_name' => $enrollment->member?->name,
                'member_gender' => $enrollment->member?->gender,
                'status' => $enrollment->status,
                'is_external' => $enrollment->is_external,
            ])->all(),
            'assignments' => $assignments->map(function (TrainingMaterialAssignment $assignment): array {
                $snapshot = (array) $assignment->material_snapshot;

                return [
                    'id' => $assignment->getKey(),
                    'material_id' => $assignment->training_material_id,
                    'order' => $assignment->sort_order,
                    'snapshot' => [
                        'code' => (string) ($snapshot['code'] ?? ''),
                        'name' => (string) ($snapshot['name'] ?? ''),
                        'names_by_gender' => (array) ($snapshot['names_by_gender'] ?? []),
                        'components' => (array) ($snapshot['components'] ?? []),
                    ],
                ];
            })->all(),
            'scores' => $scores->map(fn (MaterialScore $score): array => [
                'enrollment_id' => $score->enrollment_id,
                'assignment_id' => $score->material_assignment_id,
                'components' => $score->component_scores,
                'score' => (float) $score->calculated_score,
            ])->all(),
            'memberOptions' => $canManage ? Member::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Member $member): array => [
                    'id' => $member->getKey(),
                    'name' => $member->name,
                ])
                ->all() : [],
            'canManage' => $canManage,
        ]);
    }

    /**
     * Daftarkan anggota baru pada event dengan status menunggu konfirmasi.
     */
    public function storeEnrollment(Request $request, TrainingEvent $event): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'string', 'max:26', 'exists:members,id'],
        ]);

        $alreadyEnrolled = $event->enrollments()
            ->where('member_id', $data['member_id'])
            ->exists();

        if ($alreadyEnrolled) {
            throw ValidationException::withMessages([
                'member_id' => 'Anggota ini sudah terdaftar pada event tersebut.',
            ]);
        }

        $event->enrollments()->create([
            'member_id' => $data['member_id'],
            'status' => TrainingEnrollment::STATUS_SUBMITTED,
            'is_external' => null,
        ]);

        return back();
    }

    /**
     * Ubah status dan klasifikasi pendaftaran, termasuk pemeriksaan kuota.
     */
    public function updateEnrollment(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(TrainingEnrollment::STATUSES)],
            'is_external' => ['nullable', 'boolean', 'required_if:status,OK'],
        ]);

        $isExternal = $data['is_external'] ?? null;
        $status = $data['status'];

        if ($isExternal !== null && $status !== TrainingEnrollment::STATUS_REJECTED) {
            $limit = $isExternal ? $event->external_capacity : $event->internal_capacity;
            $used = $event->enrollments()
                ->whereKeyNot($enrollment->getKey())
                ->where('status', '!=', TrainingEnrollment::STATUS_REJECTED)
                ->where('is_external', $isExternal)
                ->count();

            if ($limit !== null && $used >= $limit) {
                throw ValidationException::withMessages([
                    'classification' => 'Kuota '.($isExternal ? 'eksternal' : 'internal').' penuh.',
                ]);
            }
        }

        $enrollment->update([
            'status' => $status,
            'is_external' => $isExternal,
        ]);

        return back();
    }

    /**
     * Simpan nilai satu peserta untuk seluruh materi event.
     *
     * Setiap komponen harus terisi penuh atau kosong semua. Materi yang
     * komponennya dikosongkan akan menghapus nilai lamanya.
     */
    public function updateScores(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        if ($enrollment->status !== TrainingEnrollment::STATUS_OK) {
            throw ValidationException::withMessages([
                'scores' => 'Hanya peserta berstatus Disetujui yang dapat dinilai.',
            ]);
        }

        $data = $request->validate([
            'scores' => ['array'],
        ]);

        $assignments = $event->materialAssignments()->get()->keyBy(fn (TrainingMaterialAssignment $row): string => $row->getKey());
        $prepared = [];

        foreach ((array) ($data['scores'] ?? []) as $assignmentId => $components) {
            $assignment = $assignments[$assignmentId] ?? null;

            if ($assignment === null) {
                throw ValidationException::withMessages([
                    'scores' => 'Materi yang dinilai bukan bagian dari event ini.',
                ]);
            }

            $schema = (array) ($assignment->material_snapshot['components'] ?? []);
            $components = is_array($components) ? $components : [];
            $filled = array_filter(
                $schema,
                fn (array $component): bool => isset($components[$component['key']]) && $components[$component['key']] !== '',
            );

            if ($filled === []) {
                $prepared[$assignment->getKey()] = null;

                continue;
            }

            if (count($filled) !== count($schema)) {
                throw ValidationException::withMessages([
                    'scores' => 'Lengkapi semua komponen nilai untuk setiap materi, atau kosongkan semuanya.',
                ]);
            }

            $componentScores = [];
            $total = 0.0;

            foreach ($schema as $component) {
                $value = $components[$component['key']] ?? null;

                if (! is_numeric($value)) {
                    throw ValidationException::withMessages([
                        'scores' => 'Nilai komponen harus berupa angka.',
                    ]);
                }

                $value = round((float) $value, 2);
                $maximum = (float) ($component['maxScore'] ?? 100);

                if ($value < 0 || $value > $maximum) {
                    throw ValidationException::withMessages([
                        'scores' => 'Nilai komponen berada di luar rentang yang diizinkan.',
                    ]);
                }

                $componentScores[$component['key']] = $value;
                $total += ($value / $maximum) * (float) ($component['weight'] ?? 0);
            }

            $prepared[$assignment->getKey()] = [
                'component_scores' => $componentScores,
                'calculated_score' => round($total, 2),
            ];
        }

        DB::transaction(function () use ($event, $enrollment, $prepared): void {
            foreach ($prepared as $assignmentId => $values) {
                if ($values === null) {
                    MaterialScore::query()
                        ->where('enrollment_id', $enrollment->getKey())
                        ->where('material_assignment_id', $assignmentId)
                        ->delete();

                    continue;
                }

                MaterialScore::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->getKey(),
                        'material_assignment_id' => $assignmentId,
                    ],
                    [
                        'training_event_id' => $event->getKey(),
                        'component_scores' => $values['component_scores'],
                        'calculated_score' => $values['calculated_score'],
                    ],
                );
            }
        });

        return back();
    }

    /**
     * Lepas pendaftaran dari event.
     *
     * Penjagaan nilai dan sertifikat menyusul saat tabelnya tersedia.
     */
    public function destroyEnrollment(TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $enrollment->delete();

        return back();
    }

    /**
     * Ringkasan pemakaian satu kategori kuota.
     *
     * @return array{limit: int|null, used: int, remaining: int|null}
     */
    private function quota(?int $limit, int $used): array
    {
        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
        ];
    }

    /**
     * Jumlah anggota unik per kelompok pengkaderan, mengikuti tampilan lama:
     * MAKESTA, LAKMUD, dan sisanya digabung sebagai Lainnya.
     *
     * @return list<array{label: string, value: int, note: string}>
     */
    private function memberStats(): array
    {
        $rows = TrainingEnrollment::query()
            ->where('training_enrollments.status', TrainingEnrollment::STATUS_OK)
            ->join('training_events', 'training_events.id', '=', 'training_enrollments.training_event_id')
            ->join('training_types', 'training_types.id', '=', 'training_events.training_type_id')
            ->get([
                'training_types.code as type_code',
                'training_enrollments.member_id as member_id',
            ]);

        $groups = ['MAKESTA' => [], 'LAKMUD' => [], 'Lainnya' => []];

        foreach ($rows as $row) {
            $code = strtoupper((string) $row->type_code);
            $key = isset($groups[$code]) && $code !== 'Lainnya' ? $code : 'Lainnya';
            $groups[$key][$row->member_id] = true;
        }

        $stats = [];

        foreach ($groups as $label => $members) {
            $stats[] = [
                'label' => $label,
                'value' => count($members),
                'note' => 'Pendaftaran disetujui',
            ];
        }

        $stats[] = [
            'label' => 'Jumlah Anggota',
            'value' => Member::query()->count(),
            'note' => 'Total anggota',
        ];

        return $stats;
    }
}
