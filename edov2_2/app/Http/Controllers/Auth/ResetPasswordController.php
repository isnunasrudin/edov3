<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NewPasswordRequest;
use App\Http\Requests\Auth\PasswordResetLinkRequest;
use App\Models\User;
use App\Support\Kontak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    /**
     * Kirim tautan reset untuk identitas email.
     *
     * Pesan balasan selalu sama agar keberadaan akun tidak bocor. Reset lewat
     * WhatsApp belum tersedia karena belum ada kanal pengiriman.
     */
    public function sendLink(PasswordResetLinkRequest $request): RedirectResponse
    {
        if ($request->input('provider') === Kontak::EMAIL && $request->filled('email')) {
            Password::sendResetLink(['email' => (string) $request->input('email')]);
        }

        return back()->with('status', 'Jika email terdaftar, tautan reset sudah dibuat.');
    }

    /**
     * Tetapkan sandi baru memakai token dari tautan reset.
     */
    public function reset(NewPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }
}
