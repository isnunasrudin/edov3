<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Member;
use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    /**
     * Buat akun, profil anggota draf, dan identitas login dalam satu transaksi.
     *
     * Persetujuan PD & PRT hanya divalidasi di formulir (keputusan 13 Des 2026),
     * jadi tidak disimpan sebagai kolom.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $name = trim((string) $request->input('name'));

            $user = User::query()->create([
                'name' => $name,
                'email' => $request->input('email'),
                'password' => (string) $request->input('password'),
            ]);

            Member::query()->create([
                'user_id' => $user->getKey(),
                'name' => $name,
                'gender' => (string) $request->input('gender'),
            ]);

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
