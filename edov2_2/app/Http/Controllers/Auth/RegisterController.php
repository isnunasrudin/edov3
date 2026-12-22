<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Member;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\User;
use App\Models\UserIdentity;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran akun / event pengkaderan.
     *
     * Bila ada `?t=<event>`, halaman memuat ringkasan event dari server agar
     * status pendaftaran mengikuti data terbaru.
     */
    public function show(Request $request): Response
    {
        $id = $request->query('t');
        $event = is_string($id) && $id !== ''
            ? TrainingEvent::query()
                ->with(['trainingType:id,code,name', 'organizationalUnits:id,legacy_name'])
                ->find($id)
            : null;

        return Inertia::render('Auth/Register', [
            'trainingEvent' => $event === null ? null : [
                'id' => $event->getKey(),
                'code' => $event->trainingType?->code,
                'name' => $event->trainingType?->name,
                'start_date' => $event->start_date?->toDateString(),
                'location' => $event->location,
                'organizers' => $event->organizationalUnits
                    ->pluck('legacy_name')
                    ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                    ->values()
                    ->all(),
                'registration_start_date' => $event->registration_start_date?->toDateString(),
                'registration_end_date' => $event->registration_end_date?->toDateString(),
                'force_registration_open' => (bool) $event->force_registration_open,
                'registration_open' => $event->isRegistrationOpen(),
            ],
        ]);
    }

    /**
     * Buat akun, profil anggota draf, dan identitas login dalam satu transaksi.
     *
     * Persetujuan PD & PRT hanya divalidasi di formulir (keputusan 13 Des 2026),
     * jadi tidak disimpan sebagai kolom.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $trainingEventId = $request->input('training_event_id');

        $user = DB::transaction(function () use ($request, $trainingEventId): User {
            $name = TextNormalizer::pascal((string) $request->input('name')) ?? '';

            $event = is_string($trainingEventId) && $trainingEventId !== ''
                ? TrainingEvent::query()->find($trainingEventId)
                : null;

            if (is_string($trainingEventId) && $trainingEventId !== '' && $event === null) {
                throw ValidationException::withMessages([
                    'training_event_id' => 'Event pengkaderan tidak ditemukan.',
                ]);
            }

            if ($event !== null && ! $event->isRegistrationOpen()) {
                throw ValidationException::withMessages([
                    'training_event_id' => 'Pendaftaran event tidak sedang dibuka.',
                ]);
            }

            $user = User::query()->create([
                'name' => $name,
                'email' => $request->input('email'),
                'password' => (string) $request->input('password'),
            ]);

            $member = Member::query()->create([
                'user_id' => $user->getKey(),
                'name' => $name,
                'gender' => (string) $request->input('gender'),
            ]);

            if ($event !== null) {
                TrainingEnrollment::query()->create([
                    'training_event_id' => $event->getKey(),
                    'member_id' => $member->getKey(),
                    'status' => TrainingEnrollment::STATUS_SUBMITTED,
                    'is_external' => null,
                ]);
            }

            $identity = $request->identity();

            UserIdentity::query()->create([
                'user_id' => $user->getKey(),
                'provider' => $identity['provider'],
                'subject' => $identity['subject'],
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('pribadi.profil'))
            ->with('status', 'Account created. Please complete your profile.');
    }
}
