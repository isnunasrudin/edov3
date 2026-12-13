<?php

namespace App\Http\Requests\Auth;

use App\Support\Kontak;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Siapa pun boleh mencoba masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $identifier = Kontak::normalize((string) $this->input('identifier'));

        $this->merge([
            'provider' => $identifier['provider'] ?? null,
            'subject' => $identifier['subject'] ?? null,
        ]);
    }

    /**
     * Aturan validasi login.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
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
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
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
            'identifier.required' => 'Email atau nomor WhatsApp wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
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

    /**
     * Kunci pembatas percobaan login.
     */
    public function throttleKey(): string
    {
        return mb_strtolower($this->identity()['provider'].'|'.$this->identity()['subject'].'|'.$this->ip());
    }
}
