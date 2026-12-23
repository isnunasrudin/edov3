<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSchema;
use App\Models\CertificateNumber;
use App\Models\GradeBand;
use App\Models\LetterAttachment;
use App\Models\MaterialScore;
use App\Models\Member;
use App\Models\OrganizationalUnit;
use App\Models\StoredFile;
use App\Models\TrainingAttachment;
use App\Models\TrainingChecklistItem;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterial;
use App\Models\TrainingMaterialAssignment;
use App\Models\TrainingOrganizer;
use App\Models\TrainingStaff;
use App\Models\TrainingType;
use App\Models\User;
use App\Support\Access;
use App\Support\CertificateNumbering;
use App\Support\OrganizerUnits;
use App\Support\TextNormalizer;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $access = app(Access::class);
        $query = TrainingEvent::query()
            ->with(['trainingType:id,code,name,type', 'organizationalUnits:id,legacy_name,organization_code'])
            ->withCount('enrollments');

        if (! $access->isAdmin($request->user())) {
            $unitIds = $this->eventUnitIds($request->user(), 'event.view');
            $unitIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereHas('organizationalUnits', fn ($builder) => $builder->whereIn('organizational_units.id', $unitIds));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('location', 'ilike', '%'.$search.'%')
                    ->orWhereHas('trainingType', fn ($type) => $type
                        ->where('code', 'ilike', '%'.$search.'%')
                        ->orWhere('name', 'ilike', '%'.$search.'%'));
            });
        }

        $typeFilter = $request->query('type');
        if (in_array($typeFilter, ['formal', 'nonformal'], true)) {
            $query->whereHas('trainingType', fn ($type) => $type->where('type', $typeFilter === 'formal' ? 'FORMAL' : 'NONFORMAL'));
        }

        $events = $query->orderBy('start_date')->orderBy('created_at')->paginate(8)->withQueryString();
        $canManage = $access->hasAnyCapability($request->user(), 'event.manage');

        return Inertia::render('Dashboard/Kaderisasi', [
            'events' => $events->through(fn (TrainingEvent $event): array => [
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
            ]),
            'filters' => [
                'q' => $search,
                'type' => $typeFilter ?? 'semua',
            ],
            'stats' => $this->memberStats(),
            'canManage' => $canManage,
            'canSettings' => $access->hasAnyCapability($request->user(), 'setting.manage'),
            'units' => $this->unitOptions(),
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
                'organizationalUnits:id,legacy_name,organization_code',
            ])
            ->findOrFail($id);

        $access = app(Access::class);
        abort_unless($access->canViewEvent($request->user(), $event), 403);

        $enrollments = $event->enrollments()
            ->with(['member:id,name,gender', 'certificate:id,original_name,mime,size_bytes,disk,storage_key'])
            ->orderBy('created_at')
            ->get();

        $assignments = $event->materialAssignments()
            ->with('trainingMaterial:id,is_required')
            ->orderBy('sort_order')
            ->get();

        $scores = MaterialScore::query()
            ->where('training_event_id', $event->getKey())
            ->get();

        $staff = $event->staff()
            ->with('member:id,name')
            ->orderBy('role')
            ->get();

        $certificates = CertificateNumber::query()
            ->active()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->keyBy('enrollment_id');

        $accepted = $enrollments->where('status', '!=', TrainingEnrollment::STATUS_REJECTED);
        $usedInternal = $accepted->where('is_external', false)->count();
        $usedExternal = $accepted->where('is_external', true)->count();
        $canManage = $access->canManageEvent($request->user(), $event);
        $assignmentRows = $assignments->map(function (TrainingMaterialAssignment $assignment): array {
            $snapshot = (array) $assignment->material_snapshot;
            $isRequired = $this->assignmentIsRequired($assignment);

            return [
                'id' => $assignment->getKey(),
                'material_id' => $assignment->training_material_id,
                'order' => $assignment->sort_order,
                'is_required' => $isRequired,
                'snapshot' => [
                    'code' => (string) ($snapshot['code'] ?? ''),
                    'name' => (string) ($snapshot['name'] ?? ''),
                    'names_by_gender' => (array) ($snapshot['names_by_gender'] ?? []),
                    'components' => (array) ($snapshot['components'] ?? []),
                    'is_required' => $isRequired,
                ],
            ];
        })->values()->all();
        $additionalOptions = TrainingMaterial::query()
            ->where('is_active', true)
            ->where('is_required', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'is_required'])
            ->map(fn (TrainingMaterial $material): array => [
                'id' => $material->getKey(),
                'code' => (string) $material->code,
                'name' => (string) $material->name,
                'is_required' => false,
            ])
            ->values()
            ->all();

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
                'band_settings' => $event->trainingType?->gradeBands()
                    ->orderBy('minimum_score')
                    ->get(['id', 'minimum_score', 'maximum_score', 'name'])
                    ->map(fn (GradeBand $band): array => [
                        'id' => $band->getKey(),
                        'minimum_score' => (float) $band->minimum_score,
                        'maximum_score' => (float) $band->maximum_score,
                        'name' => $band->name,
                    ])
                    ->values()
                    ->all() ?? [],
                'updated_at' => $event->updated_at?->toIso8601String(),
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
                'certificate_file' => $enrollment->certificate === null ? null : [
                    'name' => $enrollment->certificate->original_name,
                    'mime' => $enrollment->certificate->mime,
                    'size' => $enrollment->certificate->size_bytes,
                    'download_url' => route('kaderisasi.sertifikat.berkas.download', [
                        $event->getKey(),
                        $enrollment->getKey(),
                    ]),
                ],
                'certificate' => ($number = $certificates->get($enrollment->getKey())) === null ? null : [
                    'id' => $number->getKey(),
                    'number' => $number->number,
                    'banom' => $number->organization_code,
                    'issue_date' => $number->issue_date?->toDateString(),
                ],
            ])->all(),
            'organizerIds' => $event->organizationalUnits->pluck('id')->values()->all(),
            'banoms' => $event->organizationalUnits
                ->pluck('organization_code')
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'units' => $this->unitOptions(),
            'materialOptions' => $event->trainingType?->trainingMaterials()
                ->where('training_materials.is_active', true)
                ->orderBy('training_materials.code')
                ->get(['training_materials.id', 'training_materials.code', 'training_materials.name', 'training_materials.is_required'])
                ->map(fn (TrainingMaterial $material): array => [
                    'id' => $material->getKey(),
                    'code' => (string) $material->code,
                    'name' => (string) $material->name,
                    'is_required' => (bool) $material->is_required,
                ])
                ->values()
                ->all() ?? [],
            'additionalMaterialOptions' => $additionalOptions,
            'assignedMaterialIds' => $assignments->pluck('training_material_id')->values()->all(),
            'requiredMaterialIds' => $assignments
                ->filter(fn (TrainingMaterialAssignment $assignment): bool => $this->assignmentIsRequired($assignment))
                ->pluck('training_material_id')
                ->values()
                ->all(),
            'additionalMaterialIds' => $assignments
                ->reject(fn (TrainingMaterialAssignment $assignment): bool => $this->assignmentIsRequired($assignment))
                ->pluck('training_material_id')
                ->values()
                ->all(),
            'staff' => $staff->map(fn (TrainingStaff $row): array => [
                'member_id' => $row->member_id,
                'member_name' => $row->member?->name,
                'role' => $row->role,
            ])->all(),
            'checklist' => $event->trainingType?->checklistItems()
                ->get()
                ->map(fn (TrainingChecklistItem $item): array => [
                    'id' => $item->getKey(),
                    'type' => $item->attachment_type,
                    'label' => $item->item_name,
                    'session_key' => $item->sessionKey(),
                    'required' => (bool) $item->is_required,
                ])
                ->values()
                ->all() ?? [],
            'attachments' => $event->attachments()
                ->with('file')
                ->orderBy('created_at')
                ->get()
                ->map(fn (TrainingAttachment $attachment): array => [
                    'id' => $attachment->getKey(),
                    'type' => $attachment->attachment_type,
                    'session_key' => $attachment->session_key,
                    'name' => $attachment->file?->original_name,
                    'mime' => $attachment->file?->mime,
                    'size' => $attachment->file?->size_bytes,
                    'download_url' => route('kaderisasi.berkas.download', [
                        $event->getKey(),
                        $attachment->getKey(),
                    ]),
                ])
                ->values()
                ->all(),
            'assignments' => $assignmentRows,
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
     * Buat event pengkaderan baru.
     *
     * Rentang predikat disalin dari jenis pengkaderan saat pembuatan; salinan
     * itu hanya berubah lewat aksi Hitung Ulang.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedEvent($request);
        $type = $this->resolveTrainingType($data);

        if (empty($data['is_external'])) {
            $data['organizer_ids'] = OrganizerUnits::withCounterpart((array) ($data['organizer_ids'] ?? []));
        }

        if (! app(Access::class)->isAdmin($request->user())) {
            $units = OrganizationalUnit::query()->whereIn('id', (array) ($data['organizer_ids'] ?? []))->get();
            abort_unless(
                $units->contains(fn (OrganizationalUnit $unit): bool => app(Access::class)->can($request->user(), $unit, 'event.manage')),
                403,
            );
        }

        $event = DB::transaction(function () use ($data, $type): TrainingEvent {
            $event = TrainingEvent::query()->create([
                'training_type_id' => $type->getKey(),
                'start_date' => $data['start_date'],
                'start_time' => $data['start_time'] ?? null,
                'duration_days' => (int) $data['duration_days'],
                'location' => $data['location'],
                'external_organizer_name' => ! empty($data['is_external']) ? $data['external_organizer_name'] : null,
                'registration_start_date' => $data['registration_start_date'] ?? null,
                'registration_end_date' => $data['registration_end_date'] ?? null,
                'force_registration_open' => (bool) ($data['force_registration_open'] ?? false),
                'internal_capacity' => $this->capacity($data['internal_capacity'] ?? null),
                'external_capacity' => $this->capacity($data['external_capacity'] ?? null),
                'grade_bands_snapshot' => $type->gradeBands()
                    ->orderBy('minimum_score')
                    ->get()
                    ->map(fn (GradeBand $band): array => [
                        'minimum_score' => (float) $band->minimum_score,
                        'maximum_score' => (float) $band->maximum_score,
                        'name' => $band->name,
                    ])
                    ->all(),
            ]);

            $this->syncOrganizers($event, (array) ($data['organizer_ids'] ?? []));
            $this->syncRequiredMaterials($event, $type);

            return $event;
        });

        return redirect()->route('kaderisasi.detail', $event->getKey());
    }

    /**
     * Perbarui data event.
     *
     * Snapshot predikat tidak ikut dihitung ulang; gunakan aksi Hitung Ulang
     * agar nilai yang sudah tersimpan tetap memakai salinan lama.
     */
    public function update(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $this->validatedEvent($request);
        $type = $this->resolveTrainingType($data);

        if (empty($data['is_external']) && ! $event->organizationalUnits()->exists()) {
            $data['organizer_ids'] = OrganizerUnits::withCounterpart((array) ($data['organizer_ids'] ?? []));
        }

        $event->update([
            'training_type_id' => $type->getKey(),
            'start_date' => $data['start_date'],
            'start_time' => $data['start_time'] ?? null,
            'duration_days' => (int) $data['duration_days'],
            'location' => $data['location'],
            'external_organizer_name' => ! empty($data['is_external']) ? $data['external_organizer_name'] : null,
            'registration_start_date' => $data['registration_start_date'] ?? null,
            'registration_end_date' => $data['registration_end_date'] ?? null,
            'force_registration_open' => (bool) ($data['force_registration_open'] ?? false),
            'internal_capacity' => $this->capacity($data['internal_capacity'] ?? null),
            'external_capacity' => $this->capacity($data['external_capacity'] ?? null),
        ]);

        $this->syncOrganizers($event, (array) ($data['organizer_ids'] ?? []));
        $this->syncRequiredMaterials($event, $type);

        return back();
    }

    /**
     * Hapus event beserta peserta, materi, dan nilainya.
     */
    public function destroy(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        DB::transaction(function () use ($event): void {
            MaterialScore::query()->where('training_event_id', $event->getKey())->delete();
            TrainingMaterialAssignment::query()->where('training_event_id', $event->getKey())->delete();
            TrainingEnrollment::query()->where('training_event_id', $event->getKey())->delete();
            TrainingOrganizer::query()->where('training_event_id', $event->getKey())->delete();
            $event->delete();
        });

        return redirect()->route('kaderisasi');
    }

    /**
     * Daftarkan anggota baru pada event dengan status menunggu konfirmasi.
     */
    public function storeEnrollment(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $request->validate([
            'member_id' => ['required', 'string', 'max:26', 'exists:members,id'],
        ]);

        $existing = TrainingEnrollment::withTrashed()
            ->where('training_event_id', $event->getKey())
            ->where('member_id', $data['member_id'])
            ->first();

        if ($existing !== null && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'member_id' => 'Anggota ini sudah terdaftar pada event tersebut.',
            ]);
        }

        if ($existing !== null) {
            $existing->restore();
            $existing->update([
                'status' => TrainingEnrollment::STATUS_SUBMITTED,
                'is_external' => null,
                'certificate_file_id' => null,
            ]);

            return back();
        }

        $event->enrollments()->create([
            'member_id' => $data['member_id'],
            'status' => TrainingEnrollment::STATUS_SUBMITTED,
            'is_external' => null,
        ]);

        return back();
    }

    /**
     * Cari anggota aktif yang belum terdaftar pada event untuk pemilih AJAX.
     */
    public function searchParticipants(Request $request, TrainingEvent $event): JsonResponse
    {
        $this->authorizeEventManage($request, $event);

        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json(['items' => []]);
        }

        $like = '%'.mb_strtolower(str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term)).'%';
        $enrolledIds = $event->enrollments()->pluck('member_id')->filter()->all();

        $members = Member::query()
            ->active()
            ->whereNotIn('id', $enrolledIds)
            ->where(function ($builder) use ($like): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereHas('numbers', fn ($numbers) => $numbers
                        ->whereNull('revoked_at')
                        ->whereRaw('LOWER(number) LIKE ?', [$like]));
            })
            ->with('address:id,name')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'gender', 'address_id']);

        return response()->json([
            'items' => $members->map(fn (Member $member): array => [
                'id' => $member->getKey(),
                'name' => $member->name,
                'description' => implode(' · ', array_filter([
                    Member::banomForGender($member->gender),
                    $member->address?->name,
                ])),
            ])->all(),
        ]);
    }

    /**
     * Ubah status dan klasifikasi pendaftaran, termasuk pemeriksaan kuota.
     */
    public function updateEnrollment(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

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
     * Tambah rentang predikat pada jenis pengkaderan event.
     */
    public function storeBand(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $this->validatedBand($request);

        GradeBand::query()->create([
            'training_type_id' => $event->training_type_id,
            'minimum_score' => $data['minimum_score'],
            'maximum_score' => $data['maximum_score'],
            'name' => $data['name'],
        ]);

        return back();
    }

    /**
     * Ubah satu rentang predikat milik jenis pengkaderan event.
     */
    public function updateBand(Request $request, TrainingEvent $event, GradeBand $band): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($band->training_type_id === $event->training_type_id, 404);

        $band->update($this->validatedBand($request));

        return back();
    }

    /**
     * Hapus satu rentang predikat milik jenis pengkaderan event.
     */
    public function destroyBand(Request $request, TrainingEvent $event, GradeBand $band): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($band->training_type_id === $event->training_type_id, 404);

        $band->delete();

        return back();
    }

    /**
     * Hitung ulang rentang predikat event dari pengaturan jenis terbaru.
     *
     * Nilai yang sudah tersimpan tidak diubah; hanya salinan rentang yang
     * dipakai untuk menampilkan predikat.
     */
    public function recalculateBands(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $type = $event->trainingType;

        $bands = $type === null ? [] : $type->gradeBands()
            ->orderBy('minimum_score')
            ->get()
            ->map(fn (GradeBand $band): array => [
                'minimum_score' => (float) $band->minimum_score,
                'maximum_score' => (float) $band->maximum_score,
                'name' => $band->name,
            ])
            ->all();

        $event->update(['grade_bands_snapshot' => $bands]);

        return back();
    }

    /**
     * Ganti daftar materi event.
     *
     * Materi wajib mengikuti jenis pengkaderan dan selalu dipertahankan.
     * Materi tambahan dipilih manual per event. Materi yang sudah dinilai tidak
     * bisa dilepas agar riwayat nilai tetap utuh.
     */
    public function updateMaterials(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $request->validate([
            'material_ids' => ['array'],
            'material_ids.*' => ['string', 'max:26', 'exists:training_materials,id'],
            'additional_material_ids' => ['array'],
            'additional_material_ids.*' => ['string', 'max:26', 'exists:training_materials,id'],
        ]);

        $type = $event->trainingType;

        if ($type === null) {
            throw ValidationException::withMessages([
                'material_ids' => 'Event belum memiliki jenis pengkaderan.',
            ]);
        }

        $provided = array_values(array_unique(array_map('strval', array_merge(
            $data['additional_material_ids'] ?? [],
            $data['material_ids'] ?? [],
        ))));
        $requiredMaterials = $type->trainingMaterials()
            ->where('training_materials.is_active', true)
            ->where('training_materials.is_required', true)
            ->orderBy('training_materials.code')
            ->get();
        $requiredIds = $requiredMaterials->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $additionalIds = array_values(array_filter(
            $provided,
            fn (string $id): bool => ! in_array($id, $requiredIds, true),
        ));
        $additionalMaterials = TrainingMaterial::query()
            ->whereIn('id', $additionalIds)
            ->where('is_active', true)
            ->where('is_required', false)
            ->get()
            ->keyBy(fn (TrainingMaterial $material): string => (string) $material->getKey());

        if (count($additionalMaterials) !== count($additionalIds)) {
            throw ValidationException::withMessages([
                'material_ids' => 'Materi tambahan yang dipilih tidak tersedia.',
            ]);
        }

        DB::transaction(function () use ($event, $requiredMaterials, $additionalIds, $additionalMaterials): void {
            $existing = $event->materialAssignments()
                ->get()
                ->keyBy(fn (TrainingMaterialAssignment $assignment): string => (string) $assignment->training_material_id);
            $scoredAssignmentIds = MaterialScore::query()
                ->where('training_event_id', $event->getKey())
                ->distinct()
                ->pluck('material_assignment_id')
                ->map(fn ($id): string => (string) $id)
                ->all();
            $targets = [];
            $order = 1;

            foreach ($requiredMaterials as $material) {
                $targets[(string) $material->getKey()] = [
                    'material' => $material,
                    'required' => true,
                    'order' => $order++,
                ];
            }

            foreach ($additionalIds as $id) {
                $targets[$id] = [
                    'material' => $additionalMaterials->get($id),
                    'required' => false,
                    'order' => $order++,
                ];
            }

            foreach ($targets as $materialId => $target) {
                $assignment = $existing->get($materialId);
                $material = $target['material'];

                if ($assignment !== null) {
                    $snapshot = (array) $assignment->material_snapshot;
                    $snapshot['is_required'] = $target['required'];
                    $assignment->update([
                        'sort_order' => $target['order'],
                        'is_required' => $target['required'],
                        'material_snapshot' => $snapshot,
                    ]);

                    continue;
                }

                $schema = $this->schemaForMaterial($event, $material);
                $components = $schema?->components;

                if ($components === null) {
                    if (! $target['required']) {
                        throw ValidationException::withMessages([
                            'material_ids' => 'Skema penilaian untuk materi tersebut belum tersedia.',
                        ]);
                    }

                    $components = [['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100]];
                }

                TrainingMaterialAssignment::query()->create([
                    'training_event_id' => $event->getKey(),
                    'training_material_id' => $materialId,
                    'sort_order' => $target['order'],
                    'is_required' => $target['required'],
                    'material_snapshot' => [
                        'code' => $material->code,
                        'name' => $material->name,
                        'names_by_gender' => $material->names_by_gender,
                        'components' => $components,
                        'is_required' => $target['required'],
                    ],
                ]);
            }

            foreach ($existing as $materialId => $assignment) {
                if (isset($targets[$materialId])) {
                    continue;
                }

                if (in_array((string) $assignment->getKey(), $scoredAssignmentIds, true)) {
                    throw ValidationException::withMessages([
                        'material_ids' => 'Materi yang sudah memiliki nilai tidak dapat dilepas.',
                    ]);
                }

                $assignment->delete();
            }
        });

        return back();
    }

    /**
     * Tambahkan satu materi tambahan secara manual pada event.
     */
    public function storeAdditionalMaterial(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $request->validate([
            'training_material_id' => ['required_without:material_id', 'string', 'max:26', 'exists:training_materials,id'],
            'material_id' => ['required_without:training_material_id', 'string', 'max:26', 'exists:training_materials,id'],
        ]);
        $materialId = (string) ($data['training_material_id'] ?? $data['material_id']);
        $material = TrainingMaterial::query()->where('is_active', true)->find($materialId);

        if ($material === null || $material->is_required) {
            throw ValidationException::withMessages([
                'training_material_id' => 'Materi tambahan tidak tersedia.',
            ]);
        }

        if ($event->materialAssignments()->where('training_material_id', $materialId)->exists()) {
            return back();
        }

        $schema = $this->schemaForMaterial($event, $material);

        if ($schema === null) {
            throw ValidationException::withMessages([
                'training_material_id' => 'Skema penilaian untuk materi tersebut belum tersedia.',
            ]);
        }

        $maxOrder = (int) $event->materialAssignments()->max('sort_order');

        TrainingMaterialAssignment::query()->create([
            'training_event_id' => $event->getKey(),
            'training_material_id' => $materialId,
            'sort_order' => $maxOrder + 1,
            'is_required' => false,
            'material_snapshot' => [
                'code' => $material->code,
                'name' => $material->name,
                'names_by_gender' => $material->names_by_gender,
                'components' => $schema->components,
                'is_required' => false,
            ],
        ]);

        return back();
    }

    /**
     * Lepas satu materi tambahan dari event.
     */
    public function destroyAdditionalMaterial(Request $request, TrainingEvent $event, TrainingMaterialAssignment $assignment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($assignment->training_event_id === $event->getKey(), 404);

        if ($this->assignmentIsRequired($assignment)) {
            throw ValidationException::withMessages([
                'material' => 'Materi wajib tidak dapat dilepas dari event.',
            ]);
        }

        if (MaterialScore::query()->where('material_assignment_id', $assignment->getKey())->exists()) {
            throw ValidationException::withMessages([
                'material' => 'Materi yang sudah memiliki nilai tidak dapat dilepas.',
            ]);
        }

        $assignment->delete();

        return back();
    }

    /**
     * Unggah atau ganti berkas administrasi event.
     *
     * TOR/LPJ hanya satu berkas per event. Foto dan berkas lain memakai kunci
     * sesi; unggahan dengan kunci yang sama menggantikan berkas sebelumnya.
     */
    public function storeAttachment(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $request->validate([
            'attachment_type' => ['required', Rule::in(TrainingChecklistItem::TYPES)],
            'session_key' => ['nullable', 'string', 'max:100'],
        ]);

        $type = (string) $data['attachment_type'];
        $single = in_array($type, TrainingChecklistItem::SINGLE_TYPES, true);
        $sessionKey = $single ? '' : Str::slug((string) ($data['session_key'] ?? ''));

        if (! $single && $sessionKey === '') {
            throw ValidationException::withMessages([
                'session_key' => 'Isi nama sesi atau nama berkas.',
            ]);
        }

        $mimes = $type === TrainingChecklistItem::TYPE_PHOTO
            ? ['jpg', 'jpeg', 'png', 'webp']
            : ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];
        $maxKb = $type === TrainingChecklistItem::TYPE_PHOTO ? 10240 : 20480;

        $request->validate([
            'file' => ['required', 'file', 'mimes:'.implode(',', $mimes), 'max:'.$maxKb],
        ]);

        $upload = $request->file('file');
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('training/'.$event->getKey(), $upload);

        $stored = StoredFile::query()->create([
            'uploader_user_id' => $request->user()->getKey(),
            'disk' => $disk,
            'storage_key' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType() ?? 'application/octet-stream',
            'size_bytes' => $upload->getSize() ?? 0,
            'checksum' => hash_file('sha256', $upload->getRealPath()),
            'visibility' => 'private',
        ]);

        $existing = $event->attachments()
            ->where('attachment_type', $type)
            ->where('session_key', $sessionKey)
            ->with('file')
            ->first();

        if ($existing !== null) {
            $oldFile = $existing->file;
            $existing->delete();

            if ($oldFile !== null && ! $this->storedFileInUse($oldFile)) {
                Storage::disk($oldFile->disk)->delete($oldFile->storage_key);
                $oldFile->delete();
            }
        }

        $event->attachments()->create([
            'file_id' => $stored->getKey(),
            'attachment_type' => $type,
            'session_key' => $sessionKey,
        ]);

        return back();
    }

    /**
     * Hapus berkas administrasi event beserta berkas fisik yang tak terpakai.
     */
    public function destroyAttachment(Request $request, TrainingEvent $event, TrainingAttachment $attachment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($attachment->training_event_id === $event->getKey(), 404);

        $file = $attachment->file;
        $attachment->delete();

        if ($file !== null && ! $this->storedFileInUse($file)) {
            Storage::disk($file->disk)->delete($file->storage_key);
            $file->delete();
        }

        return back();
    }

    /**
     * Unduh berkas administrasi event.
     */
    public function downloadAttachment(Request $request, TrainingEvent $event, TrainingAttachment $attachment): StreamedResponse
    {
        $this->authorizeEventView($request, $event);

        abort_unless($attachment->training_event_id === $event->getKey(), 404);

        $file = $attachment->file;

        abort_if($file === null, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name);
    }

    /**
     * Ganti tim pengkaderan event (instruktur + satu penanggung jawab).
     */
    public function updateStaff(Request $request, TrainingEvent $event): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        $data = $request->validate([
            'trainer_ids' => ['array'],
            'trainer_ids.*' => ['string', 'max:26', 'exists:members,id'],
            'responsible_id' => ['nullable', 'string', 'max:26', 'exists:members,id'],
        ]);

        $trainerIds = array_values(array_unique(array_map('strval', $data['trainer_ids'] ?? [])));
        $responsibleId = $data['responsible_id'] ?? null;

        DB::transaction(function () use ($event, $trainerIds, $responsibleId): void {
            TrainingStaff::query()->where('training_event_id', $event->getKey())->delete();

            foreach ($trainerIds as $memberId) {
                TrainingStaff::assign($event->getKey(), $memberId, TrainingStaff::ROLE_TRAINER);
            }

            if ($responsibleId !== null && $responsibleId !== '') {
                TrainingStaff::assign($event->getKey(), $responsibleId, TrainingStaff::ROLE_RESPONSIBLE);
            }
        });

        return back();
    }

    /**
     * Terbitkan nomor sertifikat untuk satu peserta.
     */
    public function issueCertificate(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $data = $request->validate([
            'banom' => ['required', Rule::in(CertificateNumbering::BANOMS)],
            'issue_date' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            app(CertificateNumbering::class)->issue(
                $event,
                $enrollment->loadMissing('member'),
                $data['banom'],
                $data['issue_date'],
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'certificate' => $exception->getMessage(),
            ]);
        }

        return back();
    }

    /**
     * Batalkan nomor sertifikat aktif peserta (nomor tetap tersimpan).
     */
    public function voidCertificate(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $number = app(CertificateNumbering::class)->activeFor($enrollment);

        if ($number === null) {
            throw ValidationException::withMessages([
                'certificate' => 'Peserta belum memiliki nomor sertifikat aktif.',
            ]);
        }

        app(CertificateNumbering::class)->void($number);

        return back();
    }

    /**
     * Unggah atau ganti berkas sertifikat peserta.
     */
    public function storeCertificateFile(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $upload = $request->file('file');
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('certificates/'.$event->getKey(), $upload);

        $stored = StoredFile::query()->create([
            'uploader_user_id' => $request->user()->getKey(),
            'disk' => $disk,
            'storage_key' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType() ?? 'application/octet-stream',
            'size_bytes' => $upload->getSize() ?? 0,
            'checksum' => hash_file('sha256', $upload->getRealPath()),
            'visibility' => 'private',
        ]);

        $oldFile = $enrollment->certificate;
        $enrollment->update(['certificate_file_id' => $stored->getKey()]);

        if ($oldFile !== null && ! $this->storedFileInUse($oldFile)) {
            Storage::disk($oldFile->disk)->delete($oldFile->storage_key);
            $oldFile->delete();
        }

        return back();
    }

    /**
     * Lepas berkas sertifikat peserta.
     */
    public function destroyCertificateFile(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $file = $enrollment->certificate;
        $enrollment->update(['certificate_file_id' => null]);

        if ($file !== null && ! $this->storedFileInUse($file)) {
            Storage::disk($file->disk)->delete($file->storage_key);
            $file->delete();
        }

        return back();
    }

    /**
     * Unduh berkas sertifikat peserta.
     */
    public function downloadCertificateFile(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): StreamedResponse
    {
        $this->authorizeEventView($request, $event);

        abort_unless($enrollment->training_event_id === $event->getKey(), 404);

        $file = $enrollment->certificate;

        abort_if($file === null, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name);
    }

    /**
     * Simpan nilai satu peserta untuk seluruh materi event.
     *
     * Setiap komponen harus terisi penuh atau kosong semua. Materi yang
     * komponennya dikosongkan akan menghapus nilai lamanya.
     */
    public function updateScores(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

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
    public function destroyEnrollment(Request $request, TrainingEvent $event, TrainingEnrollment $enrollment): RedirectResponse
    {
        $this->authorizeEventManage($request, $event);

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
     * Unit tempat akun memegang kapabilitas pada salah satu event.
     *
     * @return list<string>
     */
    private function eventUnitIds(User $user, string $capability): array
    {
        return app(Access::class)->units($user)
            ->filter(fn (array $row): bool => in_array($capability, $row['capabilities'], true))
            ->map(fn (array $row): string => $row['unit']->getKey())
            ->values()
            ->all();
    }

    private function authorizeEventView(Request $request, TrainingEvent $event): void
    {
        abort_unless(app(Access::class)->canViewEvent($request->user(), $event), 403);
    }

    private function authorizeEventManage(Request $request, TrainingEvent $event): void
    {
        abort_unless(app(Access::class)->canManageEvent($request->user(), $event), 403);
    }

    /**
     * Pilihan unit organisasi untuk pemilih penyelenggara.
     *
     * @return list<array{id: string, name: string, address_id: string|null, organization_code: string, level: string}>
     */
    private function unitOptions(): array
    {
        return OrganizerUnits::options();
    }

    /**
     * Validasi input event yang dipakai form server.
     *
     * @return array<string, mixed>
     */
    private function validatedEvent(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['formal', 'nonformal'])],
            'training_type_code' => ['nullable', 'string', 'max:80', 'required_if:type,formal'],
            'name' => ['nullable', 'string', 'max:255', 'required_if:type,nonformal'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'location' => ['required', 'string', 'max:255'],
            'is_external' => ['boolean'],
            'external_organizer_name' => ['nullable', 'string', 'max:255', 'required_if:is_external,true'],
            'organizer_ids' => ['array'],
            'organizer_ids.*' => ['string', 'max:26', 'exists:organizational_units,id'],
            'registration_start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:registration_end_date'],
            'registration_end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:registration_start_date', 'required_with:registration_start_date'],
            'force_registration_open' => ['boolean'],
            'internal_capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'external_capacity' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        if (! empty($data['is_external']) && trim((string) ($data['external_organizer_name'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'external_organizer_name' => 'Isi nama penyelenggara eksternal.',
            ]);
        }

        foreach (['name', 'location', 'external_organizer_name'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = TextNormalizer::pascal($data[$field]);
            }
        }

        if (empty($data['is_external']) && empty($data['organizer_ids'])) {
            throw ValidationException::withMessages([
                'organizer_ids' => 'Pilih minimal satu pimpinan penyelenggara.',
            ]);
        }

        return $data;
    }

    /**
     * Tentukan jenis pengkaderan dari pilihan form.
     *
     * Jenis formal memakai kode yang sudah ada; non-formal mencari kode yang
     * sama (nama huruf besar) atau membuat jenis baru.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveTrainingType(array $data): TrainingType
    {
        if ($data['type'] === 'formal') {
            $type = TrainingType::query()
                ->where('code', (string) $data['training_type_code'])
                ->where('type', TrainingType::TYPE_FORMAL)
                ->first();

            if ($type === null) {
                throw ValidationException::withMessages([
                    'training_type_code' => 'Jenis pengkaderan formal tidak dikenal.',
                ]);
            }

            return $type;
        }

        $name = trim((string) $data['name']);
        $code = strtoupper($name);
        $type = TrainingType::query()->firstOrCreate(
            ['code' => $code],
            ['type' => TrainingType::TYPE_NONFORMAL, 'name' => $name],
        );

        if ($type->type !== TrainingType::TYPE_NONFORMAL) {
            throw ValidationException::withMessages([
                'name' => 'Nama kegiatan bertabrakan dengan jenis pengkaderan formal.',
            ]);
        }

        return $type;
    }

    /**
     * Ganti daftar unit penyelenggara event.
     *
     * @param  list<string>  $unitIds
     */
    private function syncOrganizers(TrainingEvent $event, array $unitIds): void
    {
        TrainingOrganizer::query()->where('training_event_id', $event->getKey())->delete();

        foreach (array_unique($unitIds) as $unitId) {
            TrainingOrganizer::assign($event->getKey(), (string) $unitId);
        }
    }

    /**
     * Skema penilaian yang dipakai untuk satu materi event.
     */
    private function schemaForMaterial(TrainingEvent $event, TrainingMaterial $material): ?AssessmentSchema
    {
        return AssessmentSchema::query()
            ->where('training_type_id', $event->training_type_id)
            ->where('training_material_id', $material->getKey())
            ->first()
            ?? AssessmentSchema::query()
                ->where('training_type_id', $event->training_type_id)
                ->whereNull('training_material_id')
                ->first();
    }

    /**
     * Apakah penugasan materi termasuk materi wajib.
     */
    private function assignmentIsRequired(TrainingMaterialAssignment $assignment): bool
    {
        if ((bool) $assignment->is_required) {
            return true;
        }

        $snapshot = (array) $assignment->material_snapshot;

        if (array_key_exists('is_required', $snapshot)) {
            return (bool) $snapshot['is_required'];
        }

        if ($assignment->relationLoaded('trainingMaterial')) {
            return (bool) $assignment->trainingMaterial?->is_required;
        }

        return (bool) $assignment->trainingMaterial()->value('is_required');
    }

    /**
     * Pastikan seluruh materi wajib jenis pengkaderan tertugaskan pada event.
     */
    private function syncRequiredMaterials(TrainingEvent $event, TrainingType $type): void
    {
        $materials = $type->trainingMaterials()
            ->where('training_materials.is_active', true)
            ->where('training_materials.is_required', true)
            ->orderBy('training_materials.code')
            ->get();

        if ($materials->isEmpty()) {
            return;
        }

        $existing = $event->materialAssignments()
            ->get()
            ->keyBy(fn (TrainingMaterialAssignment $assignment): string => (string) $assignment->training_material_id);
        $order = 1;

        foreach ($materials as $material) {
            $assignment = $existing->get((string) $material->getKey());

            if ($assignment !== null) {
                $snapshot = (array) $assignment->material_snapshot;
                $snapshot['is_required'] = true;
                $assignment->update([
                    'is_required' => true,
                    'sort_order' => $order,
                    'material_snapshot' => $snapshot,
                ]);
                $order++;

                continue;
            }

            $schema = $this->schemaForMaterial($event, $material);
            $components = $schema?->components
                ?? [['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100]];

            TrainingMaterialAssignment::query()->create([
                'training_event_id' => $event->getKey(),
                'training_material_id' => $material->getKey(),
                'sort_order' => $order,
                'is_required' => true,
                'material_snapshot' => [
                    'code' => $material->code,
                    'name' => $material->name,
                    'names_by_gender' => $material->names_by_gender,
                    'components' => $components,
                    'is_required' => true,
                ],
            ]);
            $order++;
        }

        $nextOrder = $order;

        foreach ($event->materialAssignments()->where('is_required', false)->orderBy('sort_order')->orderBy('id')->get() as $additional) {
            $additional->update(['sort_order' => $nextOrder++]);
        }
    }

    /**
     * Validasi rentang predikat.
     *
     * @return array{minimum_score: float, maximum_score: float, name: string}
     */
    private function validatedBand(Request $request): array
    {
        $data = $request->validate([
            'minimum_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'maximum_score' => ['required', 'numeric', 'min:0', 'max:100', 'gte:minimum_score'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        return [
            'minimum_score' => (float) $data['minimum_score'],
            'maximum_score' => (float) $data['maximum_score'],
            'name' => TextNormalizer::pascal($data['name']) ?? '',
        ];
    }

    /**
     * Apakah berkas masih dipakai lampiran surat atau administrasi event.
     */
    private function storedFileInUse(StoredFile $file): bool
    {
        return TrainingAttachment::query()->where('file_id', $file->getKey())->exists()
            || LetterAttachment::query()->where('file_id', $file->getKey())->exists()
            || TrainingEnrollment::query()->where('certificate_file_id', $file->getKey())->exists();
    }

    /**
     * Ubah isian kuota kosong menjadi null.
     */
    private function capacity(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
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
