<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Support\MemberProfile;
use App\Support\MemberTraining;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        app(MemberTraining::class)->attach($request, $this->ownMember($request), $event);

        return back();
    }

    /**
     * Search training events for the personal training modal.
     */
    public function searchTrainingEvents(Request $request): JsonResponse
    {
        $items = app(MemberTraining::class)->search(
            $this->ownMember($request),
            (string) $request->query('q', ''),
        );

        return response()->json(['items' => $items]);
    }

    /**
     * Create a training event and enroll the signed-in member.
     */
    public function storeTrainingEvent(Request $request): RedirectResponse
    {
        app(MemberTraining::class)->createEvent($request, $this->ownMember($request));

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
            $payload['units'] = MemberTraining::unitOptions();
        }

        return Inertia::render('Dashboard/PribadiData', $payload);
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
