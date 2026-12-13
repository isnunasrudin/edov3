<?php

namespace App\Http\Requests\Auth;

use App\Models\Member;
use App\Models\UserIdentity;
use App\Support\Kontak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Siapa pun boleh mendaftar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi identitas sebelum validasi berjalan.
     */
    protected function prepareForValidation(): void
    {
        $identifier = Kontak::normalize((string) $this->input('identifier'));

        $this->merge([
            'provider' => $identifier['provider'] ?? null,
            'subject' => $identifier['subject'] ?? null,
            'email' => $identifier['provider'] === Kontak::EMAIL ? $identifier['subject'] : null,
        ]);
    }

    /**
     * Aturan validasi pendaftaran.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'identifier' => [
                'required',
                'string',
                'max:254',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('subject') === null) {
                        $fail('Masukkan email atau nomor WhatsApp yang valid.');
                    }
                },
            ],
            'provider' => ['required', Rule::in([Kontak::EMAIL, Kontak::WHATSAPP])],
            'subject' => [
                'required',
                'string',
                'max:254',
                Rule::unique(UserIdentity::class, 'subject')->where('provider', $this->input('provider')),
            ],
            'email' => ['nullable', 'email', 'max:254', Rule::unique('users', 'email')],
            'gender' => ['required', Rule::in(array_keys(Member::GENDERS))],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'agreement' => ['accepted'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'identifier.required' => 'Email atau nomor WhatsApp wajib diisi.',
            'subject.unique' => 'Email atau nomor WhatsApp ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'gender.required' => 'Pilih jenis kelamin.',
            'gender.in' => 'Jenis kelamin tidak dikenali.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'agreement.accepted' => 'Anda harus menyetujui PD & PRT.',
        ];
    }

    /**
     * Identitas hasil normalisasi.
     *
     * @return array{provider: string, subject: string}
     */
    public function identity(): array
    {
        return [
            'provider' => (string) $this->input('provider'),
            'subject' => (string) $this->input('subject'),
        ];
    }
}
