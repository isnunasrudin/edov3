<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\OrganizationalUnit;
use App\Models\StoredFile;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingOrganizer;
use App\Models\TrainingType;
use App\Support\MemberProfile;
use App\Support\TextNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PribadiController extends Controller
{
    /**
     * Beranda pribadi dari data server.
     */
    public function beranda(Request $request): Response
    {
        return $this->renderProfile($request, 'beranda');
    }

    /**
     * Profil pribadi (biodata + kontak).
     */
    public function profil(Request $request): Response
    {
        return $this->renderProfile($request, 'profil');
    }

    /**
     * Riwayat pendidikan pribadi.
     */
    public function pendidikan(Request $request): RedirectResponse
    {
        return redirect()->route('pribadi.profil', ['tab' => 'pendidikan']);
    }

    /**
     * Rekam keanggotaan pribadi.
     */
    public function keanggotaan(Request $request): Response
    {
        return $this->renderProfile($request, 'keanggotaan');
    }

    /**
     * Riwayat pengkaderan akun.
     */
    public function pengkaderan(Request $request): Response
    {
        return $this->renderProfile($request, 'pengkaderan');
    }

    /**
     * Kartu tanda anggota milik akun.
     */
    public function kta(Request $request): Response
    {
        return $this->renderProfile($request, 'kta');
    }

    /**
     * Add a training event to the signed-in member's record.
     */
    public function daftarKegiatan(Request $request, TrainingEvent $event): RedirectResponse
    {
        $member = $this->ownMember($request);
        $request->validate([
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if ($event->enrollments()->where('member_id', $member->getKey())->exists()) {
            throw ValidationException::withMessages([
                'event' => 'Kegiatan ini sudah ditambahkan.',
            ]);
        }

        $accepted = $event->enrollments()
            ->where('status', TrainingEnrollment::STATUS_OK)
            ->where('is_external', false)
            ->count();

        if ($event->internal_capacity !== null && $accepted >= $event->internal_capacity) {
            throw ValidationException::withMessages([
                'event' => 'Kuota peserta internal sudah penuh.',
            ]);
        }

        $enrollment = $event->enrollments()->create([
            'member_id' => $member->getKey(),
            'status' => TrainingEnrollment::STATUS_SUBMITTED,
            'is_external' => null,
        ]);

        $this->storeEnrollmentCertificate($request, $enrollment);

        return back();
    }

    /**
     * Search training events for the personal training modal.
     */
    public function searchTrainingEvents(Request $request): JsonResponse
    {
        $member = $this->ownMember($request);
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json(['items' => []]);
        }

        $enrolled = TrainingEnrollment::query()
            ->where('member_id', $member->getKey())
            ->pluck('training_event_id')
            ->all();

        $query = TrainingEvent::query()
            ->with([
                'trainingType:id,code,name,type',
                'organizationalUnits:id,legacy_name,organization_code',
            ])
            ->withCount([
                'enrollments as accepted_internal_count' => fn (Builder $enrollments) => $enrollments
                    ->where('status', TrainingEnrollment::STATUS_OK)
                    ->where('is_external', false),
            ])
            ->when($enrolled !== [], fn (Builder $events) => $events->whereNotIn('id', $enrolled));

        foreach (preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token).'%';

            $query->where(function (Builder $events) use ($like, $token): void {
                $events->whereLike('location', $like, false)
                    ->orWhereLike('external_organizer_name', $like, false)
                    ->orWhereHas('trainingType', fn (Builder $type) => $type
                        ->whereLike('code', $like, false)
                        ->orWhereLike('name', $like, false))
                    ->orWhereHas('organizationalUnits', fn (Builder $units) => $units
                        ->whereLike('legacy_name', $like, false)
                        ->orWhereLike('organization_code', $like, false));

                if (ctype_digit($token)) {
                    $events->orWhereYear('start_date', (int) $token);
                }
            });
        }

        $events = $query
            ->orderByDesc('start_date')
            ->orderBy('id')
            ->limit(20)
            ->get();

        return response()->json([
            'items' => $events->map(function (TrainingEvent $event): array {
                $type = $event->trainingType;
                $organizers = $event->organizationalUnits
                    ->pluck('legacy_name')
                    ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                    ->values();

                return [
                    'id' => $event->getKey(),
                    'code' => $type?->code,
                    'name' => $type?->name,
                    'type' => $type?->type === TrainingType::TYPE_FORMAL ? 'formal' : 'nonformal',
                    'start_date' => $event->start_date?->toDateString(),
                    'location' => $event->location,
                    'organizer' => $organizers->isNotEmpty()
                        ? $organizers->join(', ')
                        : ($event->external_organizer_name ?? 'Penyelenggara belum diisi'),
                    'remaining' => $event->internal_capacity === null
                        ? null
                        : max(0, (int) $event->internal_capacity - (int) $event->accepted_internal_count),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * Create a training event and enroll the signed-in member.
     */
    public function storeTrainingEvent(Request $request): RedirectResponse
    {
        $member = $this->ownMember($request);
        $data = $this->validatedTrainingEvent($request);
        $type = $this->resolveTrainingType($data);

        DB::transaction(function () use ($data, $type, $member, $request): void {
            $event = $this->findDuplicateTrainingEvent($data, $type);

            if ($event !== null) {
                if ($event->enrollments()->where('member_id', $member->getKey())->exists()) {
                    throw ValidationException::withMessages([
                        'event' => 'Kegiatan ini sudah ditambahkan.',
                    ]);
                }

                $enrollment = $event->enrollments()->create([
                    'member_id' => $member->getKey(),
                    'status' => TrainingEnrollment::STATUS_SUBMITTED,
                    'is_external' => null,
                ]);
                $this->storeEnrollmentCertificate($request, $enrollment);

                return;
            }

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
                    ->map(fn ($band): array => [
                        'minimum_score' => (float) $band->minimum_score,
                        'maximum_score' => (float) $band->maximum_score,
                        'name' => $band->name,
                    ])
                    ->all(),
            ]);

            foreach (array_unique((array) ($data['organizer_ids'] ?? [])) as $unitId) {
                TrainingOrganizer::assign($event->getKey(), (string) $unitId);
            }

            $enrollment = $event->enrollments()->create([
                'member_id' => $member->getKey(),
                'status' => TrainingEnrollment::STATUS_SUBMITTED,
                'is_external' => null,
            ]);
            $this->storeEnrollmentCertificate($request, $enrollment);
        });

        return back();
    }

    /**
     * Delete a pending training enrollment owned by the signed-in account.
     */
    public function batalkanPendaftaran(Request $request, TrainingEnrollment $enrollment): RedirectResponse
    {
        $memberId = $this->ownMember($request)->getKey();
        abort_unless($enrollment->member_id === $memberId, 404);

        $deleted = TrainingEnrollment::query()->whereKey($enrollment->getKey())
            ->where('member_id', $memberId)
            ->where('status', TrainingEnrollment::STATUS_SUBMITTED)
            ->whereNull('certificate_file_id')
            ->whereDoesntHave('certificateNumbers')
            ->whereDoesntHave('scores')
            ->delete();

        if ($deleted === 0) {
            throw ValidationException::withMessages(['event' => 'Hanya kegiatan yang masih menunggu dan belum memiliki nilai atau sertifikat yang dapat dihapus.']);
        }

        return back();
    }

    /**
     * Download the certificate file attached to an own training enrollment.
     */
    public function downloadCertificate(Request $request, TrainingEnrollment $enrollment): StreamedResponse
    {
        $member = $this->ownMember($request);
        abort_unless($enrollment->member_id === $member->getKey(), 404);

        $file = $enrollment->certificate;
        abort_if($file === null, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_key), 404);

        return Storage::disk($file->disk)->download($file->storage_key, $file->original_name);
    }

    /**
     * Build the payload for all personal space pages.
     */
    private function renderProfile(Request $request, string $bagian): Response
    {
        $member = $request->user()->member;
        $payload = [
            'bagian' => $bagian,
            'profile' => $member === null ? null : MemberProfile::payload($request, $member),
        ];

        if ($bagian === 'pengkaderan' && $member instanceof Member) {
            $payload['units'] = $this->unitOptions();
        }

        return Inertia::render('Dashboard/PribadiData', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTrainingEvent(Request $request): array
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
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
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
     * @param  array<string, mixed>  $data
     */
    private function findDuplicateTrainingEvent(array $data, TrainingType $type): ?TrainingEvent
    {
        $candidates = TrainingEvent::query()
            ->with('organizationalUnits:id')
            ->where('training_type_id', $type->getKey())
            ->whereDate('start_date', $data['start_date'])
            ->get();

        $incomingOrganizers = collect((array) ($data['organizer_ids'] ?? []))
            ->unique()
            ->sort()
            ->values()
            ->all();

        foreach ($candidates as $event) {
            if (! empty($data['is_external'])) {
                if (($event->external_organizer_name ?? null) === ($data['external_organizer_name'] ?? null)) {
                    return $event;
                }

                continue;
            }

            $existingOrganizers = $event->organizationalUnits
                ->pluck('id')
                ->sort()
                ->values()
                ->all();

            if ($existingOrganizers === $incomingOrganizers) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function unitOptions(): array
    {
        return OrganizationalUnit::query()
            ->active()
            ->orderBy('legacy_name')
            ->get(['id', 'legacy_name'])
            ->map(fn ($unit): array => [
                'id' => $unit->getKey(),
                'name' => (string) $unit->legacy_name,
            ])
            ->all();
    }

    /**
     * Store an optional certificate upload for an enrollment.
     */
    private function storeEnrollmentCertificate(Request $request, TrainingEnrollment $enrollment): void
    {
        $upload = $request->file('certificate');

        if ($upload === null) {
            return;
        }

        $disk = (string) config('filesystems.attachments_disk', 'local');
        $path = Storage::disk($disk)->putFile('certificates/'.$enrollment->training_event_id, $upload);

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

        $enrollment->update(['certificate_file_id' => $stored->getKey()]);
    }

    /**
     * Normalize an optional capacity value.
     */
    private function capacity(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * Profil anggota milik akun yang sedang login.
     */
    private function ownMember(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if($member === null, 404, 'This account has no member profile.');

        return $member;
    }
}
