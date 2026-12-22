<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Support\MemberProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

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
     * Daftar ke event pengkaderan yang sedang membuka pendaftaran.
     */
    public function daftarKegiatan(Request $request, TrainingEvent $event): RedirectResponse
    {
        $member = $this->ownMember($request);

        if (! $event->isRegistrationOpen() || $event->start_date === null || $event->start_date->lt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'event' => 'Pendaftaran kegiatan ini sudah ditutup.',
            ]);
        }

        if ($event->enrollments()->where('member_id', $member->getKey())->exists()) {
            throw ValidationException::withMessages([
                'event' => 'Anda sudah terdaftar pada kegiatan ini.',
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

        $event->enrollments()->create([
            'member_id' => $member->getKey(),
            'status' => TrainingEnrollment::STATUS_SUBMITTED,
            'is_external' => null,
        ]);

        return back();
    }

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
            throw ValidationException::withMessages(['event' => 'Pendaftaran ini tidak dapat dibatalkan sendiri. Hanya pendaftaran yang masih menunggu dan belum memiliki nilai atau sertifikat yang bisa dibatalkan.']);
        }

        return back();
    }

    /**
     * Kirim profil lengkap untuk seluruh halaman ruang pribadi.
     */
    private function renderProfile(Request $request, string $bagian): Response
    {
        $member = $request->user()->member;
        $payload = [
            'bagian' => $bagian,
            'profile' => $member === null ? null : MemberProfile::payload($request, $member),
        ];

        if ($bagian === 'pengkaderan' && $member instanceof Member) {
            $payload['openEvents'] = $this->openEvents($member);
        }

        return Inertia::render('Dashboard/PribadiData', $payload);
    }

    /**
     * Event yang masih membuka pendaftaran dan belum diikuti akun.
     *
     * @return list<array<string, mixed>>
     */
    private function openEvents(Member $member): array
    {
        $enrolled = TrainingEnrollment::query()
            ->where('member_id', $member->getKey())
            ->pluck('training_event_id')
            ->all();

        return TrainingEvent::query()
            ->with('trainingType:id,code,name')
            ->ongoingOrUpcoming()
            ->orderBy('start_date')
            ->get()
            ->filter(fn (TrainingEvent $event): bool => $event->isRegistrationOpen()
                && ! in_array($event->getKey(), $enrolled, true))
            ->take(6)
            ->map(function (TrainingEvent $event): array {
                $accepted = $event->enrollments()
                    ->where('status', TrainingEnrollment::STATUS_OK)
                    ->where('is_external', false)
                    ->count();

                return [
                    'id' => $event->getKey(),
                    'code' => $event->trainingType?->code,
                    'name' => $event->trainingType?->name,
                    'start_date' => $event->start_date?->toDateString(),
                    'location' => $event->location,
                    'registration_end_date' => $event->registration_end_date?->toDateString(),
                    'remaining' => $event->internal_capacity === null ? null : max(0, $event->internal_capacity - $accepted),
                ];
            })
            ->values()
            ->all();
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
