<?php

namespace App\Http\Controllers;

use App\Models\CertificateNumber;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\MembershipCard;
use App\Models\TrainingEnrollment;
use App\Support\MemberProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PribadiController extends Controller
{
    /**
     * Halaman pribadi yang membaca data server: pengkaderan dan KTA.
     */
    public function kta(Request $request): Response
    {
        return $this->render($request, 'kta');
    }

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
    public function pendidikan(Request $request): Response
    {
        return $this->renderProfile($request, 'pendidikan');
    }

    /**
     * Rekam keanggotaan pribadi.
     */
    public function keanggotaan(Request $request): Response
    {
        return $this->renderProfile($request, 'keanggotaan');
    }

    /**
     * Kirim profil lengkap + data ringkas untuk halaman pribadi.
     */
    private function renderProfile(Request $request, string $bagian): Response
    {
        $member = $request->user()->member;

        return Inertia::render('Dashboard/PribadiData', [
            'bagian' => $bagian,
            'profile' => $member === null ? null : MemberProfile::payload($request, $member),
            'member' => null,
            'nia' => null,
            'card' => null,
            'trainings' => [],
        ]);
    }

    /**
     * Riwayat pengkaderan akun.
     */
    public function pengkaderan(Request $request): Response
    {
        return $this->render($request, 'pengkaderan');
    }

    /**
     * Ringkasan anggota + NIA + kartu + riwayat pengkaderan terbaru.
     */
    private function render(Request $request, string $bagian): Response
    {
        $member = $request->user()->member;
        $payload = [
            'bagian' => $bagian,
            'member' => null,
            'nia' => null,
            'card' => null,
            'trainings' => [],
        ];

        if ($member instanceof Member) {
            $number = MemberNumber::query()
                ->active()
                ->where('member_id', $member->getKey())
                ->first();

            $card = $number === null ? null : MembershipCard::query()
                ->issued()
                ->where('member_number_id', $number->getKey())
                ->orderByDesc('version')
                ->first();

            $trainings = TrainingEnrollment::query()
                ->with(['trainingEvent.trainingType:id,code,name', 'certificate.file'])
                ->where('member_id', $member->getKey())
                ->whereIn('status', [TrainingEnrollment::STATUS_OK, TrainingEnrollment::STATUS_SUBMITTED])
                ->orderByDesc('created_at')
                ->get();

            $certificates = CertificateNumber::query()
                ->active()
                ->whereIn('enrollment_id', $trainings->pluck('id'))
                ->get()
                ->keyBy('enrollment_id');

            $payload = [
                'bagian' => $bagian,
                'member' => [
                    'id' => $member->getKey(),
                    'name' => $member->name,
                    'gender' => $member->gender,
                    'banom' => $member->gender === 'P' ? 'IPPNU' : 'IPNU',
                ],
                'nia' => $number?->number,
                'card' => $card === null ? null : [
                    'version' => $card->version,
                    'verification_code' => $card->verification_code,
                    'issued_at' => $card->issued_at?->toDateString(),
                ],
                'trainings' => $trainings->map(fn (TrainingEnrollment $enrollment): array => [
                    'id' => $enrollment->getKey(),
                    'event' => $enrollment->trainingEvent?->trainingType?->code,
                    'event_name' => $enrollment->trainingEvent?->trainingType?->name,
                    'start_date' => $enrollment->trainingEvent?->start_date?->toDateString(),
                    'location' => $enrollment->trainingEvent?->location,
                    'status' => $enrollment->status,
                    'certificate_number' => $certificates->get($enrollment->getKey())?->number,
                    'certificate_file' => $enrollment->certificate === null ? null : [
                        'name' => $enrollment->certificate->original_name,
                        'url' => route('kaderisasi.sertifikat.berkas.download', [
                            $enrollment->training_event_id,
                            $enrollment->getKey(),
                        ]),
                    ],
                ])->all(),
            ];
        }

        return Inertia::render('Dashboard/PribadiData', $payload);
    }
}
